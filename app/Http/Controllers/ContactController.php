<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Store;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    /**
     * Contact Us: enquiry form, contact details, every outlet and the
     * business information block.
     */
    public function index(): Response
    {
        $settings = Setting::map();

        return Inertia::render('Contact', [
            'meta' => [
                'title' => 'Contact VIZORA FOODS | Orders, Bulk & Dealership Enquiries',
                'description' => 'Contact VIZORA FOODS for order help, bulk masala supply quotes and distributor or dealership enquiries. Call, email or WhatsApp our team today.',
            ],
            'stores' => Store::active()->ordered()->get()->map(fn (Store $store) => [
                'id' => $store->id,
                'name' => $store->name,
                'type' => $store->type,
                'address' => $store->address,
                'phone' => $store->phone,
                'phoneLinks' => $store->phone_links ?? [],
                'email' => $store->email,
                'gstNumber' => $store->gst_number,
                'mapUrl' => $store->map_link,
                'directionsUrl' => $store->directions_link,
            ])->values(),
            // Facts that belong on a contact page but are not part of the
            // shared `site` prop.
            'business' => [
                'legalName' => $settings['business_legal_name'] ?? ($settings['brand_name'] ?? ''),
                'gstNumber' => $settings['business_gst'] ?? null,
                'established' => $settings['business_established'] ?? '',
                'serviceArea' => $settings['business_service_area'] ?? '',
                'workingDays' => $settings['business_working_days'] ?? '',
            ],
        ]);
    }
}
