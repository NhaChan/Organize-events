<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Event;
use App\Support\SiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BannerImagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2026_07_12_000000_create_event_blog_tables.php'))->up();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function login(): void
    {
        $this->actingAs(new Admin(['username' => 'banner-test', 'email' => 'banner@example.com']), 'admin');
    }

    private function upload(int $count = 2): array
    {
        $files = [];
        for ($i = 0; $i < $count; $i++) $files[] = UploadedFile::fake()->image('banner-'.$i.'.jpg', 480, 180);
        $this->post(route('admin.settings.banner-images.save'), ['banner_images' => $files])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.settings'));

        return SiteSettings::all()['banner_images'];
    }

    public function test_guests_cannot_modify_banners(): void
    {
        $this->post(route('admin.settings.banner-images.save'))->assertRedirect();
        $this->post(route('admin.settings.banner-images.order'))->assertRedirect();
        $this->delete(route('admin.settings.banner-images.delete', (string) Str::uuid()))->assertRedirect();
        $this->assertSame([], SiteSettings::all()['banner_images']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_upload_multiple_images_and_see_carousel_in_saved_order(): void
    {
        $this->login();
        SiteSettings::save(['brand_name' => 'Thương hiệu đang dùng']);
        $banners = $this->upload();
        $this->assertCount(2, $banners);
        $this->assertSame('Thương hiệu đang dùng', SiteSettings::all()['brand_name']);
        foreach ($banners as $banner) Storage::disk('public')->assertExists($banner['path']);
        $this->get(route('admin.settings'))->assertOk()->assertSee('1920 × 800 px')->assertSee('Lưu thứ tự & mô tả ảnh');
        $response = $this->get('/')->assertOk()->assertSee('home-uploaded-banners', false)
            ->assertSee(asset('storage/'.$banners[0]['path']), false)->assertDontSee('data-home-banner-video', false);
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $photos = json_decode($xpath->query('//script[@data-banner-photos]')->item(0)->textContent, true);
        $this->assertSame(array_map(fn ($banner) => asset('storage/'.$banner['path']), $banners), array_column($photos, 'src'));
        $this->assertSame(1, $xpath->query('//*[@data-home-carousel]//img')->length);
    }

    public function test_new_uploads_append_without_deleting_existing_images(): void
    {
        $this->login();
        $first = $this->upload();
        $all = $this->upload(1);
        $this->assertCount(3, $all);
        $this->assertSame($first, array_slice($all, 0, 2));
        foreach ($all as $banner) Storage::disk('public')->assertExists($banner['path']);
    }

    public function test_admin_can_reorder_images_and_edit_alt_text(): void
    {
        $this->login();
        $banners = $this->upload();
        $this->post(route('admin.settings.banner-images.order'), [
            'order' => [$banners[1]['id'], $banners[0]['id']],
            'alts' => [$banners[1]['id'] => 'Banner ảo thuật'],
        ])->assertSessionHasNoErrors();
        $saved = SiteSettings::all()['banner_images'];
        $this->assertSame($banners[1]['id'], $saved[0]['id']);
        $this->assertSame('Banner ảo thuật', $saved[0]['alt']);
        $this->assertSame($banners[0], $saved[1]);
    }

    public function test_deleting_one_image_keeps_others_and_last_delete_restores_post_images(): void
    {
        $this->login();
        $banners = $this->upload();
        Event::create(['title' => 'Bài có ảnh', 'slug' => 'bai-co-anh', 'status' => 'published', 'thumbnail' => 'example.jpg']);
        $this->delete(route('admin.settings.banner-images.delete', $banners[0]['id']))->assertRedirect(route('admin.settings'));
        $this->assertSame([$banners[1]], SiteSettings::all()['banner_images']);
        Storage::disk('public')->assertMissing($banners[0]['path']);
        Storage::disk('public')->assertExists($banners[1]['path']);
        $this->get('/')->assertOk()->assertSee('home-uploaded-banners', false)->assertDontSee('data-carousel-controls', false);
        $this->delete(route('admin.settings.banner-images.delete', $banners[1]['id']))->assertRedirect(route('admin.settings'));
        $this->assertSame([], SiteSettings::all()['banner_images']);
        $this->get('/')->assertOk()->assertDontSee('home-uploaded-banners', false)->assertSee('data-home-carousel', false);
    }

    public function test_invalid_uploads_leave_existing_images_unchanged(): void
    {
        $this->login();
        $banners = $this->upload(1);
        foreach ([
            UploadedFile::fake()->create('bad.txt', 10, 'text/plain'),
            UploadedFile::fake()->image('large.jpg')->size(4097),
        ] as $file) {
            $this->post(route('admin.settings.banner-images.save'), ['banner_images' => [$file]])
                ->assertSessionHasErrors('banner_images.0');
            $this->assertSame($banners, SiteSettings::all()['banner_images']);
        }
        $this->post(route('admin.settings.banner-images.save'))->assertSessionHasErrors('banner_images');
        $this->assertCount(1, Storage::disk('public')->allFiles('banner-images'));
    }

    public function test_invalid_or_stale_order_cannot_drop_or_duplicate_images(): void
    {
        $this->login();
        $banners = $this->upload();
        foreach ([[$banners[0]['id']], [$banners[0]['id'], $banners[0]['id']], [$banners[0]['id'], (string) Str::uuid()]] as $order) {
            $this->post(route('admin.settings.banner-images.order'), ['order' => $order])->assertSessionHasErrors();
            $this->assertSame($banners, SiteSettings::all()['banner_images']);
        }
    }

    public function test_ten_banner_limit_and_contact_settings_preserve_existing_banners(): void
    {
        $this->login();
        $this->upload(5);
        $banners = $this->upload(5);
        $this->post(route('admin.settings.banner-images.save'), ['banner_images' => [UploadedFile::fake()->image('extra.jpg')]])
            ->assertSessionHasErrors('banner_images');
        $this->assertSame($banners, SiteSettings::all()['banner_images']);
        $this->post(route('admin.settings.save'), ['brand_name' => 'Thương hiệu mới', 'phone' => '0909000000', 'seo_indexing' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame($banners, SiteSettings::all()['banner_images']);
    }
}
