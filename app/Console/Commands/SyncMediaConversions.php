<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Marks which conversions (WebP thumbnails) really exist on disk for every media
 * record. Run it after uploading conversion files by hand (e.g. through the hosting
 * panel) — the site only uses a thumbnail once its record says it was generated.
 */
class SyncMediaConversions extends Command
{
    protected $signature = 'media:sync-conversions';

    protected $description = 'Update media records to match the conversion files present on disk';

    public function handle(): int
    {
        $updated = 0;
        $withAll = 0;
        $total = 0;

        Media::query()->with('model')->chunkById(200, function ($items) use (&$updated, &$withAll, &$total) {
            foreach ($items as $media) {
                if (! $media->model) {
                    continue;
                }

                $conversions = ConversionCollection::createForMedia($media);
                if ($conversions->isEmpty()) {
                    continue;
                }
                $total++;

                $generated = [];
                foreach ($conversions as $conversion) {
                    if (is_file($media->getPath($conversion->getName()))) {
                        $generated[$conversion->getName()] = true;
                    }
                }

                if (count($generated) === $conversions->count()) {
                    $withAll++;
                }

                if ($generated != $media->generated_conversions) {
                    $media->generated_conversions = $generated;
                    $media->saveQuietly();
                    $updated++;
                }
            }
        });

        $this->info("Checked {$total} images: {$withAll} have all their thumbnails on disk, {$updated} records updated.");
        if ($withAll < $total) {
            $this->warn(($total - $withAll) . ' images are missing thumbnail files — upload the *.webp files to storage/app/public/images/ and run this again.');
        }

        return self::SUCCESS;
    }
}
