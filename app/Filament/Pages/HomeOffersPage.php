<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

/**
 * Admin page under "Home Page -> Offer & Sale" to manage unlimited dynamic
 * promotional offer cards (1:1 image, badge, title, subtitle, button text,
 * link, order controls, per-card ON/OFF toggle, and master section toggle).
 */
class HomeOffersPage extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Home Page';

    protected static ?string $navigationLabel = 'Offer & Sale';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Offer & Sale';

    protected static ?string $slug = 'home-offers';

    protected string $view = 'filament.pages.home-offers';

    public bool $sectionEnabled = true;

    /** @var array<int, array<string, mixed>> */
    public array $cards = [];

    public bool $modalOpen = false;
    public ?string $editingId = null;
    public bool $cardEnabled = true;
    public string $badge = '';
    public string $titleInput = '';
    public string $subtitle = '';
    public string $buttonText = 'Shop Now';
    public string $href = '/products';
    public string $imageUrl = '';
    public $photo = null;

    public static function paletteForIndex(int $index): array
    {
        $palettes = [
            [
                'label' => 'Green',
                'swatch' => '#D4ECC4',
                'bg' => 'linear-gradient(135deg, #E8F5DF 0%, #D4ECC4 100%)',
                'icon' => 'fa-leaf',
                'iconColor' => '#3F9C1E',
            ],
            [
                'label' => 'Cream',
                'swatch' => '#F9E6BF',
                'bg' => 'linear-gradient(135deg, #FDF4E1 0%, #F9E6BF 100%)',
                'icon' => 'fa-tag',
                'iconColor' => '#D97706',
            ],
            [
                'label' => 'Blue',
                'swatch' => '#CEE2F7',
                'bg' => 'linear-gradient(135deg, #E4F0FB 0%, #CEE2F7 100%)',
                'icon' => 'fa-gift',
                'iconColor' => '#0D9488',
            ],
        ];

        return $palettes[$index % 3];
    }

    public static function defaults(): array
    {
        return [
            'enabled' => true,
            'cards' => [
                [
                    'id' => 'offer-default-1',
                    'enabled' => true,
                    'badge' => 'Seasonal Fresh',
                    'icon' => 'fa-leaf',
                    'iconColor' => '#3F9C1E',
                    'title' => 'Up to 30% OFF',
                    'subtitle' => 'on Fresh Fruits',
                    'buttonText' => 'Shop Now',
                    'href' => '/products',
                    'image' => '/assets/fruits and veggies.png',
                    'bg' => 'linear-gradient(135deg, #E8F5DF 0%, #D4ECC4 100%)',
                ],
                [
                    'id' => 'offer-default-2',
                    'enabled' => true,
                    'badge' => 'Pantry Savings',
                    'icon' => 'fa-tag',
                    'iconColor' => '#D97706',
                    'title' => 'Up to 25% OFF',
                    'subtitle' => 'on Everyday Staples',
                    'buttonText' => 'Shop Now',
                    'href' => '/products',
                    'image' => '/assets/store-categories-products.png',
                    'bg' => 'linear-gradient(135deg, #FDF4E1 0%, #F9E6BF 100%)',
                ],
                [
                    'id' => 'offer-default-3',
                    'enabled' => true,
                    'badge' => 'Snack Bonanza',
                    'icon' => 'fa-gift',
                    'iconColor' => '#0D9488',
                    'title' => 'Buy 1 Get 1 FREE',
                    'subtitle' => 'on Selected Snacks',
                    'buttonText' => 'Shop Now',
                    'href' => '/products',
                    'image' => '/assets/cat-7.jpg',
                    'bg' => 'linear-gradient(135deg, #E4F0FB 0%, #CEE2F7 100%)',
                ],
            ],
        ];
    }

    public static function getConfig(): array
    {
        $raw = Setting::val('home_offers');
        $config = self::defaults();

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['cards']) && is_array($decoded['cards'])) {
                $config = $decoded;
            }
        }

        $cards = [];
        foreach (array_values($config['cards'] ?? []) as $idx => $card) {
            if (! is_array($card)) {
                continue;
            }
            $palette = self::paletteForIndex($idx);
            $cards[] = [
                'id' => (string) ($card['id'] ?? 'offer-'.($idx + 1)),
                'enabled' => (bool) ($card['enabled'] ?? true),
                'badge' => (string) ($card['badge'] ?? ''),
                'icon' => (string) ($card['icon'] ?? $palette['icon']),
                'iconColor' => (string) ($card['iconColor'] ?? $palette['iconColor']),
                'title' => (string) ($card['title'] ?? ''),
                'subtitle' => (string) ($card['subtitle'] ?? ''),
                'buttonText' => trim((string) ($card['buttonText'] ?? '')) ?: 'Shop Now',
                'href' => trim((string) ($card['href'] ?? '')) ?: '/products',
                'image' => self::resolveOfferImage($card['image'] ?? null),
                'bg' => $palette['bg'],
            ];
        }

        return [
            'enabled' => (bool) ($config['enabled'] ?? true),
            'cards' => $cards,
        ];
    }

    public function mount(): void
    {
        $cfg = self::getConfig();
        $this->sectionEnabled = (bool) ($cfg['enabled'] ?? true);
        $this->cards = $cfg['cards'] ?? [];
    }

    public function toggleSection(): void
    {
        $this->sectionEnabled = ! $this->sectionEnabled;
        $this->persist();

        Notification::make()
            ->title($this->sectionEnabled ? 'Offer & Sale section enabled!' : 'Offer & Sale section hidden!')
            ->success()
            ->send();
    }

    public function toggleCard(string $id): void
    {
        foreach ($this->cards as &$card) {
            if (($card['id'] ?? '') === $id) {
                $card['enabled'] = ! ((bool) ($card['enabled'] ?? true));
                break;
            }
        }
        unset($card);

        $this->persist();

        Notification::make()
            ->title('Offer card status updated!')
            ->success()
            ->send();
    }

    public function moveUp(string $id): void
    {
        $index = $this->findIndex($id);
        if ($index === null || $index <= 0) {
            return;
        }

        [$this->cards[$index - 1], $this->cards[$index]] = [$this->cards[$index], $this->cards[$index - 1]];
        $this->cards = array_values($this->cards);
        $this->persist();
    }

    public function moveDown(string $id): void
    {
        $index = $this->findIndex($id);
        if ($index === null || $index >= count($this->cards) - 1) {
            return;
        }

        [$this->cards[$index], $this->cards[$index + 1]] = [$this->cards[$index + 1], $this->cards[$index]];
        $this->cards = array_values($this->cards);
        $this->persist();
    }

    public function openAdd(): void
    {
        $this->editingId = null;
        $this->cardEnabled = true;
        $this->badge = '';
        $this->titleInput = '';
        $this->subtitle = '';
        $this->buttonText = 'Shop Now';
        $this->href = '/products';
        $this->imageUrl = asset('assets/fruits and veggies.png');
        $this->photo = null;
        $this->modalOpen = true;
    }

    public function openEdit(string $id): void
    {
        $found = collect($this->cards)->firstWhere('id', $id);
        if (! $found) {
            return;
        }

        $this->editingId = $id;
        $this->cardEnabled = (bool) ($found['enabled'] ?? true);
        $this->badge = (string) ($found['badge'] ?? '');
        $this->titleInput = (string) ($found['title'] ?? '');
        $this->subtitle = (string) ($found['subtitle'] ?? '');
        $this->buttonText = trim((string) ($found['buttonText'] ?? '')) ?: 'Shop Now';
        $this->href = (string) ($found['href'] ?? '/products');
        $this->imageUrl = self::resolveOfferImage($found['image'] ?? null);
        $this->photo = null;
        $this->modalOpen = true;
    }

    public function saveCard(): void
    {
        $this->validate([
            'badge' => ['nullable', 'string', 'max:60'],
            'titleInput' => ['required', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:120'],
            'buttonText' => ['nullable', 'string', 'max:40'],
            'href' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $image = $this->imageUrl ?: asset('assets/fruits and veggies.png');
        if ($this->photo) {
            $ext = strtolower($this->photo->getClientOriginalExtension() ?: 'jpg');
            $filename = 'offer-'.Str::random(10).'.'.$ext;
            $stored = $this->photo->storeAs('offers', $filename, 'public_uploads');
            $image = 'uploads/'.$stored;
        }

        $cleanButtonText = trim($this->buttonText) !== '' ? trim($this->buttonText) : 'Shop Now';
        $cleanHref = trim($this->href) !== '' ? trim($this->href) : '/products';

        if ($this->editingId) {
            foreach ($this->cards as &$card) {
                if (($card['id'] ?? '') === $this->editingId) {
                    $card['enabled'] = $this->cardEnabled;
                    $card['badge'] = trim($this->badge);
                    $card['title'] = trim($this->titleInput);
                    $card['subtitle'] = trim($this->subtitle);
                    $card['buttonText'] = $cleanButtonText;
                    $card['href'] = $cleanHref;
                    $card['image'] = $image;
                    break;
                }
            }
            unset($card);
        } else {
            $palette = self::paletteForIndex(count($this->cards));
            $this->cards[] = [
                'id' => 'offer-'.Str::random(8),
                'enabled' => $this->cardEnabled,
                'badge' => trim($this->badge),
                'icon' => $palette['icon'],
                'iconColor' => $palette['iconColor'],
                'title' => trim($this->titleInput),
                'subtitle' => trim($this->subtitle),
                'buttonText' => $cleanButtonText,
                'href' => $cleanHref,
                'image' => $image,
                'bg' => $palette['bg'],
            ];
        }

        $this->persist();
        $this->modalOpen = false;
        $this->photo = null;

        Notification::make()
            ->title($this->editingId ? 'Offer card updated!' : 'Offer card added!')
            ->success()
            ->send();
    }

    public function removeCard(string $id): void
    {
        $this->cards = array_values(array_filter(
            $this->cards,
            fn ($card) => ($card['id'] ?? '') !== $id,
        ));
        $this->persist();

        Notification::make()
            ->title('Offer card removed!')
            ->success()
            ->send();
    }

    private function findIndex(string $id): ?int
    {
        foreach ($this->cards as $idx => $card) {
            if (($card['id'] ?? '') === $id) {
                return $idx;
            }
        }

        return null;
    }

    private function persist(): void
    {
        $normalized = [];
        foreach (array_values($this->cards) as $idx => $card) {
            $palette = self::paletteForIndex($idx);
            $normalized[] = [
                'id' => (string) ($card['id'] ?? 'offer-'.($idx + 1)),
                'enabled' => (bool) ($card['enabled'] ?? true),
                'badge' => (string) ($card['badge'] ?? ''),
                'icon' => $palette['icon'],
                'iconColor' => $palette['iconColor'],
                'title' => (string) ($card['title'] ?? ''),
                'subtitle' => (string) ($card['subtitle'] ?? ''),
                'buttonText' => trim((string) ($card['buttonText'] ?? '')) ?: 'Shop Now',
                'href' => trim((string) ($card['href'] ?? '')) ?: '/products',
                'image' => (string) ($card['image'] ?? '/assets/fruits and veggies.png'),
                'bg' => $palette['bg'],
            ];
        }

        $this->cards = $normalized;

        Setting::updateOrCreate(
            ['key' => 'home_offers'],
            [
                'value' => json_encode([
                    'enabled' => $this->sectionEnabled,
                    'cards' => $this->cards,
                ], JSON_UNESCAPED_SLASHES),
                'group' => 'home',
                'type' => 'json',
                'label' => 'Offer & Sale Cards',
                'sort_order' => 2,
            ],
        );
    }

    private static function resolveOfferImage(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return asset('assets/fruits and veggies.png');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, '/storage/')) {
            $rel = substr($path, strlen('/storage/'));

            return is_file(public_path('assets/'.$rel))
                ? asset('assets/'.$rel)
                : asset('uploads/'.$rel);
        }

        $trimmed = ltrim($path, '/');

        if (str_starts_with($trimmed, 'assets/') || str_starts_with($trimmed, 'uploads/')) {
            return asset($trimmed);
        }

        if (is_file(public_path('assets/'.$trimmed))) {
            return asset('assets/'.$trimmed);
        }

        return asset('uploads/'.$trimmed);
    }
}
