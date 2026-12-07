<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Course;
use App\Models\Media;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    public const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];

    public const VIDEO_EXT = ['mp4', 'webm'];

    public const MAX_IMAGE = 5 * 1024 * 1024;

    public const MAX_VIDEO = 100 * 1024 * 1024;

    /** Store an uploaded file (compressing big JPG/PNG to WebP) and add it to the library. */
    public static function upload(UploadedFile $file, ?string $type = null): Media
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $isVideo = in_array($ext, self::VIDEO_EXT, true);

        if (! $isVideo && ! in_array($ext, self::IMAGE_EXT, true)) {
            throw new \InvalidArgumentException('Unsupported file type (.'.$ext.'). Use JPG, PNG, WebP, GIF, SVG, MP4 or WebM.');
        }
        if ($isVideo && ! str_starts_with($mime, 'video/')) {
            throw new \InvalidArgumentException('This file is not a valid video.');
        }
        if ($file->getSize() > ($isVideo ? self::MAX_VIDEO : self::MAX_IMAGE)) {
            throw new \InvalidArgumentException('Too large (max '.($isVideo ? '100' : '5').' MB).');
        }

        $src = $file->getRealPath();
        $w = $h = null;
        $final = $src;
        $tmp = null;

        if (! $isVideo && $ext === 'svg') {
            $tmp = tempnam(sys_get_temp_dir(), 'svg');
            file_put_contents($tmp, self::cleanSvg((string) file_get_contents($src)));
            $final = $tmp;
        } elseif (! $isVideo) {
            $info = @getimagesize($src);
            if (! $info) {
                throw new \InvalidArgumentException('This file is not a valid image.');
            }
            [$w, $h] = $info;
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && filesize($src) > 80 * 1024 && ($webp = self::toWebp($src, $ext))) {
                [$tmp, $w, $h] = $webp;
                if (filesize($tmp) < filesize($src)) {
                    $final = $tmp;
                    $ext = 'webp';
                    $mime = 'image/webp';
                } else {
                    @unlink($tmp);
                    $tmp = null;
                }
            }
        }

        $name = $base.'-'.Str::lower(Str::random(6)).'.'.$ext;
        $path = 'uploads/'.$name;
        Storage::disk('public')->put($path, file_get_contents($final));
        if ($tmp) {
            @unlink($tmp);
        }

        return Media::create([
            'name' => Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''),
            'type' => $isVideo ? 'video' : ($type === 'logo' || $ext === 'svg' && $type === null ? 'logo' : 'photo'),
            'path' => $path, 'url' => '/storage/'.$path, 'mime' => $mime,
            'size' => Storage::disk('public')->size($path), 'width' => $w, 'height' => $h,
        ]);
    }

    /** Add an external https link (image, video file or YouTube/Vimeo). */
    public static function addLink(string $url, ?string $name = null, ?string $type = null): Media
    {
        $url = trim($url);
        if (! preg_match('#^https://#i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Links must start with https://');
        }
        $type = in_array($type, ['photo', 'video', 'logo'], true) ? $type : null;
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
            $url = 'https://www.youtube.com/embed/'.$m[1];
            $type = 'video';
            $name = $name ?: 'YouTube '.$m[1];
        } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            $url = 'https://player.vimeo.com/video/'.$m[1];
            $type = 'video';
            $name = $name ?: 'Vimeo '.$m[1];
        } elseif (preg_match('~\.(mp4|webm)(\?|$)~i', $url)) {
            $type = 'video';
        }
        $name = $name ?: (pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_FILENAME) ?: parse_url($url, PHP_URL_HOST));

        return Media::create(['name' => Str::limit($name, 120, ''), 'type' => $type ?: 'photo', 'url' => $url, 'external' => true]);
    }

    /** Register files that already exist in storage/app/public/uploads but are not in the library. */
    public static function scan(): int
    {
        $known = Media::whereNotNull('path')->pluck('path')->flip();
        $n = 0;
        foreach (Storage::disk('public')->files('uploads') as $path) {
            if (isset($known[$path]) || str_starts_with(basename($path), '.')) {
                continue;
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (! in_array($ext, [...self::IMAGE_EXT, ...self::VIDEO_EXT], true)) {
                continue;
            }
            $abs = Storage::disk('public')->path($path);
            $info = $ext === 'svg' || in_array($ext, self::VIDEO_EXT, true) ? false : @getimagesize($abs);
            Media::create([
                'name' => pathinfo($path, PATHINFO_FILENAME), 'path' => $path, 'url' => '/storage/'.$path,
                'type' => in_array($ext, self::VIDEO_EXT, true) ? 'video' : ($ext === 'svg' ? 'logo' : 'photo'),
                'mime' => $info['mime'] ?? null, 'size' => filesize($abs), 'width' => $info[0] ?? null, 'height' => $info[1] ?? null,
            ]);
            $n++;
        }

        return $n;
    }

    public static function remove(Media $m): void
    {
        if ($m->path && ! $m->external) {
            Storage::disk('public')->delete($m->path);
        }
        $m->delete();
    }

    /**
     * Where each media item is used: [media id => [labels]].
     *
     * @param  Collection<int, Media>  $items
     */
    public static function usage(Collection $items): array
    {
        $stacks = [];
        foreach (Content::get(['key', 'value']) as $c) {
            $stacks[] = ['Page · '.$c->key, (string) $c->value];
        }
        foreach (Setting::get(['key', 'value']) as $s) {
            $stacks[] = ['Setting · '.$s->key, (string) $s->value];
        }
        foreach (Course::get(['title', 'image', 'body']) as $c) {
            $stacks[] = ['Course · '.$c->title, $c->image.' '.$c->body];
        }
        foreach (Post::get(['title', 'image', 'body']) as $p) {
            $stacks[] = ['Post · '.$p->title, $p->image.' '.$p->body];
        }

        $out = [];
        foreach ($items as $m) {
            $needle = $m->url;
            $out[$m->id] = [];
            foreach ($stacks as [$label, $text]) {
                if ($text !== '' && str_contains($text, $needle)) {
                    $out[$m->id][] = $label;
                }
            }
            $out[$m->id] = array_slice(array_values(array_unique($out[$m->id])), 0, 30);
        }

        return $out;
    }

    protected static function toWebp(string $src, string $ext): ?array
    {
        if (! function_exists('imagewebp')) {
            return null;
        }
        $img = $ext === 'png' ? @imagecreatefrompng($src) : @imagecreatefromjpeg($src);
        if (! $img) {
            return null;
        }
        if ($ext === 'png') {
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);
        }
        if (imagesx($img) > 2400) {
            $scaled = imagescale($img, 2400);
            imagedestroy($img);
            $img = $scaled;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'wp');
        $ok = imagewebp($img, $tmp, 82);
        $w = imagesx($img);
        $h = imagesy($img);
        imagedestroy($img);

        return $ok ? [$tmp, $w, $h] : null;
    }

    /** Remove scripts, event handlers and external references from an uploaded SVG. */
    public static function cleanSvg(string $svg): string
    {
        $svg = preg_replace('#<\s*(script|foreignObject|iframe|object|embed)\b.*?(</\s*\1\s*>|/>)#is', '', $svg);
        $svg = preg_replace('#<\?(?!xml).*?\?>#s', '', $svg);
        $svg = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = preg_replace('/(href|xlink:href)\s*=\s*("|\')\s*(javascript|data:text)[^"\']*\2/i', '', $svg);

        return $svg;
    }
}
