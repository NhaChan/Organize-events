<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class VideoPoster
{
    public static function create(string $videoPath): string
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory('service-video-posters');
        $path = 'service-video-posters/'.Str::uuid().'.webp';
        $process = new Process([
            'ffmpeg', '-nostdin', '-hide_banner', '-loglevel', 'error',
            '-threads', '1', '-i', $disk->path($videoPath),
            '-map', '0:v:0', '-frames:v', '1', '-an',
            '-vf', 'scale=960:540:force_original_aspect_ratio=decrease',
            '-c:v', 'libwebp', '-quality', '82', '-threads', '1',
            $disk->path($path),
        ]);
        $process->setTimeout(20);
        try {
            $process->mustRun();
            if (! $disk->exists($path) || ! @getimagesize($disk->path($path))) {
                throw new \RuntimeException('Không tạo được ảnh bìa video.');
            }
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        return $path;
    }
}
