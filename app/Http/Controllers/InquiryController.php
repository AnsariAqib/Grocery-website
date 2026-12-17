<?php

namespace App\Http\Controllers;

use App\Http\Requests\InquiryRequest;
use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class InquiryController extends Controller
{
    /**
     * Store a new quick contact or bulk inquiry submission.
     */
    public function store(InquiryRequest $request): JsonResponse|RedirectResponse
    {
        // Honeypot: silently drop automated bot submissions that fill the hidden field.
        if (filled($request->input('website_url_hp'))) {
            return $request->wantsJson()
                ? response()->json(['success' => true, 'message' => 'Thank you! Your inquiry has been received.'])
                : back();
        }

        // Time-delta guard: reject submissions fired within 3 seconds of page render.
        $renderedAt = $request->input('form_rendered_at');
        if (is_numeric($renderedAt) && ((int) round(microtime(true) * 1000) - (int) $renderedAt) < 3000) {
            return response()->json([
                'success' => false,
                'message' => 'Please take a moment to review your inquiry before submitting.',
            ], 422);
        }

        $validated = $request->validated();

        // If product_name is empty, attempt to extract it from the message if formatted as "Product: ..."
        if (empty($validated['product_name']) && ! empty($validated['message'])) {
            if (preg_match('/^Product:\s*(.+)$/m', $validated['message'], $matches)) {
                $validated['product_name'] = trim($matches[1]);
            }
        }

        // Save the inquiry to the database
        Inquiry::create($validated + [
            'status' => Inquiry::STATUS_NEW,
        ]);

        // Fetch WhatsApp settings
        // The admin's WhatsApp number, else the primary phone. (The old
        // hardcoded fallback was another business's number.)
        $whatsappNumber = (string) (Setting::val('whatsapp_number') ?: Setting::val('phone_primary', ''));

        // Build custom WhatsApp pre-filled text
        $text = "Hello VIZORA FOODS,\n\n"
              ."I have submitted an inquiry on your website:\n\n"
              .'*Name:* '.$validated['name']."\n"
              .'*Phone:* '.$validated['phone']."\n";

        if (! empty($validated['email'])) {
            $text .= '*Email:* '.$validated['email']."\n";
        }
        if (! empty($validated['company'])) {
            $text .= '*Company:* '.$validated['company']."\n";
        }
        if (! empty($validated['industry'])) {
            $text .= '*Industry:* '.$validated['industry']."\n";
        }
        if (! empty($validated['inquiry_type'])) {
            $text .= '*Inquiry Type:* '.ucfirst($validated['inquiry_type'])."\n";
        }
        if (! empty($validated['product_name'])) {
            $text .= '*Product Inquired:* '.$validated['product_name']."\n";
        }
        if (! empty($validated['category'])) {
            $text .= '*Category:* '.ucfirst(str_replace('-', ' ', $validated['category']))."\n";
        }
        if (! empty($validated['message'])) {
            $text .= '*Message:* '.$validated['message']."\n";
        }

        // Clean WhatsApp number
        $cleanNumber = preg_replace('/\D/', '', $whatsappNumber);
        if (strlen($cleanNumber) === 10) {
            $cleanNumber = '91'.$cleanNumber;
        }
        // With no number set there is nowhere to send the visitor. The inquiry
        // is already saved; the form then just shows its thank-you message.
        $whatsappUrl = strlen($cleanNumber) >= 11
            ? 'https://api.whatsapp.com/send?phone='.$cleanNumber.'&text='.urlencode($text)
            : null;

        $companyText = ! empty($validated['company']) ? " ({$validated['company']})" : '';
        $message = "Thank you, {$validated['name']}{$companyText}! Your inquiry has been received. Our team will contact you shortly.";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'whatsapp_url' => $whatsappUrl,
            ]);
        }

        return $whatsappUrl
            ? redirect()->away($whatsappUrl)
            : back()->with('success', $message);
    }
}
