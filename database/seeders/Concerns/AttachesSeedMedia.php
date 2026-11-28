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
                $this->command?->warn("  Image failed (media/{$folder}/{$file}): {$e->getMessage()}");
                $this->reportDiskProblem($prefix . basename($file));
            }
        }

        return $attached;
    }

    /**
     * "Disk named `public` cannot be accessed" only means the write returned false
     * (the disk has 'throw' => false), so work out and print the actual reason once.
     */
    private function reportDiskProblem(string $fileName): void
    {
        static $reported = false;
        if ($reported) {
            return;
        }
        $reported = true;

        $root = (string) config('filesystems.disks.' . config('media-library.disk_name') . '.root');
        $dir = $root . DIRECTORY_SEPARATOR . 'images';
        $target = $dir . DIRECTORY_SEPARATOR . $fileName;
        $user = function_exists('posix_geteuid')
            ? (posix_getpwuid(posix_geteuid())['name'] ?? (string) posix_geteuid())
            : get_current_user();
        $free = @disk_free_space(is_dir($dir) ? $dir : dirname($root));

        $reason = match (true) {
            ! is_dir($root) => "{$root} does not exist — create it (mkdir -p) and make it writable",
            ! is_dir($dir) && ! is_writable($root) => "{$root} is not writable by user '{$user}', so images/ cannot be created",
            is_dir($dir) && ! is_writable($dir) => "{$dir} is not writable by user '{$user}'",
            is_file($target) && ! is_writable($target) => "{$target} already exists and is not writable by user '{$user}'",
            $free !== false && $free < 20 * 1024 * 1024 => 'the disk is full (' . round($free / 1048576, 1) . ' MB free)',
            default => "no permission problem found on {$dir} (user '{$user}', "
                . ($free === false ? 'free space unknown' : round($free / 1048576) . ' MB free')
                . ') — most likely the hosting account quota or inode limit is exhausted',
        };

        $this->command?->error("  Cannot write media: {$reason}");
    }
}
