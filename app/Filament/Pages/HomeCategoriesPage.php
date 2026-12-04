<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Subcategory;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class HomeCategoriesPage extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';

    protected static string|\UnitEnum|null $navigationGroup = 'Home Page';

    protected static ?string $navigationLabel = 'Home Categories';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Categories';

    protected static ?string $slug = 'home-categories';

    protected string $view = 'filament.pages.home-categories';

    /** @var array<int, array<string, mixed>> */
    public array $items = [];

    public bool $modalOpen = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $newSubcategory = '';
    /** @var array<int, string> */
    public array $subcategoryList = [];
    public bool $isFeatured = true;
    public bool $isActive = true;
    public string $imageUrl = '';
    public $photo = null;

    public function mount(): void
    {
        $this->loadItems();
    }

    public function loadItems(): void
    {
        $this->items = Category::query()
            ->with('subcategories')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'image' => $cat->image_url ?: '/assets/cat-1.jpg',
                'is_featured' => (bool) $cat->is_featured,
                'is_active' => (bool) $cat->is_active,
                'subcategories' => $cat->subcategories->pluck('name')->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Live parent category suggestions while typing in the Add Category modal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategorySuggestionsProperty(): array
    {
        $term = trim($this->name);
        if ($this->editingId !== null || mb_strlen($term) < 2) {
            return [];
        }

        return Category::query()
            ->with('subcategories')
            ->where('name', 'like', '%'.$term.'%')
            ->orderBy('sort_order')
            ->limit(5)
            ->get()
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'image' => $cat->image_url ?: '/assets/cat-1.jpg',
                'subcategories' => $cat->subcategories->pluck('name')->values()->all(),
            ])
            ->all();
    }

    public function selectExistingCategory(int $id): void
    {
        $cat = Category::with('subcategories')->find($id);
        if (! $cat) {
            return;
        }

        $this->editingId = $cat->id;
        $this->name = $cat->name;
        $this->subcategoryList = $cat->subcategories->pluck('name')->values()->all();
        $this->isFeatured = (bool) $cat->is_featured;
        $this->isActive = (bool) $cat->is_active;
        $this->imageUrl = $cat->image_url ?: '/assets/cat-1.jpg';
        $this->photo = null;
    }

    public function addSubcategoryChip(): void
    {
        $parts = collect(explode(',', $this->newSubcategory))
            ->map(fn ($s) => trim($s))
            ->filter();

        foreach ($parts as $part) {
            $exists = collect($this->subcategoryList)
                ->contains(fn ($item) => mb_strtolower($item) === mb_strtolower($part));
            if (! $exists) {
                $this->subcategoryList[] = $part;
            }
        }

        $this->newSubcategory = '';
    }

    public function removeSubcategoryChip(int $index): void
    {
        if (! array_key_exists($index, $this->subcategoryList)) {
            return;
        }

        $subName = $this->subcategoryList[$index];

        if ($this->editingId) {
            $sub = Subcategory::where('category_id', $this->editingId)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($subName)])
                ->withCount('products')
                ->first();

            if ($sub && $sub->products_count > 0) {
                Notification::make()
                    ->title("Cannot remove '{$subName}': {$sub->products_count} products use it.")
                    ->danger()
                    ->send();

                return;
            }
        }

        unset($this->subcategoryList[$index]);
        $this->subcategoryList = array_values($this->subcategoryList);
    }

    public function moveUp(int $id): void
    {
        $ordered = Category::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $idx = $ordered->search(fn (Category $c) => $c->id === $id);
        if ($idx === false || $idx <= 0) {
            return;
        }

        $this->resequence($ordered, $idx, $idx - 1);
        $this->loadItems();
    }

    public function moveDown(int $id): void
    {
        $ordered = Category::query()->orderBy('sort_order')->orderBy('id')->get()->values();
        $idx = $ordered->search(fn (Category $c) => $c->id === $id);
        if ($idx === false || $idx >= $ordered->count() - 1) {
            return;
        }

        $this->resequence($ordered, $idx, $idx + 1);
        $this->loadItems();
    }

    public function toggleFeatured(int $id): void
    {
        $cat = Category::find($id);
        if (! $cat) {
            return;
        }
        $cat->update(['is_featured' => ! $cat->is_featured]);
        $this->loadItems();

        Notification::make()
            ->title($cat->is_featured ? 'Shown on Home Page!' : 'Hidden from Home Page!')
            ->success()
            ->send();
    }

    public function toggleActive(int $id): void
    {
        $cat = Category::find($id);
        if (! $cat) {
            return;
        }
        $cat->update(['is_active' => ! $cat->is_active]);
        $this->loadItems();

        Notification::make()
            ->title($cat->is_active ? 'Category enabled!' : 'Category disabled!')
            ->success()
            ->send();
    }

    public function openAdd(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->newSubcategory = '';
        $this->subcategoryList = [];
        $this->isFeatured = true;
        $this->isActive = true;
        $this->imageUrl = '/assets/cat-1.jpg';
        $this->photo = null;
        $this->modalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $cat = Category::with('subcategories')->find($id);
        if (! $cat) {
            return;
        }

        $this->editingId = $cat->id;
        $this->name = $cat->name;
        $this->newSubcategory = '';
        $this->subcategoryList = $cat->subcategories->pluck('name')->values()->all();
        $this->isFeatured = (bool) $cat->is_featured;
        $this->isActive = (bool) $cat->is_active;
        $this->imageUrl = $cat->image_url ?: '/assets/cat-1.jpg';
        $this->photo = null;
        $this->modalOpen = true;
    }

    public function saveItem(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        // Capture any un-added text sitting in the subcategory input box.
        if (trim($this->newSubcategory) !== '') {
            $this->addSubcategoryChip();
        }

        $imagePath = null;
        if ($this->photo) {
            $dir = public_path('assets/categories');
            File::ensureDirectoryExists($dir);
            $ext = strtolower($this->photo->getClientOriginalExtension() ?: 'jpg');
            $filename = 'home-cat-'.Str::random(10).'.'.$ext;
            $stored = $this->photo->storeAs('categories', $filename, 'public');
            $src = storage_path('app/public/'.$stored);
            if (is_file($src)) {
                File::copy($src, $dir.'/'.$filename);
            }
            $imagePath = '/assets/categories/'.$filename;
        }

        $cleanName = trim($this->name);
        $wasMerged = false;

        // Auto-match existing category by name (case-insensitive) when adding,
        // so adding a new subcategory under an existing category name merges cleanly.
        if (! $this->editingId) {
            $existingCat = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanName)])->first();
            if ($existingCat) {
                $this->editingId = $existingCat->id;
                $wasMerged = true;
            }
        }

        if ($this->editingId) {
            $category = Category::find($this->editingId);
            if (! $category) {
                return;
            }
            $updates = [
                'name' => $cleanName,
                'is_featured' => $this->isFeatured,
                'is_active' => $this->isActive,
            ];
            if ($imagePath !== null) {
                $updates['image'] = $imagePath;
            }
            $category->update($updates);
            $this->syncSubcategories($category, $this->subcategoryList, mergeOnly: $wasMerged);
        } else {
            $slug = $this->uniqueSlug($cleanName);
            $maxOrder = (int) Category::max('sort_order');
            $category = Category::create([
                'name' => $cleanName,
                'slug' => $slug,
                'type' => Category::TYPE_STORE,
                'icon' => 'fa-basket-shopping',
                'icon_color' => '#3F9C1E',
                'home_label' => $cleanName,
                'image' => $imagePath ?: '/assets/cat-1.jpg',
                'sort_order' => $maxOrder + 1,
                'is_active' => $this->isActive,
                'is_featured' => $this->isFeatured,
            ]);
            $this->syncSubcategories($category, $this->subcategoryList, mergeOnly: false);
        }

        $this->loadItems();
        $this->modalOpen = false;
        $this->photo = null;

        Notification::make()
            ->title($wasMerged
                ? "Added subcategories to existing '{$cleanName}'!"
                : ($this->editingId ? 'Category updated!' : 'Category added!'))
            ->success()
            ->send();
    }

    public function removeItem(int $id): void
    {
        $cat = Category::withCount('products')->find($id);
        if (! $cat) {
            return;
        }

        if ($cat->products_count > 0) {
            Notification::make()
                ->title("Cannot remove {$cat->name}: {$cat->products_count} products are still linked to it.")
                ->danger()
                ->send();

            return;
        }

        $cat->subcategories()->delete();
        $cat->delete();
        $this->loadItems();

        Notification::make()
            ->title('Category removed!')
            ->success()
            ->send();
    }

    /**
     * @param  array<int, string>  $namesList
     */
    private function syncSubcategories(Category $category, array $namesList, bool $mergeOnly): void
    {
        $names = collect($namesList)
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique(fn ($s) => mb_strtolower($s))
            ->values();

        if ($names->isEmpty() && $category->subcategories()->count() === 0) {
            $names = collect([$category->name]);
        }

        $existing = $category->subcategories()->get()->keyBy(fn (Subcategory $s) => mb_strtolower($s->name));

        // When editing explicitly, remove chips the user deleted (unless they have products).
        if (! $mergeOnly && $names->isNotEmpty()) {
            $keepKeys = $names->map(fn ($n) => mb_strtolower($n))->all();
            foreach ($existing as $key => $sub) {
                if (! in_array($key, $keepKeys, true) && $sub->products()->count() === 0) {
                    $sub->delete();
                }
            }
        }

        $startOrder = (int) $category->subcategories()->max('sort_order') + 1;
        foreach ($names as $idx => $subName) {
            $key = mb_strtolower($subName);
            if ($existing->has($key)) {
                $existing->get($key)->update(['is_active' => true]);
                continue;
            }

            $baseSlug = Str::slug($category->slug.'-'.$subName) ?: 'sub-'.Str::random(6);
            $slug = $baseSlug;
            $n = 1;
            while (Subcategory::where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$n++;
            }

            Subcategory::create([
                'category_id' => $category->id,
                'name' => $subName,
                'slug' => $slug,
                'sort_order' => $mergeOnly ? ($startOrder + $idx) : $idx,
                'is_active' => true,
            ]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function resequence($ordered, int $from, int $to): void
    {
        $arr = $ordered->all();
        [$arr[$from], $arr[$to]] = [$arr[$to], $arr[$from]];
        foreach ($arr as $index => $cat) {
            $cat->update(['sort_order' => $index]);
        }
    }
}
