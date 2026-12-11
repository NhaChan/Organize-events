<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use App\Models\EventImage;
use App\Support\SiteSettings;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    private const PRIORITY_SERVICE_SLUGS = ['ao-thuat', 'chu-he', 'dich-vu-lam-keo-bong-gon', 'bap-rang-bo'];

    private function base(array $data = []): array
    {
        $sidebarCategories = request()->routeIs('home')
            ? collect()
            : Category::query()
                ->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get();

        return array_merge([
            'settings' => SiteSettings::all(),
            'navigationCategories' => Category::query()
                ->whereNull('parent_id')
                ->with(['children' => fn ($query) => $query->orderBy('name')])
                ->orderBy('name')
                ->get(),
            'sidebarCategories' => $sidebarCategories,
        ], $data);
    }

    public function home()
    {
        return view('site.home', $this->base([
            'categories' => Category::whereNull('parent_id')
                ->with('page')
                ->latest('created_at')
                ->get(),
            'serviceCategories' => Category::query()
                ->whereNotNull('parent_id')
                ->with(['page', 'parent:id,name,slug'])
                ->orderByRaw('CASE slug WHEN ? THEN 0 WHEN ? THEN 1 WHEN ? THEN 2 WHEN ? THEN 3 ELSE 4 END', self::PRIORITY_SERVICE_SLUGS)
                ->latest('created_at')
                ->latest('id')
                ->limit(8)
                ->get(),
            'latest' => Event::with('category')
                ->where('status', 'published')
                ->latest()
                ->limit(8)
                ->get(),
            'carouselEvents' => $this->carouselEvents(),
            'collagePhotos' => $this->collagePhotos(),
        ]));
    }

    private function carouselEvents()
    {
        $eligible = Event::query()->where('status', 'published')
            ->whereNotNull('thumbnail')->where('thumbnail', '<>', '');

        // Select one latest illustrated post per priority category in a single query.
        $featured = (clone $eligible)->with('category')
            ->where(function ($query) use ($eligible) {
                foreach (self::PRIORITY_SERVICE_SLUGS as $slug) {
                    $query->orWhere('id', '=', (clone $eligible)->select('id')
                        ->whereHas('category', fn ($category) => $category->where('slug', $slug))
                        ->latest()->latest('id')->limit(1));
                }
            })->get()
            ->sortBy(fn ($event) => array_search($event->category->slug, self::PRIORITY_SERVICE_SLUGS, true))
            ->values();

        $remaining = (clone $eligible)->with('category')
            ->whereNotIn('id', $featured->modelKeys())
            ->latest()->latest('id')->limit(5 - $featured->count())->get();

        return $featured->concat($remaining)->values();
    }

    private function collagePhotos()
    {
        $thumbnails = Event::query()->where('status', 'published')
            ->whereNotNull('thumbnail')->where('thumbnail', '<>', '')
            ->inRandomOrder()->limit(8)->get()
            ->map(fn ($event) => [
                'path' => str_contains($event->thumbnail, '/') ? 'storage/'.$event->thumbnail : 'uploads/thumbnails/'.$event->thumbnail,
                'alt' => $event->thumbnail_alt ?: $event->title,
                'fit' => $event->thumbnail_fit ?: 'cover',
                'position' => $event->thumbnail_position_y ?? 50,
                'href' => route('event', $event),
            ]);

        $gallery = EventImage::query()->with('event:id,title,slug')
            ->whereHas('event', fn ($query) => $query->where('status', 'published'))
            ->whereNotNull('image_path')->where('image_path', '<>', '')
            ->inRandomOrder()->limit(8)->get()
            ->map(fn ($image) => [
                'path' => str_contains($image->image_path, '/') ? 'storage/'.$image->image_path : 'uploads/events/'.$image->image_path,
                'alt' => $image->alt_text ?: $image->title ?: $image->event->title,
                'fit' => $image->display_fit ?: 'cover',
                'position' => $image->position_y ?? 50,
                'href' => route('event', $image->event),
            ]);

        return $thumbnails->concat($gallery)->unique('path')->shuffle()->take(8)->values()
            ->map(fn ($photo) => array_merge($photo, ['src' => asset($photo['path'])]));
    }

    public function events(Request $request)
    {
        $events = Event::with('category')
            ->where('status', 'published')
            ->when($request->string('q')->trim()->toString(), function ($query, $keyword) {
                $query->where(fn ($subQuery) => $subQuery
                    ->where('title', 'like', "%{$keyword}%")
                    ->orWhere('summary', 'like', "%{$keyword}%"));
            })
            ->when($request->string('category')->toString(), function ($query, $slug) {
                $category = Category::where('slug', $slug)->first();

                if ($category) {
                    $query->whereIn('category_id', $this->descendantIds($category));
                }
            })
            ->latest()
            ->paginate(6)
            ->withQueryString();

        return view('site.events', $this->base([
            'events' => $events,
            'categories' => Category::with('parent')->orderBy('name')->get(),
        ]));
    }

    public function services()
    {
        return view('site.services', $this->base([
            'categories' => Category::whereNotNull('parent_id')
                ->with(['page', 'parent:id,name,slug'])
                ->withCount(['events' => fn ($query) => $query->where('status', 'published')])
                ->latest('created_at')
                ->latest('id')
                ->paginate(9),
        ]));
    }

    public function category(Category $category)
    {
        $category->load('page.contentBlocks', 'parent', 'children');
        $categoryIds = $this->descendantIds($category);

        return view('site.category', $this->base([
            'category' => $category,
            'events' => Event::with('category')
                ->whereIn('category_id', $categoryIds)
                ->where('status', 'published')
                ->latest()
                ->paginate(6),
        ]));
    }

    public function event(Event $event)
    {
        abort_unless($event->status === 'published', 404);
        Event::withoutTimestamps(fn () => $event->increment('view_count'));

        return view('site.event', $this->base([
            'event' => $event->load('category.parent', 'images'),
            'related' => Event::with('category')
                ->where('category_id', $event->category_id)
                ->whereKeyNot($event->getKey())
                ->where('status', 'published')
                ->latest()
                ->limit(3)
                ->get(),
        ]));
    }

    private function descendantIds(Category $root): array
    {
        $ids = [$root->id];
        $pending = [$root->id];

        while ($pending !== []) {
            $children = Category::whereIn('parent_id', $pending)->pluck('id')->all();
            $ids = array_merge($ids, $children);
            $pending = $children;
        }

        return array_values(array_unique($ids));
    }
}
