<?php

namespace Database\Seeders\Concerns;

use Spatie\MediaLibrary\HasMedia;

/**
 * Attaches images from database/seeders/media/{folder}/ to a model.
 *
 * Media is stored flat in storage/app/public/images/ (FlatPathGenerator), so a
 * file name that already exists there would be overwritten. Pass a $prefix
 * (e.g. "category-") when the seed file names are not already unique.
 */
trait AttachesSeedMedia
{
    protected function mediaPath(string $relative = ''): string
    {
        return database_path('seeders/media' . ($relative !== '' ? '/' . ltrim($relative, '/') : ''));
    }

    /**
     * @param  string|string[]  $files  file names relative to media/{$folder}/, in display order
     */
    protected function attachSeedMedia(HasMedia $model, string $collection, string $folder, string|array $files, string $prefix = ''): int
    {
        if ($model->getMedia($collection)->isNotEmpty()) {
            return 0;
        }

        $attached = 0;
        foreach ((array) $files as $file) {
            $path = $this->mediaPath("{$folder}/{$file}");
            if (! is_file($path)) {
                $this->command?->warn("  Missing seed image: media/{$folder}/{$file}");
                continue;
            }
            try {
                $model->addMedia($path)
                    ->preservingOriginal()
                    ->usingFileName($prefix . basename($file))
                    ->toMediaCollection($collection);
                $attached++;
            } catch (\Throwable $e) {
                // "Disk named `public` cannot be accessed" only means the write returned
                // false (the disk has 'throw' => false), so find the real OS error. The
                // rest of this model's files would fail the same way — stop here.
                $why = $this->diskWriteError($path, $prefix . basename($file)) ?? $e->getMessage();
                $this->command?->error("  Images skipped (media/{$folder}/{$file}): {$why}");
                break;
            }
        }

        return $attached;
    }

    /** Repeats the failed copy by hand and returns the operating-system error, or null if it works. */
    private function diskWriteError(string $source, string $fileName): ?string
    {
        $root = (string) config('filesystems.disks.' . config('media-library.disk_name') . '.root');
        $dir = $root . DIRECTORY_SEPARATOR . 'images';
        $target = $dir . DIRECTORY_SEPARATOR . $fileName;
        $probe = $target . '.seed-probe';
        $user = function_exists('posix_geteuid')
            ? (posix_getpwuid(posix_geteuid())['name'] ?? (string) posix_geteuid())
            : get_current_user();

        $error = null;
        set_error_handler(function (int $level, string $message) use (&$error): bool {
            $error ??= $message;

            return true;
        });
        try {
            $ok = (is_dir($dir) || mkdir($dir, 0755, true)) && copy($source, $probe);
            if ($ok && is_file($target) && ! is_writable($target)) {
                $ok = false;
                $error = "{$target} already exists and is not writable";
            }
            if (is_file($probe)) {
                unlink($probe);
            }
        } finally {
            restore_error_handler();
        }

        return $ok ? null : "cannot write to {$dir} as user '{$user}' — " . ($error ?? 'unknown error');
    }
}
