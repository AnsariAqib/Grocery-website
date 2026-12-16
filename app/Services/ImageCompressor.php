<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\UploadDebug;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class ImageCompressor
{
    /**
     * Directories inside public/assets that hold uploaded images.
     */
    private const UPLOAD_DIRS = [
        'hero',
        'products',
        'categories',
        'logos',
        'panels',
        'promotions',
        'stores',
        'certificates',
        'reels',
        'leaders',
        'category-banners',
        'popups',
        'gallery',
        'branding',
        'offers',
        'seo',
    ];

    /**
     * Extensions we can safely compress via GD.
     */
    private const COMPRESSIBLE = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Files smaller than this (bytes) are not worth re-encoding.
     */
    private const MIN_SIZE = 10 * 1024; // 10 KB

    /**
     * Convert an uploaded JPG/PNG/WebP file on the given disk to optimized WebP.
     *
     * @return array{path: string, bytes_saved: int}
     */
    public function convertToWebp(string $path, string $disk = 'public_assets'): array
    {
        $storage = Storage::disk($disk);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $dir = pathinfo($path, PATHINFO_DIRNAME);
        $name = pathinfo($path, PATHINFO_FILENAME);
        $targetRelative = ($dir !== '' && $dir !== '.') ? "{$dir}/{$name}.webp" : "{$name}.webp";

        if (! $storage->exists($path)) {
            if (in_array($extension, ['jpg', 'jpeg', 'png'], true) && $storage->exists($targetRelative)) {
                return ['path' => $targetRelative, 'bytes_saved' => 0];
            }

            return ['path' => $path, 'bytes_saved' => 0];
        }

        if (! in_array($extension, self::COMPRESSIBLE, true)) {
            return ['path' => $path, 'bytes_saved' => 0];
        }

        $originalSize = $storage->size($path);

        if ($extension === 'webp' && (! $this->isEnabled() || $originalSize < self::MIN_SIZE)) {
            return ['path' => $path, 'bytes_saved' => 0];
        }

        $previousMemory = ini_get('memory_limit');

        try {
            // Temporarily raise memory for GD — large PNGs can need 100MB+ in RAM.
            ini_set('memory_limit', '512M');

            $quality = max(80, $this->quality());
            $fullPath = $storage->path($path);
            $raw = file_get_contents($fullPath);

            if ($raw === false) {
                return ['path' => $path, 'bytes_saved' => 0];
            }

            $manager = new ImageManager(new GdDriver);
            $image = $manager->decode($raw);

            // Preserve sharp quality while capping oversized dimensions
            if ($image->width() > 1920) {
                $image->scale(width: 1920);
            }

            $encodedString = (string) $image->encode(new WebpEncoder(quality: $quality));
            $newSize = strlen($encodedString);

            if ($encodedString === '' || ($extension === 'webp' && $newSize >= $originalSize)) {
                return ['path' => $path, 'bytes_saved' => 0];
            }

            $targetFull = $storage->path($targetRelative);

            if (file_put_contents($targetFull, $encodedString) === false) {
                UploadDebug::log('compress write failed', [
                    'path' => $targetRelative,
                    'full_path' => $targetFull,
                    'writable' => is_writable(dirname($targetFull)),
                ]);

                return ['path' => $path, 'bytes_saved' => 0];
            }

            if ($targetRelative !== $path && is_file($fullPath)) {
                @unlink($fullPath);
            }

            return [
                'path' => $targetRelative,
                'bytes_saved' => max(0, $originalSize - $newSize),
            ];
        } catch (\Throwable $e) {
            Log::warning("ImageCompressor: failed to convert/compress [{$path}]", [
                'error' => $e->getMessage(),
            ]);

            UploadDebug::log('compress threw', [
                'path' => $path,
                'error' => $e->getMessage(),
                'class' => get_class($e),
            ]);

            return ['path' => $path, 'bytes_saved' => 0];
        } finally {
            ini_set('memory_limit', $previousMemory ?: '128M');
        }
    }

    /**
     * Compress a single file on the given disk.
     *
     * @return int Bytes saved (0 if skipped / not compressible).
     */
    public function compressFile(string $path, string $disk = 'public_assets'): int
    {
        return $this->convertToWebp($path, $disk)['bytes_saved'];
    }

    /**
     * Compress and WebP-convert every image across all upload directories.
     *
     * @return array{compressed: int, skipped: int, bytes_saved: int}
     */
    public function compressBulk(): array
    {
        $stats = ['compressed' => 0, 'skipped' => 0, 'bytes_saved' => 0];

        $storage = Storage::disk('public_assets');

        foreach (self::UPLOAD_DIRS as $dir) {
            if (! $storage->exists($dir)) {
                continue;
            }

            $files = $storage->allFiles($dir);

            foreach ($files as $file) {
                $saved = $this->compressFile($file, 'public_assets');

                if ($saved > 0) {
                    $stats['compressed']++;
                    $stats['bytes_saved'] += $saved;
                } else {
                    $stats['skipped']++;
                }
            }
        }

        return $stats;
    }

    public function isEnabled(): bool
    {
        return Setting::bool('image_compression_enabled', true);
    }

    public function quality(): int
    {
        $q = (int) Setting::val('image_compression_quality', 85);

        return max(1, min(100, $q));
    }
}
