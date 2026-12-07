<?php

namespace App\Services;

use App\Models\Redirect;
use App\Support\Cms;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Backup = one .zip: manifest.json + data/<table>.ndjson (one JSON row per line) + files/uploads/*.
 * Admin accounts, sessions, caches and logs are never part of it — a restore can never lock you out.
 */
class BackupService
{
    public const FORMAT = 1;

    public const CONTENT_TABLES = ['settings', 'contents', 'posts', 'courses', 'videos', 'forms', 'redirects', 'blocklist', 'media'];

    public const LEAD_TABLES = ['form_submissions', 'lead_notes'];

    /** Setting keys holding API tokens / passwords: left out unless asked for, and never deleted by a restore. */
    public const SECRET = '/token|secret|password|api_key/i';

    public static function dir(): string
    {
        $d = storage_path('app/backups');
        if (! is_dir($d)) {
            mkdir($d, 0775, true);
        }

        return $d;
    }

    public static function path(string $name): string
    {
        abort_unless(preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.zip$/', $name) && is_file(self::dir().'/'.$name), 404);

        return self::dir().'/'.$name;
    }

    /** @return array<int, array{name:string,size:int,at:\Illuminate\Support\Carbon,kind:string}> newest first */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::dir().'/*.zip') ?: [] as $f) {
            $n = basename($f);
            $out[] = [
                'name' => $n, 'size' => filesize($f), 'at' => \Illuminate\Support\Carbon::createFromTimestamp(filemtime($f)),
                'kind' => str_starts_with($n, 'before-restore') ? 'safety copy' : (str_starts_with($n, 'uploaded') ? 'uploaded' : 'backup'),
            ];
        }
        usort($out, fn ($a, $b) => $b['at'] <=> $a['at']);

        return $out;
    }

    public static function create(bool $leads = true, bool $media = true, bool $secrets = false, string $prefix = 'backup'): string
    {
        $name = $prefix.'-'.now()->format('Ymd-His').'.zip';
        $file = self::dir().'/'.$name;
        $zip = new ZipArchive;
        throw_unless($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true, \RuntimeException::class, 'Could not create the backup file.');

        $tables = array_merge(self::CONTENT_TABLES, $leads ? self::LEAD_TABLES : []);
        $counts = [];
        $tmp = [];
        foreach ($tables as $t) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            $f = tempnam(sys_get_temp_dir(), 'bk');
            $h = fopen($f, 'w');
            $n = 0;
            foreach (DB::table($t)->orderBy(Schema::hasColumn($t, 'id') ? 'id' : Schema::getColumnListing($t)[0])->cursor() as $row) {
                $row = (array) $row;
                if ($t === 'settings' && ! $secrets && preg_match(self::SECRET, (string) ($row['key'] ?? ''))) {
                    continue;
                }
                fwrite($h, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                $n++;
            }
            fclose($h);
            $zip->addFile($f, "data/$t.ndjson");
            $tmp[] = $f;
            $counts[$t] = $n;
        }

        $files = 0;
        if ($media) {
            foreach (Storage::disk('public')->allFiles('uploads') as $rel) {
                $zip->addFile(Storage::disk('public')->path($rel), 'files/'.$rel);
                $files++;
            }
        }

        $zip->addFromString('manifest.json', json_encode([
            'format' => self::FORMAT, 'app' => config('app.name'), 'site' => url('/'), 'created_at' => now()->toIso8601String(),
            'includes' => ['leads' => $leads, 'media' => $media, 'secrets' => $secrets],
            'tables' => $counts, 'files' => $files,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close(); // the temp files must stay until here
        foreach ($tmp as $f) {
            @unlink($f);
        }

        return $name;
    }

    /** Keep the newest $keep regular backups (safety copies and uploads are never pruned). */
    public static function prune(int $keep = 10): int
    {
        $gone = 0;
        foreach (array_slice(array_values(array_filter(self::all(), fn ($b) => $b['kind'] === 'backup')), $keep) as $b) {
            @unlink(self::dir().'/'.$b['name']);
            $gone++;
        }

        return $gone;
    }

    /** Read and check a backup's manifest. @throws \InvalidArgumentException when it is not one of ours */
    public static function inspect(string $file): array
    {
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            throw new \InvalidArgumentException('This is not a valid .zip file.');
        }
        $raw = $zip->getFromName('manifest.json');
        $zip->close();
        $m = $raw ? json_decode($raw, true) : null;
        if (! is_array($m) || ($m['format'] ?? null) !== self::FORMAT || ! isset($m['tables'])) {
            throw new \InvalidArgumentException('This zip is not a backup made by this CMS (manifest.json is missing or has another format).');
        }

        return $m;
    }

    /**
     * Replace the site's content with a backup. Everything in the database happens in one transaction:
     * if anything fails, nothing changes. A safety copy of the current site is made first.
     *
     * @return array{safety:string, tables:array<string,int>, files:int}
     */
    public static function restore(string $file, bool $leads, bool $files): array
    {
        $m = self::inspect($file);
        $leads = $leads && ($m['includes']['leads'] ?? false);
        $files = $files && ($m['includes']['media'] ?? false);
        $safety = self::create(true, true, true, 'before-restore');

        $zip = new ZipArchive;
        $zip->open($file);
        $done = [];

        try {
            DB::transaction(function () use ($zip, $m, $leads, &$done) { // any failure rolls the whole database part back
                Schema::disableForeignKeyConstraints();
                try {
                    $tables = array_merge(self::CONTENT_TABLES, $leads ? self::LEAD_TABLES : []);
                    foreach ($tables as $t) {
                        if (! isset($m['tables'][$t]) || ! Schema::hasTable($t)) {
                            continue;
                        }
                        $stream = $zip->getStream("data/$t.ndjson");
                        if (! $stream) {
                            continue;
                        }
                        $cols = array_flip(Schema::getColumnListing($t));
                        if ($t === 'settings') {
                            // wipe everything except the saved API tokens/secrets (a backup without secrets must not erase them)
                            foreach (DB::table('settings')->pluck('key') as $k) {
                                if (! preg_match(self::SECRET, (string) $k)) {
                                    DB::table('settings')->where('key', $k)->delete();
                                }
                            }
                        } else {
                            DB::table($t)->delete();
                        }
                        $batch = [];
                        $n = 0;
                        while (($line = fgets($stream)) !== false) {
                            $row = json_decode($line, true);
                            if (! is_array($row)) {
                                continue;
                            }
                            $row = array_intersect_key($row, $cols); // a newer/older schema may have other columns
                            if ($t === 'settings') {
                                DB::table('settings')->where('key', $row['key'] ?? '')->delete(); // a kept secret is replaced only if the backup has it
                            }
                            $batch[] = $row;
                            $n++;
                            if (count($batch) >= 200) {
                                DB::table($t)->insert($batch);
                                $batch = [];
                            }
                        }
                        if ($batch) {
                            DB::table($t)->insert($batch);
                        }
                        fclose($stream);
                        $done[$t] = $n;
                    }
                } finally {
                    Schema::enableForeignKeyConstraints();
                }
            });
        } catch (\Throwable $e) {
            $zip->close();
            throw $e;
        }

        $nFiles = 0;
        if ($files) {
            $ext = array_merge(MediaService::IMAGE_EXT, MediaService::VIDEO_EXT);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $e = $zip->getNameIndex($i);
                $st = $zip->statIndex($i);
                // only plain files directly inside uploads/, with a media extension — nothing can escape that folder
                if (! preg_match('#^files/uploads/([A-Za-z0-9][A-Za-z0-9._-]*)\.([A-Za-z0-9]+)$#', $e, $mm) || ! in_array(strtolower($mm[2]), $ext, true) || $st['size'] > MediaService::MAX_VIDEO) {
                    continue;
                }
                $data = $zip->getFromIndex($i);
                if (strtolower($mm[2]) === 'svg') {
                    $data = MediaService::cleanSvg((string) $data);
                }
                Storage::disk('public')->put('uploads/'.$mm[1].'.'.$mm[2], $data);
                $nFiles++;
            }
        }
        $zip->close();

        Cms::flush();
        Redirect::forget();

        return ['safety' => $safety, 'tables' => $done, 'files' => $nFiles];
    }
}
