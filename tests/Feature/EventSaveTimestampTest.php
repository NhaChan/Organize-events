<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EventSaveTimestampTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // This suite must never migrate or modify the application's real database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        // The historical MySQL joined backfill is unnecessary for an empty test database.
        $paths = array_values(array_filter(glob(database_path('migrations/*.php')),
            fn ($path) => ! str_contains($path, 'backfill_category_content_block_alt_text')));
        $this->artisan('migrate', ['--force' => true, '--realpath' => true, '--path' => $paths])->assertExitCode(0);
        $this->actingAs(new Admin(['username' => 'timestamp-test']), 'admin');
        $this->travelTo(now()->startOfSecond());
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function payload(string $status = 'published'): array
    {
        return [
            'title' => 'Bài viết kiểm tra thời gian',
            'slug' => 'bai-viet-kiem-tra-thoi-gian',
            'summary' => 'Tóm tắt bài viết.',
            'content' => 'Nội dung bài viết.',
            'status' => $status,
        ];
    }

    public function test_editing_a_published_post_refreshes_publication_and_save_times(): void
    {
        $event = Event::create($this->payload() + ['published_at' => now(), 'event_date' => now()->addMonth()]);
        $createdAt = $event->created_at->toDateTimeString();
        $eventDate = $event->event_date->toDateTimeString();
        $this->travel(2)->days();

        $this->post(route('admin.events.save', $event), array_replace($this->payload(), ['content' => 'Nội dung đã sửa.']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.events.edit', $event, false));

        $event->refresh();
        $this->assertTrue($event->published_at->equalTo(now()));
        $this->assertTrue($event->updated_at->equalTo(now()));
        $this->assertSame($createdAt, $event->created_at->toDateTimeString());
        $this->assertSame($eventDate, $event->event_date->toDateTimeString());
        $this->get(route('admin.events.edit', $event))->assertOk()->assertSee(now()->format('d/m/Y H:i'));
    }

    public function test_saving_unchanged_fields_also_refreshes_timestamps(): void
    {
        $event = Event::create($this->payload() + ['published_at' => now()]);
        $this->travel(1)->hours();
        $this->post(route('admin.events.save', $event), $this->payload())->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertTrue($event->published_at->equalTo(now()));
        $this->assertTrue($event->updated_at->equalTo(now()));
    }

    public function test_draft_saves_do_not_publish_and_first_publication_gets_the_save_time(): void
    {
        $event = Event::create($this->payload('draft'));
        $this->travel(1)->hours();
        $this->post(route('admin.events.save', $event), $this->payload('draft'))->assertSessionHasNoErrors();
        $event->refresh();
        $this->assertNull($event->published_at);
        $this->assertTrue($event->updated_at->equalTo(now()));

        $this->travel(1)->hours();
        $this->post(route('admin.events.save', $event), $this->payload())->assertSessionHasNoErrors();
        $this->assertTrue($event->fresh()->published_at->equalTo(now()));
    }

    public function test_failed_validation_does_not_change_timestamps(): void
    {
        $event = Event::create($this->payload() + ['published_at' => now()]);
        $publishedAt = $event->published_at->toDateTimeString();
        $updatedAt = $event->updated_at->toDateTimeString();
        $this->travel(1)->days();

        $this->post(route('admin.events.save', $event), array_replace($this->payload(), ['title' => '']))
            ->assertSessionHasErrors('title');
        $event->refresh();
        $this->assertSame($publishedAt, $event->published_at->toDateTimeString());
        $this->assertSame($updatedAt, $event->updated_at->toDateTimeString());
    }
}
