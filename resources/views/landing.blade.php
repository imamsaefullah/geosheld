<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $product['meta_title'] }}</title>
        <meta name="description" content="{{ $product['meta_description'] }}">
        <meta name="theme-color" content="{{ $product['theme_color'] }}">

        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $product['meta_title'] }}">
        <meta property="og:description" content="{{ $product['hero_lead'] }}">
        <meta property="og:image" content="{{ asset($heroImage->path) }}">

        <link rel="preload" as="image" href="{{ asset($heroImage->path) }}">
        <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
        @include('partials.vercel-analytics')
    </head>
    <body class="theme-{{ $product['theme'] }}" data-theme="{{ $product['theme'] }}">
        @php
            $features = $product['features'];
            $applications = $product['applications'];
            $specifications = $product['specifications'];
            $steps = $product['steps'];
            $faqs = $product['faqs'];
        @endphp

        {{-- Top utility bar --}}
        <div class="topbar">
            <div class="container topbar-inner">
                <p class="topbar-tagline">
                    <span class="topbar-dot" aria-hidden="true"></span>
                    {{ $product['topbar_tagline'] }}
                </p>
                <div class="topbar-links">
                    <a href="mailto:{{ $landing->contact_email }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16v12H4z" /><path d="m4 7 8 6 8-6" /></svg>
                        {{ $landing->contact_email }}
                    </a>
                    <a href="{{ $landing->phoneHref() }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" /></svg>
                        {{ $landing->contact_phone }}
                    </a>
                </div>
            </div>
        </div>

        {{-- Navigasi --}}
        <header class="site-header" id="site-header">
            <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true" tabindex="-1">

            <nav class="nav container" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" class="brand" aria-label="Geosheld {{ $product['short_name'] }} — Beranda">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16v16H4z" />
                            <path d="M4 9h16M4 15h16M9 4v16M15 4v16" />
                        </svg>
                    </span>
                    <span class="brand-text">
                        <span class="brand-name">GEOSHELD</span>
                        <span class="brand-sub">{{ $product['brand_sub'] }}</span>
                    </span>
                </a>

                <div class="nav-links">
                    <a href="#tentang">Tentang</a>
                    <a href="#keunggulan">Keunggulan</a>
                    <div class="nav-dropdown" data-nav-dropdown>
                        <button type="button" class="nav-dropdown-toggle" aria-expanded="false" aria-controls="nav-products-menu">
                            Produk
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>
                        <div class="nav-dropdown-menu" id="nav-products-menu">
                            @foreach ($productMenu as $menuItem)
                                <a href="{{ $menuItem['url'] }}" data-product-option="{{ $menuItem['label'] }}" @if ($menuItem['active']) class="is-active" aria-current="page" @endif>{{ $menuItem['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                    <a href="#spesifikasi">Spesifikasi</a>
                    <a href="#aplikasi">Aplikasi</a>
                    <a href="#galeri">Galeri</a>
                    <a href="#faq">FAQ</a>
                </div>

                <a href="#kontak" class="nav-cta">
                    Minta Penawaran
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </a>

                <label for="nav-toggle" class="nav-toggle-label" aria-label="Buka atau tutup menu navigasi">
                    <svg class="icon-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg class="icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </label>
            </nav>

            <div class="mobile-menu">
                <div class="mobile-menu-inner container">
                    <a href="#tentang">Tentang</a>
                    <a href="#keunggulan">Keunggulan</a>
                    <details class="mobile-products">
                        <summary>
                            <span>Produk</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>
                        <div class="mobile-products-list">
                            @foreach ($productMenu as $menuItem)
                                <a href="{{ $menuItem['url'] }}" data-product-option="{{ $menuItem['label'] }}" @if ($menuItem['active']) class="is-active" aria-current="page" @endif>{{ $menuItem['label'] }}</a>
                            @endforeach
                        </div>
                    </details>
                    <a href="#spesifikasi">Spesifikasi</a>
                    <a href="#aplikasi">Aplikasi</a>
                    <a href="#galeri">Galeri</a>
                    <a href="#faq">FAQ</a>
                    @auth
                        <a href="{{ route('dashboard') }}">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}">Masuk</a>
                    @endauth
                    <a href="#kontak" class="mobile-cta">Minta Penawaran</a>
                </div>
            </div>
        </header>

        <main>
            {{-- Hero --}}
            <section class="hero" aria-labelledby="hero-title">
                <img
                    class="hero-bg"
                    src="{{ asset($heroImage->path) }}"
                    alt=""
                    width="1920"
                    height="1080"
                    fetchpriority="high"
                >
                <div class="hero-overlay" aria-hidden="true"></div>
                <div class="hero-weave" aria-hidden="true"></div>

                <div class="container hero-inner">
                    <div class="hero-content animate-in">
                        <span class="hero-badge">
                            <span class="hero-badge-dot" aria-hidden="true"></span>
                            {{ $product['hero_badge'] }}
                        </span>

                        <h1 id="hero-title">
                            {{ $product['hero_title'] }}
                            <span class="highlight">{{ $product['hero_highlight'] }}</span>
                        </h1>

                        <p class="hero-lead">
                            {{ $product['hero_lead'] }}
                        </p>

                        <div class="hero-actions">
                            <a href="#kontak" class="btn btn-primary">
                                {{ $product['hero_cta_label'] }}
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="#spesifikasi" class="btn btn-outline">
                                Lihat Spesifikasi
                            </a>
                        </div>

                        <ul class="hero-points" aria-label="Keunggulan singkat">
                            @foreach ($product['hero_points'] as $point)
                                <li>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4 10-10" /></svg>
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="container hero-stats-wrap">
                    <dl class="hero-stats animate-in-delay">
                        @foreach ($product['hero_stats'] as $stat)
                            <div>
                                <dt>{{ $stat['value'] }}</dt>
                                <dd>{{ $stat['label'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            {{-- Capability strip --}}
            <section class="capability-strip" aria-label="Kapabilitas utama">
                <div class="container capability-grid">
                    @foreach ($product['capabilities'] as $capability)
                        <div class="capability-item">
                            <span class="capability-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $capability['icon'] !!}</svg>
                            </span>
                            <div>
                                <h2>{{ $capability['title'] }}</h2>
                                <p>{{ $capability['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Tentang --}}
            <section class="section about" id="tentang">
                <div class="container about-grid">
                    <div class="about-visual">
                        <figure class="about-image about-image--main">
                            <img
                                src="{{ asset($aboutMain->path) }}"
                                alt="{{ $aboutMainAlt }}"
                                loading="lazy"
                            >
                        </figure>
                        <figure class="about-image about-image--secondary">
                            <img
                                src="{{ asset($aboutSecondary->path) }}"
                                alt="{{ $aboutSecondaryAlt }}"
                                loading="lazy"
                            >
                        </figure>
                        <div class="about-badge" aria-label="Material {{ $product['short_name'] }}">
                            <span class="about-badge-label">{{ $product['about_badge']['label'] }}</span>
                            <span class="about-badge-value">{{ $product['about_badge']['value'] }}</span>
                            <span class="about-badge-note">{{ $product['about_badge']['note'] }}</span>
                        </div>
                    </div>

                    <div class="about-content">
                        <span class="section-eyebrow">{{ $product['about_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $product['about_title'] }}</h2>
                        <p class="section-lead">
                            {{ $product['about_lead'] }}
                        </p>
                        <p class="about-text">
                            {{ $product['about_text'] }}
                        </p>

                        <ul class="check-list">
                            @foreach ($product['about_checks'] as $check)
                                <li>
                                    <span class="check-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4 10-10" /></svg></span>
                                    <div>
                                        <strong>{{ $check['title'] }}</strong>
                                        <span>{{ $check['description'] }}</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <a href="#kontak" class="text-link">
                            {{ $product['about_link'] }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                    </div>
                </div>
            </section>

            {{-- Keunggulan --}}
            <section class="section section--muted" id="keunggulan">
                <div class="container">
                    <div class="section-head">
                        <span class="section-eyebrow">{{ $product['features_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $product['features_title'] }}</h2>
                        <p class="section-lead">
                            {{ $product['features_lead'] }}
                        </p>
                    </div>

                    <div class="feature-grid">
                        @foreach ($features as $feature)
                            <article class="feature-card">
                                <span class="feature-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        {!! $feature['icon'] !!}
                                    </svg>
                                </span>
                                <h3>{{ $feature['title'] }}</h3>
                                <p>{{ $feature['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Spesifikasi --}}
            <section class="section specs" id="spesifikasi">
                <div class="specs-weave" aria-hidden="true"></div>
                <div class="container specs-grid">
                    <div class="specs-content">
                        <span class="section-eyebrow section-eyebrow--light">{{ $product['specs_eyebrow'] }}</span>
                        <h2 class="section-title section-title--light">{{ $product['specs_title'] }}</h2>
                        <p class="section-lead section-lead--light">
                            {{ $product['specs_lead'] }}
                        </p>

                        <div class="specs-highlights">
                            @foreach ($product['specs_highlights'] as $highlight)
                                <div class="spec-highlight">
                                    <span class="spec-highlight-value">{{ $highlight['value'] }}</span>
                                    <span class="spec-highlight-label">{{ $highlight['label'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="specs-actions">
                            <a href="#kontak" class="btn btn-primary">
                                {{ $product['specs_cta'] }}
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                            </a>
                        </div>
                    </div>

                    <div class="specs-card">
                        <div class="specs-card-head">
                            <div>
                                <p class="specs-card-eyebrow">{{ $product['specs_card_eyebrow'] }}</p>
                                <h3>{{ $product['specs_card_title'] }}</h3>
                            </div>
                            <span class="specs-card-badge">{{ $product['specs_card_badge'] }}</span>
                        </div>

                        <div class="specs-table-wrap">
                            <table class="specs-table">
                                <caption class="sr-only">Ringkasan spesifikasi umum {{ $product['specs_card_title'] }}</caption>
                                <tbody>
                                    @foreach ($specifications as $spec)
                                        <tr>
                                            <th scope="row">{{ $spec['label'] }}</th>
                                            <td>
                                                <span class="specs-value">{{ $spec['value'] }}</span>
                                                @if (! empty($spec['note']))
                                                    <span class="specs-note">{{ $spec['note'] }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <p class="specs-disclaimer">
                            {{ $product['specs_disclaimer'] }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Aplikasi --}}
            <section class="section" id="aplikasi">
                <div class="container">
                    <div class="section-head">
                        <span class="section-eyebrow">{{ $product['applications_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $product['applications_title'] }}</h2>
                        <p class="section-lead">
                            {{ $product['applications_lead'] }}
                        </p>
                    </div>

                    <div class="application-grid">
                        @foreach ($applications as $application)
                            <article class="application-card">
                                <span class="application-number" aria-hidden="true">{{ $application['number'] }}</span>
                                <div class="application-body">
                                    <h3>{{ $application['title'] }}</h3>
                                    <p>{{ $application['description'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    <div class="application-cta">
                        <div>
                            <h3>{{ $product['application_cta_title'] }}</h3>
                            <p>{{ $product['application_cta_description'] }}</p>
                        </div>
                        <a href="#kontak" class="btn btn-dark">
                            {{ $product['application_cta_label'] }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                    </div>
                </div>
            </section>

            {{-- Proses --}}
            <section class="section section--muted" id="proses">
                <div class="container">
                    <div class="section-head">
                        <span class="section-eyebrow">{{ $product['process_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $product['process_title'] }}</h2>
                        <p class="section-lead">
                            {{ $product['process_lead'] }}
                        </p>
                    </div>

                    <ol class="process-grid">
                        @foreach ($steps as $step)
                            <li class="process-card">
                                <span class="process-number">{{ $step['number'] }}</span>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ $step['description'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- Galeri --}}
            <section class="section" id="galeri">
                <div class="container">
                    <div class="section-head section-head--split">
                        <div>
                            <span class="section-eyebrow">{{ $product['gallery_eyebrow'] }}</span>
                            <h2 class="section-title">{{ $product['gallery_title'] }}</h2>
                        </div>
                        <p class="section-lead section-lead--right">
                            {{ $product['gallery_lead'] }}
                        </p>
                    </div>

                    @if ($gallery->isNotEmpty())
                        <div class="gallery-grid">
                            @foreach ($gallery as $image)
                                <figure class="gallery-item {{ $image->layoutClass() }}">
                                    <img
                                        src="{{ asset($image->path) }}"
                                        alt="{{ $image->alt }}"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <figcaption class="gallery-caption">
                                        @if ($image->tag)
                                            <span class="gallery-tag">{{ $image->tag }}</span>
                                        @endif
                                        <span class="gallery-title">{{ $image->title }}</span>
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- FAQ --}}
            <section class="section section--muted" id="faq">
                <div class="container faq-grid">
                    <div class="faq-intro">
                        <span class="section-eyebrow">{{ $product['faq_eyebrow'] }}</span>
                        <h2 class="section-title">{{ $product['faq_title'] }}</h2>
                        <p class="section-lead">
                            {{ $product['faq_lead'] }}
                        </p>
                        <a href="#kontak" class="text-link">
                            Tanyakan langsung ke tim kami
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </a>
                    </div>

                    <div class="faq-list">
                        @foreach ($faqs as $faq)
                            <details class="faq-item" @if ($loop->first) open @endif>
                                <summary>
                                    <span>{{ $faq['question'] }}</span>
                                    <span class="faq-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14" /></svg>
                                    </span>
                                </summary>
                                <div class="faq-answer">
                                    <p>{{ $faq['answer'] }}</p>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Kontak --}}
            <section class="section contact" id="kontak">
                <div class="contact-weave" aria-hidden="true"></div>
                <div class="container contact-grid">
                    <div class="contact-info">
                        <span class="section-eyebrow section-eyebrow--light">{{ $product['contact_eyebrow'] }}</span>
                        <h2 class="section-title section-title--light">{{ $product['contact_title'] }}</h2>
                        <p class="section-lead section-lead--light">
                            {{ $product['contact_lead'] }}
                        </p>

                        <dl class="contact-list">
                            <div class="contact-item">
                                <span class="contact-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v12H4z" /><path d="m4 7 8 6 8-6" /></svg>
                                </span>
                                <div>
                                    <dt>Email</dt>
                                    <dd><a href="mailto:{{ $landing->contact_email }}">{{ $landing->contact_email }}</a></dd>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" /></svg>
                                </span>
                                <div>
                                    <dt>Telepon / WhatsApp</dt>
                                    <dd><a href="{{ $landing->phoneHref() }}">{{ $landing->contact_phone }}</a></dd>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z" /><circle cx="12" cy="10" r="2.5" /></svg>
                                </span>
                                <div>
                                    <dt>Pabrik</dt>
                                    <dd>{{ $landing->contact_address }}</dd>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg>
                                </span>
                                <div>
                                    <dt>Jam operasional</dt>
                                    <dd>{{ $landing->contact_hours }}</dd>
                                </div>
                            </div>
                        </dl>

                        <div class="contact-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z" /><path d="m9 12 2 2 4-4" /></svg>
                            <p>Informasi yang Anda kirimkan hanya digunakan untuk menindaklanjuti permintaan penawaran dan konsultasi teknis.</p>
                        </div>
                    </div>

                    <div class="contact-form-card">
                        <div class="form-card-head">
                            <h3>{{ $product['contact_form_title'] }}</h3>
                            <p>{{ $product['contact_form_description'] }}</p>
                        </div>

                        @if (session('success'))
                            <div class="alert-success" role="status">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 4 4 10-10" />
                                </svg>
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('contact.send') }}" class="form">
                            @csrf
                            <input type="hidden" name="product_slug" value="{{ $product['slug'] }}">

                            <div class="form-field @error('product') has-error @enderror">
                                <label for="product">Jenis / spesifikasi produk</label>
                                <select id="product" name="product">
                                    @foreach ($products as $productOption)
                                        <option value="{{ $productOption }}" @selected(old('product', $defaultProduct) === $productOption)>{{ $productOption }}</option>
                                    @endforeach
                                </select>
                                @error('product')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-row">
                                <div class="form-field @error('name') has-error @enderror">
                                    <label for="name">Nama lengkap</label>
                                    <input
                                        id="name"
                                        name="name"
                                        type="text"
                                        value="{{ old('name') }}"
                                        required
                                        placeholder="Nama Anda"
                                    >
                                    @error('name')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div class="form-field @error('email') has-error @enderror">
                                    <label for="email">Email</label>
                                    <input
                                        id="email"
                                        name="email"
                                        type="email"
                                        value="{{ old('email') }}"
                                        required
                                        placeholder="nama@perusahaan.com"
                                    >
                                    @error('email')
                                        <p class="form-error">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-field @error('company') has-error @enderror">
                                <label for="company">Perusahaan / Instansi <span class="optional">(opsional)</span></label>
                                <input
                                    id="company"
                                    name="company"
                                    type="text"
                                    value="{{ old('company') }}"
                                    placeholder="Nama perusahaan atau instansi"
                                >
                                @error('company')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-field @error('message') has-error @enderror">
                                <label for="message">Detail kebutuhan proyek</label>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows="5"
                                    required
                                    placeholder="{{ $product['message_placeholder'] }}"
                                >{{ old('message') }}</textarea>
                                @error('message')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">
                                Kirim Permintaan Penawaran
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z" />
                                </svg>
                            </button>

                            <p class="form-footnote">Kami akan menindaklanjuti permintaan Anda pada hari kerja.</p>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <footer class="site-footer">
            <div class="container">
                <div class="footer-main">
                    <div class="footer-brand">
                        <a href="{{ route('home') }}" class="brand brand--footer">
                            <span class="brand-mark" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16v16H4z" />
                                    <path d="M4 9h16M4 15h16M9 4v16M15 4v16" />
                                </svg>
                            </span>
                            <span class="brand-text">
                                <span class="brand-name">GEOSHELD</span>
                                <span class="brand-sub">{{ $product['brand_sub'] }}</span>
                            </span>
                        </a>
                        <p>{{ $product['footer_description'] }}</p>
                    </div>

                    <div class="footer-columns">
                        <div class="footer-col">
                            <h4>Navigasi</h4>
                            <ul>
                                <li><a href="#tentang">Tentang</a></li>
                                <li><a href="#keunggulan">Keunggulan</a></li>
                                <li><a href="#spesifikasi">Spesifikasi</a></li>
                                <li><a href="#aplikasi">Aplikasi</a></li>
                                <li><a href="#galeri">Galeri</a></li>
                            </ul>
                        </div>
                        <div class="footer-col">
                            <h4>{{ $product['footer_heading'] }}</h4>
                            <ul>
                                @foreach ($product['footer_links'] as $footerLink)
                                    <li><a href="{{ $footerLink['href'] }}">{{ $footerLink['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="footer-col">
                            <h4>Kontak</h4>
                            <ul>
                                <li><a href="mailto:{{ $landing->contact_email }}">{{ $landing->contact_email }}</a></li>
                                <li><a href="{{ $landing->phoneHref() }}">{{ $landing->contact_phone }}</a></li>
                                <li>{{ $landing->contact_address }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="footer-bottom">
                    <p>&copy; {{ date('Y') }} Geosheld. Hak cipta dilindungi.</p>
                    <p>{{ $product['footer_tagline'] }}</p>
                </div>
            </div>
        </footer>

        <script>
            (function () {
                const toggle = document.getElementById('nav-toggle');
                const header = document.getElementById('site-header');
                const navDropdowns = Array.from(document.querySelectorAll('[data-nav-dropdown]'));

                function closeNavDropdowns(except) {
                    navDropdowns.forEach(function (dropdown) {
                        if (dropdown === except) {
                            return;
                        }

                        dropdown.classList.remove('is-open');

                        const button = dropdown.querySelector('.nav-dropdown-toggle');

                        if (button) {
                            button.setAttribute('aria-expanded', 'false');
                        }
                    });
                }

                navDropdowns.forEach(function (dropdown) {
                    const button = dropdown.querySelector('.nav-dropdown-toggle');

                    if (!button) {
                        return;
                    }

                    button.addEventListener('click', function (event) {
                        event.stopPropagation();

                        const willOpen = !dropdown.classList.contains('is-open');

                        closeNavDropdowns(dropdown);
                        dropdown.classList.toggle('is-open', willOpen);
                        button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    });

                    dropdown.addEventListener('focusout', function (event) {
                        if (!dropdown.contains(event.relatedTarget)) {
                            dropdown.classList.remove('is-open');
                            button.setAttribute('aria-expanded', 'false');
                        }
                    });
                });

                document.addEventListener('click', function (event) {
                    if (event.target instanceof Element && event.target.closest('[data-nav-dropdown]')) {
                        return;
                    }

                    closeNavDropdowns(null);
                });

                document.querySelectorAll('[data-product-option]').forEach(function (link) {
                    link.addEventListener('click', function () {
                        closeNavDropdowns(null);
                    });
                });

                if (toggle) {
                    document.querySelectorAll('.mobile-menu a').forEach(function (link) {
                        link.addEventListener('click', function () {
                            toggle.checked = false;
                        });
                    });
                }

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        if (toggle) {
                            toggle.checked = false;
                        }

                        closeNavDropdowns(null);

                        if (document.activeElement instanceof HTMLElement) {
                            const activeDropdown = document.activeElement.closest('[data-nav-dropdown]');

                            if (activeDropdown) {
                                document.activeElement.blur();
                            }
                        }
                    }
                });

                if (header) {
                    const updateHeader = function () {
                        header.classList.toggle('is-scrolled', window.scrollY > 8);
                    };

                    updateHeader();
                    window.addEventListener('scroll', updateHeader, { passive: true });
                }
            })();
        </script>
    </body>
</html>
