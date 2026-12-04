<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'question' => 'How does VIZORA work?',
                'answer' => 'VIZORA FOODS connects you directly with local farmers. You can browse fresh fruits, vegetables and daily essentials, place an order and get it delivered to your doorstep.',
            ],
            [
                'question' => 'Do you deliver in my area?',
                'answer' => 'Yes, we deliver across major residential areas and townships daily between 7:00 AM and 10:00 PM. Select your location in the header to check available delivery slots.',
            ],
            [
                'question' => 'How can I place an order?',
                'answer' => 'Simply browse our categories or search for your daily essentials, add items to your cart, and complete checkout in a few clicks.',
            ],
            [
                'question' => 'What payment methods are available?',
                'answer' => 'We accept Cash on Delivery (COD), UPI (Google Pay, PhonePe, Paytm), and all major Credit and Debit cards.',
            ],
            [
                'question' => 'Can I change or cancel my order?',
                'answer' => 'Yes, you can modify or cancel your order anytime before it is dispatched by reaching out to our customer support team.',
            ],
            [
                'question' => 'Are the products really fresh and farm-sourced?',
                'answer' => 'Absolutely! Every fruit, vegetable, and pantry staple is sourced directly from trusted local farmers and quality-checked before packing.',
            ],
        ];

        foreach ($items as $idx => $item) {
            Faq::firstOrCreate(
                ['question' => $item['question']],
                [
                    'answer' => $item['answer'],
                    'sort_order' => $idx,
                    'is_active' => true,
                ],
            );
        }
    }
}

