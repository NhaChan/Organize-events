<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\SiteSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use Symfony\Component\Process\Process;

class ServiceVideosTest extends TestCase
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
        $this->actingAs(new Admin(['username' => 'video-test', 'email' => 'video@example.com']), 'admin');
    }

    private function videoFile(string $extension = 'mp4'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'video-test-');
        try {
            $process = new Process(['ffmpeg', '-nostdin', '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=red:s=160x90:r=1', '-frames:v', '1', '-an', '-c:v', $extension === 'mp4' ? 'libx264' : 'libvpx', '-threads', '1', '-f', $extension, $path]);
            $process->setTimeout(15)->mustRun();
            return UploadedFile::fake()->createWithContent('performance.'.$extension, file_get_contents($path))->mimeType('video/'.$extension);
        } finally {
            @unlink($path);
        }
    }

    private function upload(string $title = 'Biểu diễn ảo thuật'): array
    {
        $this->post(route('admin.videos.store'), ['title' => $title, 'video' => $this->videoFile()])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.videos.index'));

        return SiteSettings::all()['service_videos'][0];
    }

    public function test_guest_cannot_manage_videos(): void
    {
        $this->get(route('admin.videos.index'))->assertRedirect();
        $this->post(route('admin.videos.store'))->assertRedirect();
        $this->delete(route('admin.videos.destroy', (string) Str::uuid()))->assertRedirect();
        $this->assertSame([], SiteSettings::all()['service_videos']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_upload_automatically_extracts_first_frame_and_preserves_other_settings(): void
    {
        $this->login();
        SiteSettings::save(['brand_name' => 'Thương hiệu hiện tại', 'banner_images' => [['id' => 'existing', 'path' => 'banner-images/example.webp', 'alt' => 'Banner']]]);
        $first = $this->upload();
        Storage::disk('public')->assertExists($first['path']);
        Storage::disk('public')->assertExists($first['poster']);
        $second = $this->upload('Chú hề');
        Storage::disk('public')->assertExists($second['poster']);
        $poster = imagecreatefromwebp(Storage::disk('public')->path($first['poster']));
        $color = imagecolorsforindex($poster, imagecolorat($poster, 10, 10));
        $this->assertGreaterThan(200, $color['red']);
        $this->assertLessThan(30, $color['green']);
        $this->assertLessThan(30, $color['blue']);
        imagedestroy($poster);
        $this->assertSame([$second, $first], SiteSettings::all()['service_videos']);
        $this->assertSame('Thương hiệu hiện tại', SiteSettings::all()['brand_name']);
        $this->assertSame('existing', SiteSettings::all()['banner_images'][0]['id']);
        $this->get(route('admin.videos.index'))->assertOk()->assertSee('Video biểu diễn trên trang chủ')->assertSee('Xóa video');
    }

    public function test_homepage_renders_two_column_cards_after_posts_without_loading_video_sources(): void
    {
        $this->login();
        $this->upload();
        $this->upload('Chú hề');
        $response = $this->get('/')->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($response->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame(2, $xpath->query('//button[@data-service-video-src]')->length);
        $this->assertSame(1, $xpath->query('//section[contains(@class,"posts-section")]/following-sibling::*[1][@data-service-videos]')->length);
        $this->assertSame(1, $xpath->query('//video[@data-service-video-player][@preload="none"]')->length);
        $this->assertSame(0, $xpath->query('//video[@data-service-video-player][@src] | //video[@data-service-video-player]/source | //video[@autoplay]')->length);
        $this->assertSame(2, $xpath->query('//*[@data-service-videos]//img[@loading="lazy"]')->length);
        $this->assertSame(0, $xpath->query('//dialog[@data-service-video-modal]//h2')->length);
        $this->assertSame(0, $xpath->query('//*[@data-service-videos]//form')->length);
        $this->assertSame(0, $xpath->query('//*[@data-service-videos]//link[@rel="preload"]')->length);
    }

    public function test_delete_removes_video_and_poster_but_preserves_other_entries(): void
    {
        $this->login();
        $first = $this->upload();
        $second = $this->upload('Chú hề');
        $this->delete(route('admin.videos.destroy', $first['id']))->assertRedirect(route('admin.videos.index'));
        $this->assertSame([$second], SiteSettings::all()['service_videos']);
        Storage::disk('public')->assertMissing($first['path']);
        Storage::disk('public')->assertMissing($first['poster']);
        Storage::disk('public')->assertExists($second['path']);
        $this->delete(route('admin.videos.destroy', $second['id']))->assertRedirect();
        $this->get('/')->assertOk()->assertDontSee('data-service-videos', false);
    }

    public function test_invalid_uploads_do_not_store_files_or_change_existing_entries(): void
    {
        $this->login();
        $entry = $this->upload();
        foreach ([
            UploadedFile::fake()->create('not-video.txt', 10, 'text/plain'),
            UploadedFile::fake()->create('too-large.mp4', 15361, 'video/mp4'),
        ] as $video) {
            $this->post(route('admin.videos.store'), ['title' => 'Video không hợp lệ', 'video' => $video])->assertSessionHasErrors('video');
            $this->assertSame([$entry], SiteSettings::all()['service_videos']);
        }
        $this->post(route('admin.videos.store'), ['title' => '', 'video' => UploadedFile::fake()->create('valid.mp4', 10, 'video/mp4')])->assertSessionHasErrors('title');
        $this->post(route('admin.videos.store'), ['title' => 'Video lỗi', 'video' => UploadedFile::fake()->create('broken.mp4', 10, 'video/mp4')])->assertSessionHasErrors('video');
        $this->assertCount(1, Storage::disk('public')->allFiles('service-videos'));
        $this->assertCount(1, Storage::disk('public')->allFiles('service-video-posters'));
    }

    public function test_webm_is_accepted_and_video_limit_is_enforced(): void
    {
        $this->login();
        $this->post(route('admin.videos.store'), ['title' => 'WebM', 'video' => $this->videoFile('webm')])->assertSessionHasNoErrors();
        $entries = array_fill(0, 20, SiteSettings::all()['service_videos'][0]);
        SiteSettings::save(array_merge(SiteSettings::all(), ['service_videos' => $entries]));
        $this->post(route('admin.videos.store'), ['title' => 'Video thêm', 'video' => UploadedFile::fake()->create('extra.mp4', 10, 'video/mp4')])->assertSessionHasErrors('video');
        $this->assertCount(20, SiteSettings::all()['service_videos']);
        $this->assertCount(1, Storage::disk('public')->allFiles('service-videos'));
    }

    public function test_saving_contact_settings_preserves_videos(): void
    {
        $this->login();
        $entry = $this->upload();
        $this->post(route('admin.settings.save'), ['brand_name' => 'Tên mới', 'phone' => '0909000000', 'seo_indexing' => true])->assertSessionHasNoErrors();
        $this->assertSame([$entry], SiteSettings::all()['service_videos']);
    }
}
