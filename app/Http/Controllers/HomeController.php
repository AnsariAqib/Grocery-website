<?php

namespace App\Http\Controllers;

use App\Filament\Pages\HomeOffersPage;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\Product;
use App\Models\Reel;
use App\Models\Testimonial;
use App\Support\Seo;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Home', [
            'meta' => [
                'title' => 'Fresh Groceries & Pure Spices | Home - VIZORA FOODS',
                'description' => Seo::DEFAULT_DESCRIPTION,
            ],
            'heroSlides' => HeroSlide::active()->ordered()->get()->map(fn (HeroSlide $slide) => [
                'image' => $slide->image_url,
                'title' => nl2br(preg_replace('/\*(.*?)\*/', '<span class="hero-title-gradient shiny-text">$1</span>', $slide->title_html)),
                'subtext' => $slide->subtext,
                'btnPrimaryText' => $slide->btn_primary_text,
                'btnPrimaryLink' => $slide->btn_primary_link,
                'btnPrimaryHasArrow' => $slide->btn_primary_has_arrow,
            ])->values(),
            'homeCategories' => HomeCategoryController::all(),
            'homeOffers' => HomeOffersPage::getConfig(),
            'homeProductSections' => $this->homeProductSections(),
            'homeReels' => Reel::active()->ordered()->limit(6)->get()
                ->map(fn (Reel $reel) => $reel->toHomeCardArray())
                ->values(),
            'testimonials' => Testimonial::active()->ordered()->get()
                ->map(fn (Testimonial $testimonial) => $testimonial->toCardArray())->values(),
            'faqs' => Faq::active()->ordered()->get()
                ->map(fn (Faq $faq) => [
                    'id' => $faq->id,
                    'q' => $faq->question,
                    'a' => $faq->answer,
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
}
