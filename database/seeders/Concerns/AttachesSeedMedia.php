<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;

/**
 * Attaches images from database/seeders/media/{folder}/ to a model.
 *
 * Media is stored flat in storage/app/public/images/ (FlatPathGenerator), so a
 * file name that already exists there would be overwritten. Pass a $prefix
 * (e.g. "category-") when the seed file names are not already unique.
 *
 * A file that is already in storage/app/public/images/ (uploaded by hand, e.g.
 * through the hosting panel) is only registered in the database — nothing is
 * copied, so seeding works on hosts where PHP cannot write to that folder.
 */
trait AttachesSeedMedia
{
    protected function mediaPath(string $relative = ''): string
    {
        return database_path('seeders/media' . ($relative !== '' ? '/' . ltrim($relative, '/') : ''));
    }

    /** Folder on the media disk that holds every media file (see FlatPathGenerator). */
    protected function mediaDiskPath(string $fileName = ''): string
    {
        $root = (string) config('filesystems.disks.' . config('media-library.disk_name') . '.root');

        return $root . DIRECTORY_SEPARATOR . 'images' . ($fileName !== '' ? DIRECTORY_SEPARATOR . $fileName : '');
    }

    /**
     * Creates the media record for a file that is already on the media disk, together
     * with whichever of the model's conversions ("{name}-{conversion}.webp") are there too.
     */
    private function registerUploadedMedia(HasMedia $model, string $collection, string $fileName): void
    {
        $disk = config('media-library.disk_name');
        $base = pathinfo($fileName, PATHINFO_FILENAME);

        $media = $model->media()->make([
            'uuid' => (string) Str::uuid(),
            'collection_name' => $collection,
            'name' => $base,
            'file_name' => $fileName,
            'mime_type' => File::mimeType($this->mediaDiskPath($fileName)) ?: 'image/jpeg',
            'disk' => $disk,
            'conversions_disk' => $disk,
            'size' => filesize($this->mediaDiskPath($fileName)),
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $model->registerMediaConversions($media);
        $generated = [];
        foreach ($model->mediaConversions as $conversion) {
            if ($conversion->shouldBePerformedOn($collection)
                && is_file($this->mediaDiskPath($conversion->getConversionFile($media)))) {
                $generated[$conversion->getName()] = true;
            }
        }
        $model->mediaConversions = [];

        $media->generated_conversions = $generated;
        $media->save();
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
            if (is_file($this->mediaDiskPath($prefix . basename($file)))) {
                $this->registerUploadedMedia($model, $collection, $prefix . basename($file));
                $attached++;
                continue;
            }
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
        $dir = $this->mediaDiskPath();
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
