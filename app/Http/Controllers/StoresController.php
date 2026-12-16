<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class StoresController extends Controller
{
    /**
     * Display the Our Stores & Other Ventures Page.
     */
    public function index(): Response|RedirectResponse
    {
        // With no store live there is nothing to show, and an empty "Our
        // Stores" page is worse than none: send visitors to Contact instead.
        if (! Store::active()->exists()) {
            return redirect()->route('contact');
        }

        return Inertia::render('Stores', [
            'meta' => [
                'title' => 'Stores & Outlets | Our Stores - VIZORA FOODS',
                'description' => 'Find VIZORA FOODS stores and outlets near you. Get addresses, directions, timings and phone numbers for every location.',
            ],
            'stores' => Store::active()->ordered()->get()->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'type' => $store->type,
                'image' => $store->image_url,
                'gallery' => $store->gallery_urls,
                'address' => $store->address,
                'phone' => $store->phone,
                'phoneLinks' => $store->phone_links ?? [],
                'email' => $store->email,
                'gstNumber' => $store->gst_number,
                // Built in the model so the pin, the pasted Maps link and the
                // address-search fallback all resolve in one place.
                'mapUrl' => $store->map_link,
                'directionsUrl' => $store->directions_link,
                'mapEmbedUrl' => $store->map_embed_link,
            ])->values(),
        ]);
    }
}
