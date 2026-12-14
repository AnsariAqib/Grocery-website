<?php

namespace App\Traits;

use App\Services\ImageCompressor;

/**
 * Automatically converts uploaded image columns to optimized WebP on save.
 *
 * Usage: add this trait to any Eloquent model and define a
 * $compressibleImages property listing the image attribute names.
 *
 *     use CompressesUploadedImages;
 *     protected array $compressibleImages = ['image'];
 */
trait CompressesUploadedImages
{
    public static function bootCompressesUploadedImages(): void
    {
        static::saved(function ($model) {
            $columns = $model->compressibleImages ?? ['image'];
            $disk = $model->compressibleDisk ?? 'public_assets';
            $compressor = app(ImageCompressor::class);
            $dirty = false;

            foreach ($columns as $column) {
                if (! $model->wasRecentlyCreated && ! $model->wasChanged($column)) {
                    continue;
                }

                $value = $model->getAttribute($column);
                if (empty($value)) {
                    continue;
                }

                $changed = false;
                $converted = self::convertMediaAttributeToWebp($value, $compressor, $disk, $changed);

                if ($changed) {
                    $model->setAttribute($column, $converted);
                    $dirty = true;
                }
            }

            if ($dirty) {
                $model->saveQuietly();
            }
        });
    }

    private static function convertMediaAttributeToWebp(mixed $value, ImageCompressor $compressor, string $disk, bool &$changed): mixed
    {
        if (is_string($value)) {
            if ($value === '' || str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                return $value;
            }

            $result = $compressor->convertToWebp($value, $disk);
            if ($result['path'] !== $value) {
                $changed = true;
            }

            return $result['path'];
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::convertMediaAttributeToWebp($item, $compressor, $disk, $changed);
            }

            return $value;
        }

        return $value;
    }
}
