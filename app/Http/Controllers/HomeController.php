<?php

namespace App\Http\Controllers;

use App\Filament\Pages\HomeOffersPage;
use App\Models\Category;
use App\Models\CategoryPanel;
use App\Models\Certificate;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\HeroSlide;
use App\Models\Logo;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Reel;
use App\Models\Stat;
use App\Models\Testimonial;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The home page shows a fixed 10 tiles per category panel regardless of how
     * many categories exist, so the section keeps its shape as the catalogue grows.
     */
    private const TILES_PER_PANEL = 10;

    public function index(): Response
    {
        return Inertia::render('Home', [
            'meta' => [
                'title' => 'Fresh Groceries & Pure Spices | Home - VIZORA FOODS',
                'description' => 'Shop fresh groceries, pure spices, dairy, and bulk B2B supplies in Surat from VIZORA FOODS. Trusted quality since 1984 with fast doorstep delivery. Order now!',
            ],
            'heroSlides' => HeroSlide::active()->ordered()->get()->map(fn (HeroSlide $slide) => [
                'image' => $slide->image_url,
                'title' => nl2br(preg_replace('/\*(.*?)\*/', '<span class="hero-title-gradient shiny-text">$1</span>', $slide->title_html)),
                'subtext' => $slide->subtext,
                'btnPrimaryText' => $slide->btn_primary_text,
                'btnPrimaryLink' => $slide->btn_primary_link,
                'btnPrimaryHasArrow' => $slide->btn_primary_has_arrow,
                'btnNavyText' => $slide->btn_navy_text,
                'btnNavyLink' => $slide->btn_navy_link,
                'btnNavyHasArrow' => $slide->btn_navy_has_arrow,
            ])->values(),
            'stats' => Stat::active()->ordered()->get()->map(fn (Stat $stat) => [
                'label' => $stat->label,
                'target' => $stat->target,
                'suffix' => $stat->suffix,
                'icon' => $stat->icon,
            ])->values(),
            'homeCategories' => HomeCategoryController::all(),
            'homeOffers' => HomeOffersPage::getConfig(),
            'homeProductSections' => $this->homeProductSections(),
            'homeReels' => Reel::active()->ordered()->limit(6)->get()
                ->map(fn (Reel $reel) => $reel->toHomeCardArray())
                ->values(),
            'panels' => [
                'store' => $this->panel(Category::TYPE_STORE),
                'b2b' => $this->panel(Category::TYPE_B2B),
            ],
            'homePromotions' => Promotion::active()->onHome()->ordered()->get()
                ->map(fn (Promotion $promotion) => PromotionsController::schedule($promotion) + [
                    'id' => $promotion->id,
                    'badge' => $promotion->badge,
                    'badgeColor' => $promotion->badge_bg,
                    'title' => $promotion->title,
                    'description' => $promotion->description,
                    'ctaText' => $promotion->cta_text,
                    'ctaUrl' => $promotion->cta_url,
                    'image' => $promotion->image_url,
                    'validity' => $promotion->validity,
                ])->values(),
            // Showcases below the promotions strip. All three are admin-driven:
            // the two "Featured" toggles and the Gallery resource.
            'featuredCategories' => Category::active()->featured()->ordered()->get()
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'type' => $category->type,
                    'icon' => $category->icon,
                    'iconColor' => $category->icon_color,
                    'image' => $category->image_url,
                    'href' => '/products?category='.rawurlencode($category->name),
                ])->values(),
            'featuredProducts' => Product::active()->featured()
                ->with('subcategory.category')
                ->ordered()
                ->limit(8)
                ->get()
                ->filter(fn (Product $product) => $product->subcategory?->is_active
                    && $product->subcategory->category?->is_active)
                ->map(fn (Product $product) => $product->toCardArray())
                ->values(),
            // Photos and videos are handed over separately: the rail beside the
            // Featured sections is a photo rail, and the gallery below prints
            // them under their own headings.
            'galleryImages' => GalleryImage::active()->photos()->ordered()->get()
                ->map(fn (GalleryImage $image) => $image->toCardArray())->values(),
            'galleryVideos' => GalleryImage::active()->videos()->ordered()->get()
                ->map(fn (GalleryImage $video) => $video->toCardArray())
                // A link that YouTube cannot resolve would render a blank frame.
                ->filter(fn (array $video) => filled($video['embedUrl']))
                ->values(),
            'testimonials' => Testimonial::active()->ordered()->get()
                ->map(fn (Testimonial $testimonial) => $testimonial->toCardArray())->values(),
            'faqs' => Faq::active()->ordered()->get()
                ->map(fn (Faq $faq) => [
                    'id' => $faq->id,
                    'q' => $faq->question,
                    'a' => $faq->answer,
                ])->values(),
            'clientLogos' => $this->logos(Logo::TYPE_CLIENT),
            'brandLogos' => $this->logos(Logo::TYPE_BRAND),
            'certificates' => Certificate::active()->ordered()->get()
                ->map(fn (Certificate $certificate) => [
                    'id' => $certificate->id,
                    'type' => $certificate->type,
                    'brand' => $certificate->brand_name,
                    'title' => $certificate->title,
                    'description' => $certificate->description,
                    'signatory' => $certificate->signatory,
                    'logo' => $certificate->logo_image_url,
                    'fullImage' => $certificate->certificate_image_url,
                    'pdf' => $certificate->pdf_url,
                ])->values(),
        ]);
    }

    private function homeProductSections(): array
    {
        $grouped = [];
        foreach (array_keys(Product::HOME_SECTIONS) as $key) {
            $grouped[$key] = [];
        }

        $products = Product::active()
            ->ordered()
            ->with('subcategory.category')
            ->whereNotNull('home_sections')
            ->get();

        foreach ($products as $product) {
            $sections = is_array($product->home_sections) ? $product->home_sections : [];
            if ($sections === []) {
                continue;
            }

            $priceNum = Product::parseNumericPrice($product->price);
            $oldPriceNum = Product::parseNumericPrice($product->old_price);
            $variants = is_array($product->variants) ? $product->variants : [];
            $firstActiveVariant = collect($variants)->first(fn ($v) => is_array($v) && ($v['is_active'] ?? true));
            if ($priceNum <= 0 && is_array($firstActiveVariant)) {
                $priceNum = Product::parseNumericPrice($firstActiveVariant['price'] ?? null);
                $oldPriceNum = Product::parseNumericPrice($firstActiveVariant['old_price'] ?? $product->old_price);
            }

            $offLabel = '';
            if ($priceNum > 0 && $oldPriceNum > $priceNum) {
                $pct = (int) round((($oldPriceNum - $priceNum) / $oldPriceNum) * 100);
                if ($pct > 0) {
                    $offLabel = $pct.'% OFF';
                }
            } elseif (filled($product->badge)) {
                $offLabel = (string) $product->badge;
            }

            $firstVariantSize = is_array($firstActiveVariant) && isset($firstActiveVariant['size'])
                ? (string) $firstActiveVariant['size']
                : '';
            $unit = $product->pack_size ?: ($firstVariantSize ?: 'Standard');

            $card = [
                'id' => $product->id,
                'slug' => $product->slug,
                'href' => '/products/'.$product->slug,
                'name' => $product->name,
                'unit' => $unit,
                'price' => $product->price_on_request ? 0 : $priceNum,
                'oldPrice' => ($oldPriceNum > $priceNum) ? $oldPriceNum : null,
                'mrp' => ($oldPriceNum > $priceNum) ? $oldPriceNum : $priceNum,
                'priceOnRequest' => (bool) $product->price_on_request,
                'off' => $offLabel,
                'image' => $product->image_url,
                'contain' => true,
                'category' => $product->subcategory?->category?->name,
                'description' => $product->description,
            ];

            foreach ($sections as $sectionKey) {
                if (array_key_exists($sectionKey, $grouped)) {
                    $grouped[$sectionKey][] = $card;
                }
            }
        }

        return $grouped;
    }

    private function logos(string $type): Collection
    {
        return Logo::active()->ofType($type)->ordered()->get()
            ->map(fn (Logo $logo) => [
                'id' => $logo->id,
                'name' => $logo->name,
                'image' => $logo->image_url,
            ])->values();
    }

    private function panel(string $type): ?array
    {
        $panel = CategoryPanel::where('type', $type)->where('is_active', true)->first();

        if (! $panel) {
            return null;
        }

        return [
            'badgeText' => $panel->badge_text,
            'heading' => $panel->heading,
            'subheading' => $panel->subheading,
            'artImage' => $panel->art_image_url,
            'ctaText' => $panel->cta_text,
            // Blank means the button opens the enquiry form, which is what it
            // did before there was anywhere to put a link.
            'ctaUrl' => $panel->cta_url,
            'tiles' => Category::active()->ofType($type)->ordered()
                ->limit(self::TILES_PER_PANEL)
                ->get()
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    // May contain a <br> so the tile keeps its two-line height.
                    'label' => $category->home_label ?: $category->name,
                    'icon' => $category->icon,
                    'iconColor' => $category->icon_color,
                ])->values(),
        ];
    }
}
