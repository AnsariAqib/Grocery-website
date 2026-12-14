@php
    $livewire ??= null;
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        html, body {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #1A0E07;
        }

        .vz-auth-page {
            position: relative;
            min-height: 100vh;
            width: 100%;
            display: flex;
            align-items: stretch;
            justify-content: space-between;
            padding: 2.5rem 4.5rem;
            box-sizing: border-box;
            background-image: url('{{ asset("assets/admin-login-bg.webp") }}');
            background-size: cover;
            background-position: center;
            overflow-x: hidden;
        }

        .vz-auth-page::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(
                95deg,
                rgba(20, 10, 5, 0.88) 0%,
                rgba(24, 12, 6, 0.62) 45%,
                rgba(20, 10, 5, 0.28) 100%
            );
            z-index: 1;
        }

        .vz-auth-left {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding-right: 3rem;
            color: #FFFFFF;
            max-width: 600px;
        }

        .vz-brand-lockup {
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            width: fit-content;
            text-decoration: none;
        }

        .vz-brand-leaf {
            width: 46px;
            height: 36px;
            color: #FFFFFF;
            margin-bottom: 4px;
        }

        .vz-brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            color: #FFFFFF;
            line-height: 1;
        }

        .vz-brand-sub {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.34em;
            color: rgba(255, 255, 255, 0.86);
            text-transform: uppercase;
        }

        .vz-brand-sub::before,
        .vz-brand-sub::after {
            content: '';
            width: 24px;
            height: 1px;
            background: rgba(232, 130, 42, 0.75);
        }

        .vz-hero-copy {
            margin: auto 0;
            padding: 2rem 0;
        }

        .vz-hero-heading {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(2.4rem, 4.2vw, 3.6rem);
            font-weight: 700;
            line-height: 1.12;
            color: #FFFFFF;
            margin: 0 0 1.25rem;
            letter-spacing: -0.01em;
        }

        .vz-hero-heading span {
            color: #E8822A;
        }

        .vz-hero-desc {
            font-size: 1rem;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.84);
            max-width: 440px;
            margin: 0;
        }

        .vz-copyright {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.72);
            letter-spacing: 0.01em;
        }

        .vz-auth-right {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 470px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .vz-card {
            position: relative;
            width: 100%;
            background: #FBF6EE;
            border-radius: 26px;
            padding: 2.75rem 2.5rem 2.25rem;
            box-shadow: 0 28px 70px rgba(10, 5, 2, 0.45), 0 0 0 1px rgba(255, 255, 255, 0.4) inset;
            overflow: hidden;
            box-sizing: border-box;
        }

        .vz-card-watermark {
            position: absolute;
            top: -12px;
            right: -12px;
            width: 130px;
            height: 130px;
            color: #E8DCCB;
            opacity: 0.55;
            pointer-events: none;
        }

        .vz-card-head {
            position: relative;
            text-align: center;
            margin-bottom: 1.85rem;
        }

        .vz-card-emblem {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 0.65rem;
        }

        .vz-card-emblem::before,
        .vz-card-emblem::after {
            content: '';
            width: 28px;
            height: 1.5px;
            background: #D9A76A;
        }

        .vz-card-emblem svg {
            width: 30px;
            height: 24px;
            color: #7D3314;
        }

        .vz-card-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.25rem;
            font-weight: 700;
            color: #2A160C;
            margin: 0 0 0.5rem;
            line-height: 1.15;
        }

        .vz-card-sub {
            font-size: 0.875rem;
            line-height: 1.5;
            color: #6B5748;
            margin: 0 auto;
            max-width: 310px;
        }

        /* Filament Form Overrides inside .vz-card */
        .vz-card .fi-simple-main,
        .vz-card .fi-simple-page,
        .vz-card .fi-auth-card {
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
            padding: 0 !important;
            margin: 0 !important;
            max-width: 100% !important;
        }

        .vz-card .fi-simple-header {
            display: none !important;
        }

        .vz-card .fi-fo-field-wrp-label label {
            font-size: 0.84rem !important;
            font-weight: 700 !important;
            color: #2A160C !important;
        }

        .vz-card .fi-input-wrp {
            background-color: #FFFFFF !important;
            border: 1.5px solid #E5D9C8 !important;
            border-radius: 999px !important;
            padding: 0.2rem 0.65rem !important;
            box-shadow: 0 2px 6px rgba(42, 22, 12, 0.03) !important;
            transition: border-color 0.18s ease, box-shadow 0.18s ease !important;
        }

        .vz-card .fi-input-wrp:focus-within {
            border-color: #C97A2B !important;
            box-shadow: 0 0 0 3px rgba(232, 130, 42, 0.16) !important;
        }

        .vz-card .fi-input-wrp input {
            font-size: 0.9rem !important;
            color: #2A160C !important;
            background: transparent !important;
        }

        .vz-card .fi-input-wrp input::placeholder {
            color: #9C8A7A !important;
        }

        .vz-card input[type="checkbox"] {
            border-radius: 5px !important;
            border-color: #CFC0AD !important;
            color: #2A160C !important;
        }

        .vz-card .fi-checkbox-input:checked {
            background-color: #2A160C !important;
            border-color: #2A160C !important;
        }

        .vz-card .fi-form-actions {
            margin-top: 1.4rem !important;
        }

        .vz-card button[type="submit"],
        .vz-card .fi-btn-primary {
            width: 100% !important;
            justify-content: center !important;
            background: #2A160C !important;
            color: #FFFFFF !important;
            border: none !important;
            border-radius: 999px !important;
            padding: 0.85rem 1.5rem !important;
            font-size: 0.95rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.01em !important;
            box-shadow: 0 10px 24px rgba(42, 22, 12, 0.25) !important;
            transition: background 0.18s ease, transform 0.15s ease !important;
            cursor: pointer !important;
        }

        .vz-card button[type="submit"]:hover,
        .vz-card .fi-btn-primary:hover {
            background: #422415 !important;
            transform: translateY(-1px);
        }

        .vz-card-footer {
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid #EAE0D2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #7C6A5B;
        }

        .vz-card-footer a {
            color: #B45309;
            font-weight: 700;
            text-decoration: none;
        }

        .vz-card-footer a:hover {
            text-decoration: underline;
        }

        .vz-card button[type="submit"] .jt-login-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #FFFFFF;
            border-radius: 50%;
            animation: jt-spin 0.6s linear infinite;
            margin-right: 8px;
            flex-shrink: 0;
        }

        .vz-card button[type="submit"].is-loading {
            pointer-events: none;
            opacity: 0.88;
        }

        .vz-card button[type="submit"].is-loading .jt-login-spinner {
            display: inline-block;
        }

        .vz-card button[type="submit"].is-loading .jt-btn-label {
            display: none;
        }

        .vz-card button[type="submit"] .jt-btn-loading-label {
            display: none;
        }

        .vz-card button[type="submit"].is-loading .jt-btn-loading-label {
            display: inline;
        }

        @keyframes jt-spin {
            to { transform: rotate(360deg); }
        }

        @media (max-width: 960px) {
            .vz-auth-page {
                flex-direction: column;
                padding: 2rem 1.5rem;
                gap: 2rem;
                align-items: center;
            }
            .vz-auth-left {
                padding-right: 0;
                max-width: 470px;
                width: 100%;
                gap: 1.5rem;
            }
            .vz-hero-copy {
                padding: 0;
            }
            .vz-copyright {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .vz-card {
                padding: 2rem 1.4rem 1.75rem;
                border-radius: 22px;
            }
        }
    </style>

    @php
        $adminBrand = \App\Models\Setting::val('brand_name') ?: \App\Models\Setting::val('business_legal_name') ?: 'Store Admin';
        $adminTagline = \App\Models\Setting::val('brand_tagline') ?: 'Admin';
    @endphp
    <div class="vz-auth-page">
        <div class="vz-auth-left">
            <a href="{{ url('/') }}" class="vz-brand-lockup">
                <svg class="vz-brand-leaf" viewBox="0 0 64 48" fill="currentColor" aria-hidden="true">
                    <path d="M31.5 42C24 42 15 36 10 24c8 1 16 6 20 14C26 26 24 14 32 4c8 10 6 22 2 34 4-8 12-13 20-14-5 12-14 18-21.5 18h-1z"/>
                </svg>
                <span class="vz-brand-title">{{ $adminBrand }}</span>
                <span class="vz-brand-sub">{{ $adminTagline }}</span>
            </a>

            <div class="vz-hero-copy">
                <h1 class="vz-hero-heading">
                    Manage Your<br>
                    {{ $adminBrand }} <span>Store</span>
                </h1>
                <p class="vz-hero-desc">
                    Securely manage products, categories, orders, customers, and everything about your store in one place.
                </p>
            </div>

            <div class="vz-copyright">
                &copy; {{ date('Y') }} {{ $adminBrand }}. All rights reserved.
            </div>
        </div>

        <div class="vz-auth-right">
            <div class="vz-card">
                <svg class="vz-card-watermark" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M98 18C62 22 36 48 32 84c36-4 62-30 66-66z"/>
                    <path d="M98 18L32 84M62 54l18-4M50 66l18-4M74 42l4-18"/>
                </svg>

                <div class="vz-card-head">
                    <div class="vz-card-emblem">
                        <svg viewBox="0 0 64 48" fill="currentColor" aria-hidden="true">
                            <path d="M31.5 42C24 42 15 36 10 24c8 1 16 6 20 14C26 26 24 14 32 4c8 10 6 22 2 34 4-8 12-13 20-14-5 12-14 18-21.5 18h-1z"/>
                        </svg>
                    </div>
                    <h2 class="vz-card-title">Sign In</h2>
                    <p class="vz-card-sub">Welcome back! Please enter your admin account credentials.</p>
                </div>

                {{ $slot }}

                <div class="vz-card-footer">
                    <span>Admin Portal</span>
                    <a href="{{ url('/') }}">&larr; Back to Storefront</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('.vz-card form');
            if (!form) return;

            const btn = form.querySelector('button[type="submit"]');
            if (!btn) return;

            const originalContent = btn.innerHTML;
            btn.innerHTML = `
                <span class="jt-login-spinner"></span>
                <span class="jt-btn-label">${originalContent}</span>
                <span class="jt-btn-loading-label">Signing in…</span>
            `;

            form.addEventListener('submit', function () {
                btn.classList.add('is-loading');
            });

            document.addEventListener('livewire:init', function () {
                Livewire.hook('request', ({ fail }) => {
                    fail(() => {
                        btn.classList.remove('is-loading');
                    });
                });
            });
        });
    </script>
</x-filament-panels::layout.base>
