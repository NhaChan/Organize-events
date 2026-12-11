<?php

namespace App\Http\Controllers;

use App\Support\VideoPoster;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceVideoController extends Controller
{
    public function index()
    {
        return view('admin.service-videos', ['videos' => SiteSettings::all()['service_videos']]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'video' => ['required', 'file', 'mimes:mp4,webm', 'mimetypes:video/mp4,video/webm', 'max:15360'],
        ], [
            'title.required' => 'Vui lòng nhập tên video.',
            'video.required' => 'Vui lòng chọn video.',
            'video.mimes' => 'Video phải có định dạng MP4 hoặc WebM.',
            'video.mimetypes' => 'Video phải có định dạng MP4 hoặc WebM.',
            'video.max' => 'Video không được vượt quá 15 MB.',
            'video.uploaded' => 'Không thể tải video. Vui lòng chọn tệp dưới 15 MB và thử lại.',
        ]);

        $settings = SiteSettings::all();
        if (count($settings['service_videos']) >= 20) {
            throw ValidationException::withMessages(['video' => 'Tối đa 20 video. Vui lòng xóa bớt video trước khi thêm.']);
        }

        $paths = [];
        try {
            $path = $request->file('video')->store('service-videos', 'public');
            if (! $path) throw new \RuntimeException('Không thể lưu video.');
            $paths[] = $path;
            try {
                $poster = VideoPoster::create($path);
            } catch (\Throwable $exception) {
                report($exception);
                throw ValidationException::withMessages(['video' => 'Không đọc được khung hình đầu tiên. Vui lòng dùng video MP4 (H.264) hoặc WebM hợp lệ và thử lại.']);
            }
            $paths[] = $poster;
            $videos = $settings['service_videos'];
            array_unshift($videos, [
                'id' => (string) Str::uuid(),
                'title' => trim($data['title']),
                'path' => $path,
                'poster' => $poster,
            ]);
            SiteSettings::save(array_merge($settings, ['service_videos' => $videos]));
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($paths);
            throw $exception;
        }

        return redirect()->route('admin.videos.index')->with('success', 'Đã thêm video biểu diễn lên trang chủ.');
    }

    public function destroy(string $video)
    {
        $settings = SiteSettings::all();
        $item = collect($settings['service_videos'])->firstWhere('id', $video);
        abort_unless($item, 404);
        $videos = collect($settings['service_videos'])->reject(fn ($item) => $item['id'] === $video)->values()->all();
        SiteSettings::save(array_merge($settings, ['service_videos' => $videos]));
        foreach (['path' => 'service-videos/', 'poster' => 'service-video-posters/'] as $field => $prefix) {
            if (filled($item[$field] ?? null) && Str::startsWith($item[$field], $prefix)) {
                Storage::disk('public')->delete($item[$field]);
            }
        }

        return redirect()->route('admin.videos.index')->with('success', 'Đã xóa video biểu diễn.');
    }
}
