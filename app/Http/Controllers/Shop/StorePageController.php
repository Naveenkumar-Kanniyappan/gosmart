<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Setting;

class StorePageController extends Controller
{
    public function show(string $page)
    {
        if ($page === 'about') {
            return view('pages.about');
        }

        if ($page === 'contact') {
            $phone = config('shop.support_phone', '+65 88212377');
            $whatsappNumber = preg_replace('/\D+/', '', config('shop.whatsapp_number', ''))
                ?: preg_replace('/\D+/', '', $phone);
            $settingsEmail = Setting::query()->value('contact_email');

            return view('pages.contact', [
                'phone' => $phone,
                'whatsappNumber' => $whatsappNumber,
                'email' => $settingsEmail ?: (config('shop.support_email') ?: 'amrealestatein@gmail.com'),
                'address' => config('shop.address', '3007 UBI RD 1, #06-428, S408701'),
            ]);
        }

        $pages = [
            'about' => [
                'title' => 'About Us',
                'intro' => 'Quality products, transparent pricing, and dependable delivery for everyday shopping.',
                'sections' => [
                    ['title' => 'Our promise', 'body' => 'We make it simple to find everyday products and shop with confidence.'],
                    ['title' => 'Shopping with us', 'body' => 'Browse the store, add products to your cart, and choose an available delivery slot at checkout.'],
                ],
            ],
            'contact' => [
                'title' => 'Contact Us',
                'intro' => 'Our team is here to help with shopping, delivery, and order questions.',
                'contact' => true,
            ],
            'faq' => [
                'title' => 'Frequently Asked Questions',
                'intro' => 'Find quick answers about shopping and delivery.',
                'faqs' => [
                    ['question' => 'How do I place an order?', 'answer' => 'Browse products, add your selections to the cart, and continue to checkout to choose a delivery slot and payment method.'],
                    ['question' => 'How can I check my order status?', 'answer' => 'Sign in and open Track Order to see your recent orders and their current status.'],
                    ['question' => 'Where can I see delivery options?', 'answer' => 'Available delivery slots and charges are shown during checkout for your saved delivery address.'],
                    ['question' => 'What if an item is damaged or incorrect?', 'answer' => 'Contact us with your order number and details so we can review the issue.'],
                ],
            ],
            'shipping' => [
                'title' => 'Shipping Policy',
                'intro' => 'Delivery availability, charges, and time slots depend on the delivery address.',
                'sections' => [
                    ['title' => 'Delivery timing', 'body' => 'The store advertises next-day delivery from 10:00 AM to 08:00 PM. Available delivery slots are confirmed at checkout.'],
                    ['title' => 'Tracking', 'body' => 'Sign in and open Track Order to view the latest order status. Contact us if you need help with a delivery.'],
                ],
            ],
            'returns' => [
                'title' => 'Returns & Refunds',
                'intro' => 'If an item is damaged, defective, or incorrect, please contact us with your order number and a description of the issue.',
                'sections' => [
                    ['title' => 'How to request help', 'body' => 'Email or call the store so the team can review your order and advise you on the next steps.'],
                ],
            ],
            'privacy' => [
                'title' => 'Privacy Policy',
                'intro' => 'We use account and delivery information to provide shopping, payment, and order services.',
                'sections' => [
                    ['title' => 'Information used', 'body' => 'Account, contact, delivery, and order details are used to operate the store and support your purchases.'],
                    ['title' => 'Questions', 'body' => 'Contact the store if you have a question about information associated with your account.'],
                ],
            ],
            'terms' => [
                'title' => 'Terms & Conditions',
                'intro' => 'By using the store, you agree to provide accurate account and delivery details and to review your order before payment.',
                'sections' => [
                    ['title' => 'Products and availability', 'body' => 'Products, prices, stock, delivery charges, and available time slots may change. The checkout summary shows the current order total before payment.'],
                    ['title' => 'Orders and support', 'body' => 'Contact the store with your order number if you need help with a purchase.'],
                ],
            ],
        ];

        abort_unless(isset($pages[$page]), 404);

        return view('pages.info', ['page' => $pages[$page]]);
    }
}
