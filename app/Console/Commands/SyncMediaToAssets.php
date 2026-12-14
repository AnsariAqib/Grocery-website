<?php

namespace App\Console\Commands;

use App\Models\Catalogue;
use App\Models\Category;
use App\Models\CategoryBanner;
use App\Models\CategoryPanel;
use App\Models\Certificate;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\Leader;
use App\Models\Logo;
use App\Models\Product;
use App\Models\PromoPopup;
use App\Models\Promotion;
use App\Models\Reel;
use App\Models\Setting;
use App\Models\Store;
use App\Support\MediaPath;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class SyncMediaToAssets extends Command
{
    protected $signature = 'media:sync-assets';

    protected $description = 'Merge legacy upload folders into public/assets and normalize database media paths to public/assets';

    public function handle(): int
    {
        $copied = 0;

        foreach ([storage_path('app/public'), public_path('uploads')] as $sourceRoot) {
            if (! is_dir($sourceRoot)) {
                continue;
            }

            foreach (File::allFiles($sourceRoot) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                if (str_starts_with($relative, 'livewire-tmp/')) {
                    continue;
                }

                $target = public_path('assets/'.$relative);
                $webpSibling = preg_match('/\.(jpe?g|png)$/i', $target) === 1
                    ? (string) preg_replace('/\.(jpe?g|png)$/i', '.webp', $target)
                    : null;

                if (! is_file($target) && ($webpSibling === null || ! is_file($webpSibling))) {
                    File::ensureDirectoryExists(dirname($target));
                    File::copy($file->getPathname(), $target);
                    $copied++;
                }
            }
        }

        $updatedRows = 0;

        /** @var array<int, array{0: class-string<Model>, 1: array<int, string>}> $targets */
        $targets = [
            [Catalogue::class, ['file']],
            [Category::class, ['image']],
            [CategoryBanner::class, ['background_image']],
            [CategoryPanel::class, ['art_image']],
            [Certificate::class, ['certificate_image', 'logo_image', 'pdf_file']],
            [GalleryImage::class, ['image']],
            [HeroSlide::class, ['image']],
            [Leader::class, ['photo']],
            [Logo::class, ['image']],
            [Product::class, ['image', 'images', 'variants']],
            [PromoPopup::class, ['image']],
            [Promotion::class, ['image']],
            [Reel::class, ['cover_image', 'video_file']],
            [Store::class, ['image', 'gallery']],
        ];

        foreach ($targets as [$modelClass, $columns]) {
            $modelClass::query()->chunkById(100, function ($rows) use ($columns, &$updatedRows): void {
                foreach ($rows as $row) {
                    $dirty = false;

                    foreach ($columns as $column) {
                        $value = $row->getAttribute($column);
                        if (empty($value)) {
                            continue;
                        }

                        $changed = false;
                        $normalized = $this->normalizeValue($value, $changed);
                        if ($changed) {
                            $row->setAttribute($column, $normalized);
                            $dirty = true;
                        }
                    }

                    if ($dirty) {
                        $row->saveQuietly();
                        $updatedRows++;
                    }
                }
            });
        }

        $brandLogo = Setting::val('brand_logo');
        if (is_string($brandLogo) && $brandLogo !== '') {
            $changed = false;
            $normalized = $this->normalizeValue($brandLogo, $changed);
            if ($changed) {
                Setting::where('key', 'brand_logo')->update(['value' => $normalized]);
                $updatedRows++;
            }
        }

        $rawOffers = Setting::val('home_offers');
        if (is_string($rawOffers) && $rawOffers !== '') {
            $decoded = json_decode($rawOffers, true);
            if (is_array($decoded) && is_array($decoded['cards'] ?? null)) {
                $offersChanged = false;
                foreach ($decoded['cards'] as $idx => $card) {
                    if (! is_array($card) || empty($card['image'])) {
                        continue;
                    }
                    $c = false;
                    $norm = $this->normalizeValue((string) $card['image'], $c);
                    if ($c) {
                        $decoded['cards'][$idx]['image'] = $norm;
                        $offersChanged = true;
                    }
                }
                if ($offersChanged) {
                    Setting::where('key', 'home_offers')->update(['value' => json_encode($decoded, JSON_UNESCAPED_SLASHES)]);
                    $updatedRows++;
                }
            }
        }

        $this->info("Copied {$copied} file(s) to public/assets and normalized {$updatedRows} record(s).");

        return self::SUCCESS;
    }

    private function normalizeValue(mixed $value, bool &$changed): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
                return $value;
            }

            $rel = MediaPath::stripKnownPrefix($trimmed);
            $resolved = $this->resolveExistingAsset($rel);

            if ($resolved !== null && $resolved !== $value) {
                $changed = true;

                return $resolved;
            }

            return $value;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                if ($key === 'image' || $key === 'images' || is_int($key) || is_array($item)) {
                    $value[$key] = $this->normalizeValue($item, $changed);
                }
            }

            return $value;
        }

        return $value;
    }

    private function resolveExistingAsset(string $rel): ?string
    {
        if (is_file(public_path('assets/'.$rel))) {
            return $rel;
        }

        if (preg_match('/\.(jpe?g|png)$/i', $rel) === 1) {
            $webp = (string) preg_replace('/\.(jpe?g|png)$/i', '.webp', $rel);
            if (is_file(public_path('assets/'.$webp))) {
                return $webp;
            }
        }

        return null;
    }
}
