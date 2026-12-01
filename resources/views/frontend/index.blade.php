@php
    $kamarList = collect($kamarList ?? []);
    $kosanList = collect($kosanList ?? []);
    $testimonis = collect($testimonis ?? []);
    $property = $kosanList->first() ?? \App\Models\ProductKosan::jumala();

    $propertyTitle = trim((string) ($property?->title ?? '')) ?: 'Jumala Living';
    $propertyAddress = trim((string) ($property?->wilayah ?? '')) ?: 'Jl. Kenanga No. 3, Lowokwaru, Malang, Jawa Timur 65141';
    $propertyDescriptionRaw = trim((string) ($property?->description ?? ''));
    $propertyDescriptionHtml = !empty(trim(strip_tags($propertyDescriptionRaw)))
        ? \App\Support\HtmlSanitizer::clean($propertyDescriptionRaw)
        : null;

    $ppnRate = $property ? $property->effective_ppn : 12.0;
    $ppnLabel = rtrim(rtrim(number_format($ppnRate, 2, ',', ''), '0'), ',');
    if ($ppnLabel === '') { $ppnLabel = '0'; }

    // Foto properti utama (atau fallback ke galeri foto kamar asli jika foto properti belum diunggah)
    $rawPropertyImages = collect($property?->productImageKosan ?? [])
        ->sortBy('id')
        ->pluck('image')
        ->map(fn ($path) => trim((string) $path))
        ->filter()
        ->map(fn ($path) => asset('storage/' . $path))
        ->values();

    $roomPhotoPool = $kamarList
        ->flatMap(fn ($r) => collect($r->productKamarImageKosan ?? [])->pluck('image'))
        ->map(fn ($path) => trim((string) $path))
        ->filter()
        ->unique()
        ->map(fn ($path) => asset('storage/' . $path))
        ->values();

    $propertyImages = $rawPropertyImages->isNotEmpty()
        ? $rawPropertyImages
        : ($roomPhotoPool->isNotEmpty() ? $roomPhotoPool : collect([asset('logo.jpeg')]));

    $aboutCollageImages = $rawPropertyImages
        ->merge($roomPhotoPool)
        ->unique()
        ->take(3)
        ->values();

    $heroImage = $propertyImages->first();
    $hasMultiplePropertyImages = $propertyImages->count() > 1;
    $fallbackLogoUrl = asset('logo.jpeg');

    $rawGmaps = trim((string) ($property?->gmaps ?? ''));
    $defaultMapQuery = rawurlencode($propertyTitle . ' ' . $propertyAddress);
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $defaultMapQuery;
    $mapsEmbedUrl = 'https://www.google.com/maps?q=' . $defaultMapQuery . '&output=embed';

    if ($rawGmaps !== '') {
        if (preg_match('/src\s*=\s*["\'](https:\/\/(?:www\.)?google\.com\/maps\/embed[^"\']+)["\']/i', $rawGmaps, $embedMatch)) {
            $mapsEmbedUrl = $embedMatch[1];
        } elseif (preg_match('/^https:\/\/(?:www\.)?google\.com\/maps\/embed/i', $rawGmaps) && filter_var($rawGmaps, FILTER_VALIDATE_URL)) {
            $mapsEmbedUrl = $rawGmaps;
        } elseif (filter_var($rawGmaps, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $rawGmaps)) {
            $mapsUrl = $rawGmaps;
            $parsedParts = parse_url($rawGmaps);
            $parsedQuery = [];
            if (!empty($parsedParts['query'])) {
                parse_str($parsedParts['query'], $parsedQuery);
            }
            if (!empty($parsedQuery['q'])) {
                $mapsEmbedUrl = 'https://www.google.com/maps?q=' . rawurlencode((string) $parsedQuery['q']) . '&output=embed';
            } elseif (!empty($parsedQuery['query'])) {
                $mapsEmbedUrl = 'https://www.google.com/maps?q=' . rawurlencode((string) $parsedQuery['query']) . '&output=embed';
            } elseif (preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $rawGmaps, $coordMatch)) {
                $mapsEmbedUrl = 'https://www.google.com/maps?q=' . rawurlencode($coordMatch[1] . ',' . $coordMatch[2]) . '&output=embed';
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3B2314">

    <title>{{ $propertyTitle }} | Premium Female Residence Malang</title>

    <meta name="description" content="{{ $propertyTitle }} merupakan hunian kos khusus putri di {{ $propertyAddress }}, dengan pilihan kamar dan fasilitas untuk kenyamanan tinggal.">
    <meta name="keywords" content="kos putri Malang, hunian putri Lowokwaru, {{ $propertyTitle }}, kost Malang">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="{{ $propertyTitle }} | Premium Female Residence Malang">
    <meta property="og:description" content="Hunian kos khusus putri di {{ $propertyAddress }}.">
    <meta property="og:image" content="{{ $heroImage }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" href="{{ asset('logo.jpeg') }}">

    <style>
        :root {
            --jl-brown: #3B2314;
            --jl-gold: #C9A45C;
            --jl-gold-text: #8A6520;
            --jl-ivory: #FFF8F1;
            --jl-rose: #D99AA8;

            --jl-white: #FFFCF8;
            --jl-muted: #5C493D;
            --jl-border: #E9DDD2;

            --jl-serif: "Playfair Display", serif;
            --jl-sans: "DM Sans", sans-serif;
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 104px;
        }

        body {
            background: var(--jl-ivory);
            color: var(--jl-brown);
            font-family: var(--jl-sans);
            font-size: 15px;
            line-height: 1.65;
        }

        @media (min-width: 768px) {
            body {
                font-size: 14px;
            }
        }

        ::selection {
            background: var(--jl-rose);
            color: var(--jl-brown);
        }

        a:focus-visible,
        button:focus-visible,
        select:focus-visible,
        input:focus-visible,
        summary:focus-visible {
            outline: 2px solid var(--jl-gold);
            outline-offset: 2px;
        }

        .jl-serif {
            font-family: var(--jl-serif);
        }

        .jl-sans {
            font-family: var(--jl-sans);
        }

        /* NAVBAR */
        .jl-navbar-wrapper {
            position: sticky;
            top: 0;
            z-index: 100;
            width: 100%;
            transition: box-shadow .25s ease;
        }

        .jl-navbar-wrapper.scrolled {
            box-shadow: 0 8px 24px rgba(59,35,20,.1);
        }

        /* HERO */
        .jl-hero {
            position: relative;
            isolation: isolate;
            overflow: clip;
            background: var(--jl-brown);
        }

        .jl-hero::before {
            content: "";
            position: absolute;
            width: 420px;
            height: 420px;
            border: 1px solid rgba(201,164,92,.25);
            border-radius: 50%;
            top: -180px;
            right: -100px;
            z-index: -1;
        }

        .jl-hero::after {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            border: 1px solid rgba(217,154,168,.2);
            border-radius: 50%;
            bottom: -180px;
            left: -100px;
            z-index: -1;
        }

        .jl-hero-title {
            letter-spacing: -.035em;
            line-height: 1.12;
        }

        .jl-hero-image {
            position: relative;
            isolation: isolate;
            z-index: 1;
            width: 100%;
            aspect-ratio: 4 / 5;
            max-height: 480px;
            overflow: hidden;
            border-radius: 180px 180px 24px 24px;
            border: 4px solid rgba(201,164,92,.65);
            box-shadow: 0 24px 60px rgba(24,14,8,.35);
            background: #2C190E;
        }

        .jl-about-gallery {
            position: relative;
            isolation: isolate;
            z-index: 1;
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 1.5rem;
            overflow: hidden;
            background: #EAE0D5;
            border: 1px solid var(--jl-border);
        }

        .jl-prop-slide {
            position: absolute;
            inset: 0;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            object-position: center !important;
            opacity: 0;
            transition: opacity .75s ease, transform 1s ease;
            pointer-events: none;
            z-index: 1;
        }

        .jl-prop-slide.is-active {
            opacity: 1;
            z-index: 2;
        }

        .jl-hero-image:hover .jl-prop-slide.is-active,
        .jl-about-gallery:hover .jl-prop-slide.is-active {
            transform: scale(1.03);
        }

        .jl-slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 8;
            width: 40px;
            height: 40px;
            border-radius: 9999px;
            border: 1px solid rgba(255,248,241,.28);
            background: rgba(59,35,20,.72);
            color: var(--jl-ivory);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            backdrop-filter: blur(6px);
            transition: opacity .2s ease, background .2s ease, border-color .2s ease;
        }

        @media (max-width: 768px) {
            .jl-slider-btn {
                width: 44px;
                height: 44px;
            }
        }

        @media (hover: hover) {
            .jl-slider-btn {
                opacity: 0;
            }
            .jl-hero-image:hover .jl-slider-btn,
            .jl-hero-image:focus-within .jl-slider-btn,
            .jl-about-gallery:hover .jl-slider-btn,
            .jl-about-gallery:focus-within .jl-slider-btn {
                opacity: 1;
            }
        }

        .jl-slider-btn:hover,
        .jl-slider-btn:focus-visible {
            background: var(--jl-brown);
            border-color: var(--jl-gold);
            color: var(--jl-gold);
        }

        .jl-slider-btn-prev { left: 12px; }
        .jl-slider-btn-next { right: 12px; }

        .jl-slider-controls {
            position: absolute;
            z-index: 8;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 10px;
            border-radius: 9999px;
            background: rgba(59,35,20,.75);
            border: 1px solid rgba(201,164,92,.35);
            backdrop-filter: blur(8px);
        }

        .jl-slider-dots {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .jl-slider-dot {
            position: relative;
            width: 8px;
            height: 8px;
            min-height: 16px;
            border-radius: 9999px;
            border: none;
            padding: 0;
            background: transparent;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .jl-slider-dot::after {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 9999px;
            background: rgba(255,248,241,.5);
            transition: width .25s ease, background .25s ease;
        }

        .jl-slider-dot.is-active {
            width: 18px;
        }

        .jl-slider-dot.is-active::after {
            width: 18px;
            background: var(--jl-gold);
        }

        .jl-slider-counter {
            font-size: 11px;
            font-weight: 700;
            color: var(--jl-ivory);
            letter-spacing: .04em;
        }

        .jl-hero-label {
            background: rgba(255,252,248,.96);
            backdrop-filter: blur(10px);
        }

        .jl-accent-line {
            width: 28px;
            height: 1px;
            background: currentColor;
            display: inline-block;
            opacity: .75;
        }

        .jl-section-title {
            letter-spacing: -.03em;
            line-height: 1.15;
        }

        /* REVEAL */
        .jl-reveal {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity .6s ease, transform .6s cubic-bezier(.16,1,.3,1);
        }

        .jl-reveal.active {
            opacity: 1;
            transform: translateY(0);
        }

        /* CARDS & INTERACTIVE ELEMENTS */
        .jl-card {
            transition: transform .28s ease, box-shadow .28s ease, border-color .28s ease;
        }

        .jl-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 36px rgba(59,35,20,.08);
            border-color: rgba(201,164,92,.75);
        }

        .jl-button {
            transition: all .22s ease;
        }

        .jl-button:active {
            transform: scale(.97);
        }

        /* Consistent WhatsApp Button Styles */
        .jl-wa-primary {
            background-color: #3B2314;
            color: #FFF8F1;
            border: 1px solid #3B2314;
        }
        .jl-wa-primary:hover {
            background-color: #5A3524;
            border-color: #5A3524;
            color: #FFF8F1;
        }

        .jl-wa-outline {
            background-color: transparent;
            color: #FFF8F1;
            border: 1px solid rgba(201,164,92,.75);
        }
        .jl-wa-outline:hover {
            background-color: rgba(255,248,241,.12);
            border-color: #C9A45C;
        }

        .jl-room-image img {
            transition: transform .6s ease;
        }

        .room-card:not([data-status="terisi"]):hover .jl-room-image img {
            transform: scale(1.05);
        }

        /* FAQ Accordion */
        details.jl-faq-item summary {
            list-style: none;
        }
        details.jl-faq-item summary::-webkit-details-marker {
            display: none;
        }
        details.jl-faq-item[open] .jl-faq-chevron {
            transform: rotate(180deg);
        }

        /* FILTER */
        .jl-filter {
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .jl-filter:focus {
            border-color: var(--jl-gold);
            box-shadow: 0 0 0 3px rgba(201,164,92,.18);
        }

        @media (max-width: 768px) {
            html {
                scroll-padding-top: 96px;
            }
            .jl-hero-image {
                max-width: 340px;
                margin: 0 auto;
                border-radius: 150px 150px 20px 20px;
            }
            .jl-hero-title {
                letter-spacing: -.03em;
            }
        }

        @media (max-width: 480px) {
            .jl-hero-title {
                font-size: 2.3rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }

            .jl-reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>
</head>

<body class="jl-sans antialiased overflow-x-clip min-h-screen flex flex-col">

    {{-- SUCCESS NOTIFICATION --}}
    @if (session('success'))
        <div id="flash-success-modal" class="fixed inset-0 bg-[#3B2314]/75 z-[10050] flex items-center justify-center p-4">
            <div class="bg-[#FFF8F1] w-full max-w-md rounded-3xl p-7 shadow-2xl relative border border-[#C9A45C]">
                <button type="button"
                    onclick="this.closest('#flash-success-modal').remove()"
                    class="absolute top-4 right-4 w-11 h-11 rounded-full border border-[#E9DDD2] flex items-center justify-center"
                    aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>

                <div class="text-center">
                    <i class="fa-solid fa-circle-check text-4xl text-[#8A6520]"></i>
                    <h3 class="jl-serif text-2xl mt-3">Booking Berhasil</h3>
                    <p class="text-sm text-[#5C493D] mt-2">{{ session('success') }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- FAILED NOTIFICATION --}}
    @if (session('failed'))
        <div id="flash-failed-modal" class="fixed inset-0 bg-[#3B2314]/75 z-[10050] flex items-center justify-center p-4">
            <div class="bg-[#FFF8F1] w-full max-w-md rounded-3xl p-7 shadow-2xl relative border border-[#D99AA8]">
                <button type="button"
                    onclick="this.closest('#flash-failed-modal').remove()"
                    class="absolute top-4 right-4 w-11 h-11 rounded-full border border-[#E9DDD2] flex items-center justify-center"
                    aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>

                <div class="text-center">
                    <i class="fa-solid fa-circle-exclamation text-4xl text-[#B91C1C]"></i>
                    <h3 class="jl-serif text-2xl mt-3">Pemesanan Belum Berhasil</h3>
                    <p class="text-sm text-[#5C493D] mt-2">{{ session('failed') }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- STICKY NAVBAR --}}
    @include('frontend.navbar')

    @php
        $waNumber = \App\Support\ContactHelper::whatsappFromSocials($globalSosmed ?? []);

        $waUrl = 'https://wa.me/' . $waNumber . '?text=' . rawurlencode(
            'Halo Admin ' . $propertyTitle . ', saya tertarik untuk menanyakan pilihan kamar dan reservasi.'
        );

        $roomFacilities = collect();
        $propertyFacilities = collect();

        if ($property) {
            $propertyFacilities = collect(
                array_filter(array_map('trim', explode(',', (string) ($property->fasilitas ?? ''))))
            );
        }

        foreach ($kamarList as $room) {
            $roomFacilities = $roomFacilities->merge(
                array_filter(array_map('trim', explode(',', (string) ($room->fasilitas ?? ''))))
            );
        }

        $roomFacilities = $roomFacilities->filter()->unique()->values();
        $propertyFacilities = $propertyFacilities->filter()->unique()->values();

        $getFacilityIcon = function ($facility) {
            $value = strtolower($facility);

            if (str_contains($value, 'ac')) return 'fa-snowflake';
            if (str_contains($value, 'water heater') || str_contains($value, 'air hangat')) return 'fa-temperature-high';
            if (str_contains($value, 'mandi') || str_contains($value, 'toilet') || str_contains($value, 'kloset')) return 'fa-bath';
            if (str_contains($value, 'wastafel') || str_contains($value, 'sink')) return 'fa-faucet-drip';
            if (str_contains($value, 'wifi') || str_contains($value, 'internet')) return 'fa-wifi';
            if (str_contains($value, 'cctv')) return 'fa-video';
            if (str_contains($value, 'keamanan') || str_contains($value, 'satpam') || str_contains($value, 'penjaga') || str_contains($value, 'smart lock') || str_contains($value, 'kartu')) return 'fa-shield-halved';
            if (str_contains($value, 'kasur') || str_contains($value, 'bed')) return 'fa-bed';
            if (str_contains($value, 'lemari')) return 'fa-shirt';
            if (str_contains($value, 'meja') || str_contains($value, 'kursi')) return 'fa-chair';
            if (str_contains($value, 'dapur') || str_contains($value, 'kitchen')) return 'fa-utensils';
            if (str_contains($value, 'kulkas')) return 'fa-icicles';
            if (str_contains($value, 'dispenser') || str_contains($value, 'minum')) return 'fa-glass-water';
            if (str_contains($value, 'parkir mobil')) return 'fa-car';
            if (str_contains($value, 'parkir motor') || str_contains($value, 'parkir sepeda')) return 'fa-motorcycle';
            if (str_contains($value, 'parkir')) return 'fa-square-parking';
            if (str_contains($value, 'laundry') || str_contains($value, 'cuci') || str_contains($value, 'jemur')) return 'fa-shirt';
            if (str_contains($value, 'tv')) return 'fa-tv';
            if (str_contains($value, 'balkon')) return 'fa-building';
            if (str_contains($value, 'jendela') || str_contains($value, 'ventilasi')) return 'fa-wind';
            if (str_contains($value, 'kipas')) return 'fa-fan';
            if (str_contains($value, 'listrik')) return 'fa-bolt';
            if (str_contains($value, 'musholla')) return 'fa-mosque';
            if (str_contains($value, 'ruang tamu') || str_contains($value, 'santai')) return 'fa-couch';

            return 'fa-star';
        };
    @endphp

    <main class="flex-grow">

        {{-- =====================================================
             HERO SECTION
        ====================================================== --}}
        <section class="jl-hero text-[#FFF8F1]">

            <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20">

                <div class="grid lg:grid-cols-[1.1fr_.9fr] gap-10 lg:gap-14 items-center">

                    {{-- HERO TEXT --}}
                    <div class="relative z-10 text-center lg:text-left">

                        <div class="inline-flex items-center gap-3 text-[#DFC286] text-xs font-bold uppercase tracking-[.2em] mb-5">
                            <span class="jl-accent-line"></span>
                            Exclusive Female Residence
                            <span class="jl-accent-line"></span>
                        </div>

                        <h1 class="jl-serif jl-hero-title text-4xl sm:text-5xl lg:text-[60px] font-semibold max-w-3xl mx-auto lg:mx-0">
                            Ruang Nyaman,
                            <span class="block text-[#C9A45C] italic mt-2">
                                Cerita Istimewa.
                            </span>
                        </h1>

                        <p class="mt-6 max-w-xl mx-auto lg:mx-0 text-[15px] sm:text-base leading-8 text-[#FFF8F1]/85">
                            Lebih dari sekadar tempat tinggal. Temukan hunian khusus putri yang menghadirkan kenyamanan, privasi, dan suasana hangat untuk setiap perjalanan hidupmu.
                        </p>

                        <div class="flex flex-col sm:flex-row sm:flex-wrap justify-center lg:justify-start gap-x-6 gap-y-2.5 mt-6 text-sm text-[#FFF8F1]/90">

                            <span class="inline-flex items-center justify-center lg:justify-start gap-2">
                                <i class="fa-solid fa-female text-[#DFC286] shrink-0"></i>
                                <span>Khusus Perempuan</span>
                            </span>

                            <span class="inline-flex items-start justify-center lg:justify-start gap-2 text-left max-w-md mx-auto lg:mx-0">
                                <i class="fa-solid fa-location-dot text-[#DFC286] mt-1 shrink-0"></i>
                                <span>{{ $propertyAddress }}</span>
                            </span>

                            <span class="inline-flex items-center justify-center lg:justify-start gap-2">
                                <i class="fa-solid fa-door-open text-[#DFC286] shrink-0"></i>
                                <span>{{ $kamarList->count() > 0 ? $kamarList->count() . ' Unit Kamar' : 'Berbagai Tipe Kamar' }}</span>
                            </span>

                        </div>

                        <div class="flex flex-col sm:flex-row justify-center lg:justify-start gap-3 mt-8">

                            <a href="#pilihan-kamar"
                                class="jl-button min-h-[48px] inline-flex items-center justify-center gap-3 px-7 py-3.5 rounded-xl bg-[#C9A45C] text-[#3B2314] text-sm font-bold hover:bg-[#DFC286]">
                                Jelajahi Pilihan Kamar
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>

                            <a href="{{ $waUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="jl-button jl-wa-outline min-h-[48px] inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-xl text-sm font-bold">
                                <i class="fa-brands fa-whatsapp text-[#C9A45C] text-base"></i>
                                Konsultasi WhatsApp
                            </a>

                        </div>

                    </div>

                    {{-- HERO IMAGE (4:5 Arch Frame) --}}
                    <div class="relative max-w-[380px] mx-auto w-full mt-4 lg:mt-0">

                        <div class="jl-hero-image" @if($hasMultiplePropertyImages) data-prop-slider data-interval="4500" @endif>

                            @foreach($propertyImages as $idx => $imgUrl)
                                <img
                                    src="{{ $imgUrl }}"
                                    alt="{{ $propertyTitle }} - Tampilan Hunian {{ $idx + 1 }}"
                                    onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                    class="jl-prop-slide {{ $idx === 0 ? 'is-active' : '' }}"
                                    @if($idx === 0) fetchpriority="high" @else loading="lazy" @endif>
                            @endforeach

                            @if($hasMultiplePropertyImages)
                                <button type="button" class="jl-slider-btn jl-slider-btn-prev" data-slider-prev aria-label="Foto hunian sebelumnya">
                                    <i class="fa-solid fa-chevron-left"></i>
                                </button>
                                <button type="button" class="jl-slider-btn jl-slider-btn-next" data-slider-next aria-label="Foto hunian berikutnya">
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>

                                <div class="jl-slider-controls bottom-3.5 right-3.5">
                                    @if($propertyImages->count() <= 5)
                                        <div class="jl-slider-dots">
                                            @foreach($propertyImages as $idx => $imgUrl)
                                                <button type="button"
                                                    class="jl-slider-dot {{ $idx === 0 ? 'is-active' : '' }}"
                                                    data-slider-dot="{{ $idx }}"
                                                    aria-label="Lihat foto hunian {{ $idx + 1 }}"></button>
                                            @endforeach
                                        </div>
                                    @else
                                        <i class="fa-regular fa-images text-[10px] text-[#C9A45C]"></i>
                                    @endif
                                    <span class="jl-slider-counter" data-slider-counter>1 / {{ $propertyImages->count() }}</span>
                                </div>
                            @endif

                        </div>

                        <div class="jl-hero-label absolute -bottom-4 left-2 sm:-left-5 z-20 rounded-2xl px-4 py-3 shadow-xl border border-[#C9A45C]/45 max-w-[215px]">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#D99AA8]/25 flex items-center justify-center text-[#3B2314] shrink-0">
                                    <i class="fa-solid fa-house text-sm"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wider text-[#5C493D] font-bold leading-tight">
                                        Your New Space
                                    </p>
                                    <p class="text-sm font-bold text-[#3B2314] truncate">
                                        {{ $propertyTitle }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="absolute -top-3 right-2 sm:-right-4 z-20 bg-[#D99AA8] text-[#3B2314] rounded-full w-16 h-16 sm:w-20 sm:h-20 flex flex-col items-center justify-center shadow-lg rotate-12">
                            <i class="fa-solid fa-heart text-sm sm:text-base mb-0.5"></i>
                            <span class="text-[9px] font-bold uppercase tracking-wider leading-tight text-center px-1">
                                Feel at Home
                            </span>
                        </div>

                    </div>

                </div>

            </div>

        </section>


        {{-- =====================================================
             QUICK SEARCH
        ====================================================== --}}
        <section class="relative z-20 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 -mt-7">

            <form action="{{ route('home') }}#pilihan-kamar"
                method="GET"
                class="bg-[#FFFCF8] border border-[#E9DDD2] rounded-2xl shadow-lg p-4 sm:p-5">

                <div class="grid grid-cols-1 md:grid-cols-[minmax(180px,.8fr)_minmax(220px,1.2fr)_auto] gap-3">

                    <div class="rounded-xl border border-[#E9DDD2] px-4 py-3">
                        <label for="hero-price" class="block text-xs uppercase tracking-wider font-bold text-[#5C493D]">
                            Budget Bulanan
                        </label>

                        <select id="hero-price"
                            name="price_range"
                            class="jl-filter w-full mt-1 bg-transparent text-sm font-semibold min-h-[36px]">
                            <option value="">Semua Budget</option>
                            <option value="under-500" @selected(request('price_range') === 'under-500')>Di bawah Rp500.000</option>
                            <option value="500-1000" @selected(request('price_range') === '500-1000')>Rp500.000–Rp1.000.000</option>
                            <option value="1000-1500" @selected(request('price_range') === '1000-1500')>Rp1.000.000–Rp1.500.000</option>
                            <option value="1500-2500" @selected(request('price_range') === '1500-2500')>Rp1.500.000–Rp2.500.000</option>
                            <option value="over-2500" @selected(request('price_range') === 'over-2500')>Di atas Rp2.500.000</option>
                        </select>
                    </div>

                    <div class="rounded-xl border border-[#E9DDD2] px-4 py-3">
                        <label for="hero-search" class="block text-xs uppercase tracking-wider font-bold text-[#5C493D]">
                            Nama Kamar atau Fasilitas
                        </label>

                        <input id="hero-search"
                            name="search"
                            type="text"
                            value="{{ request('search') }}"
                            placeholder="Contoh: AC, WiFi, kamar mandi"
                            class="jl-filter w-full mt-1 bg-transparent text-sm font-semibold placeholder:text-[#5C493D]/70 min-h-[36px]">
                    </div>

                    <button type="submit"
                        class="jl-button min-h-[48px] px-6 rounded-xl bg-[#3B2314] text-[#FFF8F1] font-bold text-sm hover:bg-[#5A3524] flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass mr-2 text-[#C9A45C]"></i>
                        Cari Kamar
                    </button>

                </div>

                <div class="flex flex-wrap items-center gap-2 mt-4 px-1">
                    <span class="text-xs font-semibold text-[#5C493D] mr-1">
                        Pencarian cepat:
                    </span>

                    @foreach(['AC', 'WiFi', 'Kamar Mandi', 'Lemari', 'Kasur'] as $tag)
                        <button type="button"
                            data-search-tag="{{ $tag }}"
                            class="jl-button min-h-[40px] px-3.5 py-1.5 rounded-full border border-[#E9DDD2] text-xs font-semibold text-[#3B2314] hover:border-[#C9A45C] hover:bg-[#D99AA8]/20">
                            {{ $tag }}
                        </button>
                    @endforeach
                </div>

            </form>

        </section>


        {{-- =====================================================
             ABOUT & COLLAGE GALLERY + VIDEO TOUR
        ====================================================== --}}
        <section id="tentang"
            class="scroll-mt-24 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-16 sm:py-20 jl-reveal">

            <div class="grid lg:grid-cols-[1fr_.95fr] gap-10 lg:gap-14 items-center">

                <div class="space-y-4">
                    <div class="jl-about-gallery" @if($hasMultiplePropertyImages) data-prop-slider data-interval="5200" @endif>

                        @foreach($propertyImages as $idx => $imgUrl)
                            <img
                                src="{{ $imgUrl }}"
                                alt="{{ $propertyTitle }} - Foto Hunian {{ $idx + 1 }}"
                                onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                loading="lazy"
                                class="jl-prop-slide {{ $idx === 0 ? 'is-active' : '' }}">
                        @endforeach

                        @if($hasMultiplePropertyImages)
                            <button type="button" class="jl-slider-btn jl-slider-btn-prev" data-slider-prev aria-label="Foto hunian sebelumnya">
                                <i class="fa-solid fa-chevron-left"></i>
                            </button>
                            <button type="button" class="jl-slider-btn jl-slider-btn-next" data-slider-next aria-label="Foto hunian berikutnya">
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>

                            <div class="jl-slider-controls top-3.5 right-3.5">
                                @if($propertyImages->count() <= 5)
                                    <div class="jl-slider-dots">
                                        @foreach($propertyImages as $idx => $imgUrl)
                                            <button type="button"
                                                class="jl-slider-dot {{ $idx === 0 ? 'is-active' : '' }}"
                                                data-slider-dot="{{ $idx }}"
                                                aria-label="Lihat foto hunian {{ $idx + 1 }}"></button>
                                        @endforeach
                                    </div>
                                @else
                                    <i class="fa-regular fa-images text-[10px] text-[#C9A45C]"></i>
                                @endif
                                <span class="jl-slider-counter" data-slider-counter>1 / {{ $propertyImages->count() }}</span>
                            </div>
                        @endif

                        <div class="absolute bottom-4 left-4 right-4 z-20 bg-[#FFFCF8]/95 backdrop-blur-sm rounded-xl p-4 border border-[#E9DDD2]">
                            <p class="text-xs uppercase tracking-[.16em] text-[#8A6520] font-bold">
                                Lokasi Hunian
                            </p>
                            <p class="text-sm font-bold text-[#3B2314] mt-1">
                                {{ $propertyAddress }}
                            </p>
                        </div>

                    </div>

                    @if($aboutCollageImages->count() >= 2)
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($aboutCollageImages as $cIdx => $collageUrl)
                                <div class="aspect-[4/3] rounded-2xl overflow-hidden border border-[#E9DDD2] bg-[#EAE0D5]">
                                    <img
                                        src="{{ $collageUrl }}"
                                        alt="Suasana {{ $propertyTitle }} - Foto {{ $cIdx + 1 }}"
                                        onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                        loading="lazy"
                                        class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div>

                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Tentang {{ $propertyTitle }}
                    </div>

                    <h2 class="jl-serif jl-section-title text-3xl sm:text-5xl mt-4">
                        Lebih dari Sekadar
                        <span class="text-[#8A6520] italic">Tempat Tinggal.</span>
                    </h2>

                    @if($propertyDescriptionHtml)
                        <div class="mt-6 text-[15px] sm:text-base leading-8 text-[#5C493D] space-y-4">
                            {!! $propertyDescriptionHtml !!}
                        </div>
                    @else
                        <p class="mt-6 text-[15px] sm:text-base leading-8 text-[#5C493D]">
                            {{ $propertyTitle }} merupakan hunian kos khusus putri yang menghadirkan lingkungan nyaman, privat, dan mendukung aktivitas sehari-hari.
                        </p>

                        <p class="mt-4 text-[15px] sm:text-base leading-8 text-[#5C493D]">
                            Dengan pilihan kamar dan fasilitas yang tertata, setiap penghuni dapat beristirahat dan berkegiatan dengan lebih tenang.
                        </p>
                    @endif

                    <div class="mt-6 p-4 rounded-xl bg-[#D99AA8]/15 border-l-4 border-[#D99AA8]">
                        <p class="text-sm font-semibold text-[#3B2314] leading-7">
                            <i class="fa-solid fa-location-dot text-[#8A6520] mr-2"></i>
                            {{ $propertyTitle }} &mdash; {{ $propertyAddress }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3 mt-7">
                        <a href="{{ $mapsUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="jl-button min-h-[44px] inline-flex justify-center items-center gap-2 px-5 py-3 rounded-xl border border-[#3B2314] text-[#3B2314] text-sm font-bold hover:bg-[#3B2314] hover:text-[#FFF8F1]">
                            <i class="fa-solid fa-map-location-dot"></i>
                            Lihat Peta Lokasi
                        </a>
                    </div>

                </div>

            </div>

            @if($property && $property->has_video && $property->video_embed)
                <div class="mt-12">
                    @include('frontend.partials._video_player', [
                        'videoEmbed' => $property->video_embed,
                        'poster'     => $heroImage,
                        'eyebrow'    => 'Video Tour Hunian',
                        'heading'    => 'Tur Video ' . $propertyTitle,
                        'subtitle'   => 'Lihat suasana asli bangunan, area bersama, dan lingkungan ' . $propertyTitle . '.',
                    ])
                </div>
            @endif

        </section>


        {{-- =====================================================
             WHY CHOOSE US (MERGED — 4 SPECIFIC POINTS)
        ====================================================== --}}
        <section class="bg-[#FFFCF8] border-y border-[#E9DDD2] py-16 sm:py-20">

            <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 jl-reveal">

                <div class="max-w-2xl">
                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Keunggulan Hunian
                    </div>

                    <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                        Kenapa Memilih
                        <span class="text-[#8A6520]">Jumala Living?</span>
                    </h2>

                    <p class="text-[15px] leading-7 text-[#5C493D] mt-4">
                        Empat hal utama yang memastikan masa tinggalmu tetap aman, jelas, dan nyaman setiap hari.
                    </p>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10">

                    @foreach([
                        ['fa-female', 'Eksklusif Khusus Putri', 'Lingkungan hunian khusus perempuan sehingga privasi dan ketenangan sehari-hari lebih terjaga.'],
                        ['fa-map-location-dot', 'Lokasi Lowokwaru, Malang', 'Berada di ' . $propertyAddress . ', kawasan hunian pelajar & mahasiswi di Kecamatan Lowokwaru.'],
                        ['fa-door-open', 'Kamar & Tarif Transparan', 'Setiap unit menampilkan foto, ukuran, daftar fasilitas, dan rincian tarif resmi secara terbuka.'],
                        ['fa-calendar-check', 'Reservasi Online Terverifikasi', 'Pilih kamar, tentukan tanggal check-in, unggah bukti pembayaran, dan terima e-ticket PDF resmi.']
                    ] as $feature)

                        <article class="jl-card bg-[#FFF8F1] border border-[#E9DDD2] rounded-2xl p-6 h-full flex flex-col">
                            <div class="w-12 h-12 rounded-xl bg-[#C9A45C]/15 flex items-center justify-center shrink-0">
                                <i class="fa-solid {{ $feature[0] }} text-[#8A6520] text-xl"></i>
                            </div>

                            <h3 class="jl-serif text-xl font-semibold text-[#3B2314] mt-5">
                                {{ $feature[1] }}
                            </h3>

                            <p class="text-sm leading-7 text-[#5C493D] mt-3">
                                {{ $feature[2] }}
                            </p>
                        </article>

                    @endforeach

                </div>

            </div>

        </section>


        {{-- =====================================================
             ROOM COLLECTION
        ====================================================== --}}
        <section id="pilihan-kamar"
            class="scroll-mt-24 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-16 sm:py-20 jl-reveal">

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">

                <div>
                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Pilihan Kamar
                    </div>

                    <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                        Temukan Ruangan
                        <span class="text-[#8A6520] italic">yang Tepat Untukmu.</span>
                    </h2>

                    <p class="text-[15px] text-[#5C493D] mt-3">
                        Pilih kamar sesuai kebutuhan dan kenyamananmu.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row flex-wrap gap-3">
                    <label for="availability-filter" class="sr-only">Filter ketersediaan</label>
                    <select id="availability-filter"
                        class="jl-filter min-h-[44px] rounded-xl border border-[#E9DDD2] bg-[#FFFCF8] px-4 py-2.5 text-sm font-semibold text-[#3B2314]">
                        <option value="semua">Semua Status</option>
                        <option value="kosong">Kosong</option>
                        <option value="pending">Pending</option>
                        <option value="terisi">Terisi</option>
                    </select>

                    <label for="room-sort" class="sr-only">Urutkan kamar</label>
                    <select id="room-sort"
                        class="jl-filter min-h-[44px] rounded-xl border border-[#E9DDD2] bg-[#FFFCF8] px-4 py-2.5 text-sm font-semibold text-[#3B2314]">
                        <option value="default">Urutan Default</option>
                        <option value="price-asc">Harga Terendah</option>
                        <option value="price-desc">Harga Tertinggi</option>
                    </select>
                </div>

            </div>

            @if($kamarList->count() > 0)

                <div id="room-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

                    @foreach($kamarList as $kamar)

                        @php
                            $firstImage = $kamar->productKamarImageKosan?->first();
                            $propertyImage = $kamar->productKosan?->productImageKosan?->first();
                            $roomImagePath = trim((string) ($firstImage?->image ?? $propertyImage?->image ?? ''));
                            $roomImage = $roomImagePath !== ''
                                ? asset('storage/' . $roomImagePath)
                                : $fallbackLogoUrl;

                            $monthly = $kamar->priceKamar->first(
                                fn($price) => strtolower((string) ($price->kategori ?? '')) === 'bulan'
                            );

                            $monthlyPrice = $monthly ? (float) ($monthly->price ?? 0) : null;

                            $discount = $monthly && (float) $monthly->discount > 0
                                ? (float) $monthly->discount
                                : (float) ($kamar->cumulative_discount ?? 0);

                            $finalPrice = $monthlyPrice;

                            if ($monthlyPrice && $discount > 0) {
                                $finalPrice = $discount <= 100
                                    ? max(0, round($monthlyPrice - ($monthlyPrice * $discount / 100)))
                                    : max(0, round($monthlyPrice - $discount));
                            }

                            $status = in_array(
                                $kamar->room_status ?? 'kosong',
                                ['kosong', 'pending', 'terisi']
                            )
                                ? ($kamar->room_status ?? 'kosong')
                                : 'kosong';

                            $isOccupiedRoom = $status === 'terisi';

                            $facilitiesRaw = array_filter(
                                array_map('trim', explode(',', (string) ($kamar->fasilitas ?? '')))
                            );
                            $propertyFacilitiesRoom = array_filter(
                                array_map('trim', explode(',', (string) ($kamar->productKosan?->fasilitas ?? '')))
                            );
                            $mergedFacilities = array_values(array_unique(array_merge($facilitiesRaw, $propertyFacilitiesRoom)));
                            $facilities = array_slice($mergedFacilities, 0, 4);
                            $extraFacilityCount = max(0, count($mergedFacilities) - 4);
                        @endphp

                        <article class="room-card jl-card h-full bg-[#FFFCF8] border {{ $isOccupiedRoom ? 'border-[#E2D6CB] opacity-95' : 'border-[#E9DDD2]' }} rounded-2xl overflow-hidden flex flex-col"
                            data-status="{{ $status }}"
                            data-price="{{ $finalPrice ?: ($monthlyPrice ?: 0) }}">

                            {{-- ROOM IMAGE --}}
                            <div class="jl-room-image relative h-52 sm:h-56 bg-[#E9DDD2] overflow-hidden shrink-0">

                                <img
                                    src="{{ $roomImage }}"
                                    alt="Foto {{ $kamar->room ?? 'Kamar Jumala Living' }}"
                                    onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                    loading="lazy"
                                    class="w-full h-full object-cover {{ $isOccupiedRoom ? 'grayscale-[35%] opacity-90' : '' }}">

                                @if($status === 'kosong')
                                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 bg-[#ECFDF5] text-[#065F46] rounded-full px-3.5 py-1.5 text-xs font-semibold border border-[#A7F3D0] shadow-sm">
                                        <span class="inline-block w-2 h-2 rounded-full bg-[#10B981]"></span>
                                        Kosong
                                    </span>
                                @elseif($status === 'pending')
                                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 bg-[#FFFBEB] text-[#92400E] rounded-full px-3.5 py-1.5 text-xs font-semibold border border-[#FDE68A] shadow-sm">
                                        <span class="inline-block w-2 h-2 rounded-full bg-[#F59E0B]"></span>
                                        Pending
                                    </span>
                                @else
                                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 bg-[#FEF2F2] text-[#991B1B] rounded-full px-3.5 py-1.5 text-xs font-semibold border border-[#FECACA] shadow-sm">
                                        <span class="inline-block w-2 h-2 rounded-full bg-[#EF4444]"></span>
                                        Terisi
                                    </span>
                                @endif

                            </div>

                            {{-- ROOM CONTENT --}}
                            <div class="p-5 flex-1 flex flex-col">

                                <h3 class="jl-serif text-xl font-semibold text-[#3B2314]">
                                    {{ $kamar->room ?? 'Kamar' }}
                                </h3>

                                {{-- OPTIONAL COMPACT ROOM SPECS (REAL DATA ONLY) --}}
                                @if(!empty($kamar->luas_kamar) || !empty($kamar->lantai) || !empty($kamar->tipe_kamar))
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-2 text-xs font-medium text-[#5C493D]">
                                        @if(!empty($kamar->luas_kamar))
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-ruler-combined text-[#8A6520]"></i>
                                                {{ $kamar->luas_kamar }}
                                            </span>
                                        @endif
                                        @if(!empty($kamar->lantai))
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-layer-group text-[#8A6520]"></i>
                                                {{ $kamar->lantai }}
                                            </span>
                                        @endif
                                        @if(!empty($kamar->tipe_kamar))
                                            <span class="inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-user text-[#8A6520]"></i>
                                                {{ $kamar->tipe_kamar }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                {{-- FACILITIES (MAX 4 +N) --}}
                                <div class="flex flex-wrap gap-1.5 mt-4 min-h-[3.5rem] content-start">

                                    @forelse($facilities as $facility)
                                        @php
                                            $icon = $getFacilityIcon($facility);
                                        @endphp
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#FFF8F1] border border-[#E9DDD2] text-xs font-medium text-[#5C493D]">
                                            <i class="fa-solid {{ $icon }} text-[#8A6520]"></i>
                                            {{ $facility }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-[#5C493D]">
                                            Fasilitas belum ditampilkan
                                        </span>
                                    @endforelse

                                    @if($extraFacilityCount > 0)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F5EDE4] border border-[#E9DDD2] text-xs font-semibold text-[#3B2314]">
                                            +{{ $extraFacilityCount }}
                                        </span>
                                    @endif

                                </div>

                                {{-- FIXED-HEIGHT PRICE BLOCK FOR ALIGNED CARDS --}}
                                <div class="mt-auto pt-5">
                                    <div class="min-h-[86px] flex flex-col justify-end">
                                        @if($monthlyPrice)
                                            <div class="min-h-[26px] flex items-center gap-2">
                                                @if($discount > 0)
                                                    <span class="text-xs line-through text-[#5C493D] font-medium">
                                                        Rp {{ number_format($monthlyPrice, 0, ',', '.') }}
                                                    </span>

                                                    <span class="text-xs font-bold text-[#FFF8F1] bg-[#3B2314] px-2.5 py-0.5 rounded-full">
                                                        {{ $discount <= 100 ? '-' . round($discount) . '%' : 'Hemat Rp ' . number_format($discount, 0, ',', '.') }}
                                                    </span>
                                                @endif
                                            </div>

                                            <p class="text-xl font-bold text-[#3B2314] mt-1">
                                                Rp {{ number_format($finalPrice, 0, ',', '.') }}
                                                <span class="text-xs font-medium text-[#5C493D]">/ bulan</span>
                                            </p>

                                            <p class="text-xs text-[#5C493D] font-medium mt-1">
                                                {{ $ppnRate > 0 ? 'Belum termasuk PPN ' . $ppnLabel . '%' : 'Harga all-in (bebas PPN)' }}
                                            </p>
                                        @elseif($kamar->priceKamar->isNotEmpty())
                                            @php
                                                $alternate = $kamar->priceKamar->first();
                                            @endphp
                                            @if($alternate)
                                                <p class="text-lg font-bold text-[#3B2314]">
                                                    Rp {{ number_format((float) ($alternate->price ?? 0), 0, ',', '.') }}
                                                    <span class="text-xs font-medium text-[#5C493D]">
                                                        / {{ strtolower((string) ($alternate->kategori ?? '')) }}
                                                    </span>
                                                </p>
                                                <p class="text-xs text-[#5C493D] font-medium mt-1">
                                                    {{ $ppnRate > 0 ? 'Belum termasuk PPN ' . $ppnLabel . '%' : 'Harga all-in (bebas PPN)' }}
                                                </p>
                                            @else
                                                <p class="text-sm font-bold text-[#5C493D]">
                                                    Hubungi untuk mengetahui harga
                                                </p>
                                            @endif
                                        @else
                                            <p class="text-sm font-bold text-[#5C493D]">
                                                Hubungi untuk mengetahui harga
                                            </p>
                                        @endif
                                    </div>

                                    {{-- BUTTONS --}}
                                    <div class="grid grid-cols-2 gap-2.5 mt-4">
                                        <a href="{{ route('kamar.detail', $kamar->id) }}"
                                            class="jl-button min-h-[44px] flex items-center justify-center text-center px-3 py-2.5 rounded-xl border border-[#D8C7B8] text-xs font-bold text-[#3B2314] hover:border-[#C9A45C] hover:bg-[#C9A45C]/15">
                                            Detail
                                        </a>

                                        <a href="{{ route('form.booking.kamar', $kamar->id) }}"
                                            class="jl-button min-h-[44px] flex items-center justify-center text-center px-3 py-2.5 rounded-xl text-xs font-bold {{ $isOccupiedRoom ? 'border border-[#3B2314] text-[#3B2314] bg-transparent hover:bg-[#3B2314] hover:text-[#FFF8F1]' : 'bg-[#3B2314] text-[#FFF8F1] hover:bg-[#C9A45C] hover:text-[#3B2314]' }}">
                                            @if($status === 'terisi')
                                                Daftar Tunggu
                                            @elseif($status === 'pending')
                                                Booking Berikutnya
                                            @else
                                                Pesan
                                            @endif
                                        </a>
                                    </div>

                                </div>

                            </div>

                        </article>

                    @endforeach

                    @if($kamarList->count() % 3 !== 0)
                        <aside id="room-helper-slot" class="h-full bg-[#FFFCF8] border border-dashed border-[#C9A45C] rounded-2xl p-6 flex flex-col justify-center items-center text-center">
                            <div class="w-12 h-12 rounded-2xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center text-lg mb-4">
                                <i class="fa-brands fa-whatsapp"></i>
                            </div>
                            <h3 class="jl-serif text-xl font-semibold text-[#3B2314]">
                                Tidak menemukan yang cocok?
                            </h3>
                            <p class="text-sm text-[#5C493D] mt-2 leading-7 max-w-xs">
                                Tanyakan ketersediaan jadwal masuk mendatang atau konsultasikan pilihan kamar bersama pengelola.
                            </p>
                            <a href="{{ $waUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="jl-button jl-wa-primary min-h-[44px] mt-5 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-xs font-bold">
                                <i class="fa-brands fa-whatsapp text-sm text-[#C9A45C]"></i>
                                Tanya via WhatsApp
                            </a>
                        </aside>
                    @endif

                </div>

                {{-- EMPTY FILTER --}}
                <div id="room-empty"
                    class="hidden rounded-2xl border border-[#E9DDD2] bg-[#FFFCF8] p-10 text-center">

                    <i class="fa-solid fa-bed text-3xl text-[#8A6520]"></i>

                    <h3 class="jl-serif text-xl mt-4">
                        Tidak Ada Kamar Sesuai Filter
                    </h3>

                    <p class="text-sm text-[#5C493D] mt-2">
                        Silakan pilih status atau urutan lain.
                    </p>

                    <button type="button"
                        id="btn-reset-room-filter"
                        class="jl-button min-h-[44px] mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#3B2314] text-[#FFF8F1] text-xs font-bold hover:bg-[#C9A45C] hover:text-[#3B2314]">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset Filter
                    </button>

                </div>

            @else

                @php
                    $hasSearchOrPriceFilter = request()->filled('search') || request()->filled('price_range');
                @endphp

                <div class="rounded-2xl border border-[#E9DDD2] bg-[#FFFCF8] p-10 text-center">

                    <i class="fa-solid {{ $hasSearchOrPriceFilter ? 'fa-magnifying-glass' : 'fa-bed' }} text-3xl text-[#8A6520]"></i>

                    <h3 class="jl-serif text-xl mt-4">
                        {{ $hasSearchOrPriceFilter ? 'Tidak Ada Kamar Sesuai Pencarian' : 'Belum Ada Kamar Tersedia' }}
                    </h3>

                    <p class="text-sm text-[#5C493D] mt-2">
                        {{ $hasSearchOrPriceFilter
                            ? 'Coba ubah kata kunci atau rentang harga sewa Anda, atau tampilkan semua unit kamar kembali.'
                            : 'Data kamar sedang diperbarui. Silakan hubungi admin untuk informasi terkini.' }}
                    </p>

                    @if($hasSearchOrPriceFilter)
                        <a href="{{ route('home') }}#pilihan-kamar"
                            class="jl-button min-h-[44px] mt-5 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#3B2314] text-[#FFF8F1] text-xs font-bold hover:bg-[#C9A45C] hover:text-[#3B2314]">
                            <i class="fa-solid fa-rotate-left"></i>
                            Reset Filter
                        </a>
                    @endif

                </div>

            @endif

        </section>


        {{-- =====================================================
             FACILITIES (HIGHLIGHT CARDS + BALANCED 2 COLUMNS)
        ====================================================== --}}
        @if($roomFacilities->count() > 0 || $propertyFacilities->count() > 0)
            @php
                $allFacilitiesUnique = $roomFacilities->merge($propertyFacilities)->unique()->values();
                $priorityKeywords = ['ac', 'wifi', 'mandi', 'water heater', 'cctv', 'parkir'];
                $highlightFacilities = $allFacilitiesUnique->filter(function ($item) use ($priorityKeywords) {
                    $lower = strtolower($item);
                    foreach ($priorityKeywords as $kw) {
                        if (str_contains($lower, $kw)) return true;
                    }
                    return false;
                })->take(6)->values();

                if ($highlightFacilities->isEmpty()) {
                    $highlightFacilities = $allFacilitiesUnique->take(4)->values();
                }

                $highlightLower = $highlightFacilities->map(fn ($f) => strtolower($f));
                $remainingRoomFacilities = $roomFacilities->reject(fn ($f) => $highlightLower->contains(strtolower($f)))->values();
                $remainingPropertyFacilities = $propertyFacilities->reject(fn ($f) => $highlightLower->contains(strtolower($f)))->values();
            @endphp

            <section id="fasilitas" class="scroll-mt-24 border-y border-[#E9DDD2] bg-[#FFFCF8] py-16 sm:py-20 jl-reveal">

                <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">

                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Fasilitas Hunian
                    </div>

                    <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                        Fasilitas untuk
                        <span class="text-[#8A6520] italic">Kenyamananmu.</span>
                    </h2>

                    @if($highlightFacilities->isNotEmpty())
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mt-10">
                            @foreach($highlightFacilities as $facility)
                                @php $icon = $getFacilityIcon($facility); @endphp
                                <div class="jl-card rounded-2xl border border-[#E9DDD2] bg-[#FFF8F1] p-5 flex flex-col items-start gap-3 h-full">
                                    <div class="w-11 h-11 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center text-lg">
                                        <i class="fa-solid {{ $icon }}"></i>
                                    </div>
                                    <span class="text-sm font-bold text-[#3B2314] leading-snug">
                                        {{ $facility }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($remainingRoomFacilities->isNotEmpty() || $remainingPropertyFacilities->isNotEmpty())
                        <div class="grid lg:grid-cols-2 gap-6 mt-8 items-stretch">

                            @if($remainingRoomFacilities->isNotEmpty())
                                <div class="bg-[#FFF8F1] border border-[#E9DDD2] rounded-2xl p-6 flex flex-col h-full">
                                    <h3 class="text-sm font-bold text-[#3B2314] mb-4 flex items-center gap-2">
                                        <i class="fa-solid fa-bed text-[#8A6520]"></i>
                                        Kelengkapan Kamar Lainnya
                                    </h3>

                                    <ul class="grid sm:grid-cols-2 gap-3 text-sm text-[#3B2314]">
                                        @foreach($remainingRoomFacilities as $facility)
                                            @php $icon = $getFacilityIcon($facility); @endphp
                                            <li class="flex items-center gap-2.5">
                                                <i class="fa-solid {{ $icon }} text-[#8A6520] w-4 text-center shrink-0"></i>
                                                <span>{{ $facility }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if($remainingPropertyFacilities->isNotEmpty())
                                <div class="bg-[#FFF8F1] border border-[#E9DDD2] rounded-2xl p-6 flex flex-col h-full">
                                    <h3 class="text-sm font-bold text-[#3B2314] mb-4 flex items-center gap-2">
                                        <i class="fa-solid fa-house text-[#8A6520]"></i>
                                        Fasilitas Bersama Lainnya
                                    </h3>

                                    <ul class="grid sm:grid-cols-2 gap-3 text-sm text-[#3B2314]">
                                        @foreach($remainingPropertyFacilities as $facility)
                                            @php $icon = $getFacilityIcon($facility); @endphp
                                            <li class="flex items-center gap-2.5">
                                                <i class="fa-solid {{ $icon }} text-[#8A6520] w-4 text-center shrink-0"></i>
                                                <span>{{ $facility }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                        </div>
                    @endif

                </div>

            </section>

        @endif


        {{-- =====================================================
             BOOKING PROCESS
        ====================================================== --}}
        <section class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-16 sm:py-20 jl-reveal">

            <div class="text-center max-w-2xl mx-auto">
                <div class="flex items-center justify-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                    <span class="jl-accent-line"></span>
                    Cara Booking
                    <span class="jl-accent-line"></span>
                </div>

                <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                    Tiga Langkah Menuju
                    <span class="text-[#8A6520] italic">Hunian Baru.</span>
                </h2>

                <p class="text-[15px] leading-7 text-[#5C493D] mt-4">
                    Proses reservasi yang praktis untuk memulai pengalaman tinggal bersama {{ $propertyTitle }}.
                </p>
            </div>

            <div class="grid md:grid-cols-3 gap-6 mt-10">

                @foreach([
                    ['01', 'Pilih Kamar', 'Jelajahi pilihan kamar dan lihat fasilitas serta harga yang tersedia.', 'fa-door-open'],
                    ['02', 'Reservasi', 'Isi data pemesanan, pilih tanggal check-in, dan metode pembayaran yang tersedia.', 'fa-calendar-check'],
                    ['03', 'Konfirmasi & Check-in', 'Ikuti proses verifikasi admin dan gunakan e-ticket PDF saat serah terima kunci.', 'fa-key']
                ] as $step)

                    <article class="jl-card relative bg-[#FFFCF8] border border-[#E9DDD2] rounded-2xl p-7 overflow-hidden">
                        <div class="flex justify-between items-start">
                            <span class="jl-serif text-5xl text-[#8A6520]/65">
                                {{ $step[0] }}
                            </span>

                            <div class="w-12 h-12 rounded-xl bg-[#D99AA8]/25 flex items-center justify-center">
                                <i class="fa-solid {{ $step[3] }} text-[#3B2314] text-lg"></i>
                            </div>
                        </div>

                        <h3 class="jl-serif text-xl font-semibold text-[#3B2314] mt-6">
                            {{ $step[1] }}
                        </h3>

                        <p class="text-sm leading-7 text-[#5C493D] mt-3">
                            {{ $step[2] }}
                        </p>
                    </article>

                @endforeach

            </div>

        </section>


        {{-- =====================================================
             TESTIMONIALS (DYNAMIC: HIDDEN IF 0, COMPACT IF < 3, DARK GRID IF >= 3)
        ====================================================== --}}
        @if($testimonis->count() >= 3)
            <section class="bg-[#3B2314] text-[#FFF8F1] py-16 sm:py-20 jl-reveal">
                <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">
                    <div class="max-w-2xl">
                        <div class="flex items-center gap-3 text-[#DFC286] text-xs font-bold uppercase tracking-[.2em]">
                            <span class="jl-accent-line"></span>
                            Pengalaman Penghuni
                        </div>

                        <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                            Cerita dari
                            <span class="text-[#C9A45C] italic">Penghuni Kami.</span>
                        </h2>
                    </div>

                    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 mt-10">
                        @foreach($testimonis as $review)
                            @php
                                $rating = max(1, min(5, (int) ($review->rating ?? 5)));
                                $profileImage = trim((string) ($review->image_profile ?? ''));
                            @endphp

                            <article class="jl-card bg-[#FFF8F1] text-[#3B2314] border border-[#C9A45C]/30 rounded-2xl p-6 flex flex-col h-full">
                                <div class="text-[#B8862D] text-xs">
                                    @for($i = 0; $i < $rating; $i++)
                                        <i class="fa-solid fa-star"></i>
                                    @endfor
                                    @for($i = $rating; $i < 5; $i++)
                                        <i class="fa-regular fa-star"></i>
                                    @endfor
                                </div>

                                <p class="text-sm leading-7 text-[#5C493D] mt-4 flex-1">
                                    "{{ $review->review ?? '' }}"
                                </p>

                                <div class="flex items-center gap-3 mt-6 pt-4 border-t border-[#E9DDD2]">
                                    @if($profileImage !== '')
                                        <img
                                            src="{{ asset('storage/' . $profileImage) }}"
                                            alt="{{ $review->name ?? 'Penghuni ' . $propertyTitle }}"
                                            onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                            loading="lazy"
                                            class="w-11 h-11 rounded-full object-cover">
                                    @else
                                        <i class="fa-solid fa-circle-user text-3xl text-[#8A6520]"></i>
                                    @endif

                                    <div>
                                        <p class="text-sm font-bold text-[#3B2314]">
                                            {{ $review->name ?? 'Penghuni ' . $propertyTitle }}
                                        </p>
                                        <p class="text-xs text-[#5C493D] mt-0.5">
                                            {{ $review->created_at?->translatedFormat('d M Y') }}
                                        </p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @elseif($testimonis->isNotEmpty())
            <section class="bg-[#FFFCF8] border-y border-[#E9DDD2] py-12 sm:py-16 jl-reveal">
                <div class="max-w-5xl mx-auto px-5 sm:px-6 lg:px-8">
                    <div class="text-center max-w-xl mx-auto mb-8">
                        <div class="inline-flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                            <span class="jl-accent-line"></span>
                            Ulasan Penghuni
                            <span class="jl-accent-line"></span>
                        </div>
                        <h2 class="jl-serif jl-section-title text-2xl sm:text-3xl mt-3">
                            Kata Mereka Tentang {{ $propertyTitle }}
                        </h2>
                    </div>

                    <div class="grid {{ $testimonis->count() === 2 ? 'md:grid-cols-2' : 'max-w-xl mx-auto' }} gap-5">
                        @foreach($testimonis as $review)
                            @php
                                $rating = max(1, min(5, (int) ($review->rating ?? 5)));
                                $profileImage = trim((string) ($review->image_profile ?? ''));
                            @endphp

                            <article class="jl-card bg-[#FFF8F1] border border-[#E9DDD2] rounded-2xl p-6 flex flex-col justify-between">
                                <div>
                                    <div class="text-[#8A6520] text-xs">
                                        @for($i = 0; $i < $rating; $i++)
                                            <i class="fa-solid fa-star"></i>
                                        @endfor
                                        @for($i = $rating; $i < 5; $i++)
                                            <i class="fa-regular fa-star"></i>
                                        @endfor
                                    </div>
                                    <p class="text-sm leading-7 text-[#5C493D] mt-4">
                                        "{{ $review->review ?? '' }}"
                                    </p>
                                </div>

                                <div class="flex items-center gap-3 mt-5 pt-4 border-t border-[#E9DDD2]">
                                    @if($profileImage !== '')
                                        <img
                                            src="{{ asset('storage/' . $profileImage) }}"
                                            alt="{{ $review->name ?? 'Penghuni ' . $propertyTitle }}"
                                            onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                                            loading="lazy"
                                            class="w-11 h-11 rounded-full object-cover">
                                    @else
                                        <i class="fa-solid fa-circle-user text-3xl text-[#8A6520]"></i>
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-[#3B2314]">{{ $review->name ?? 'Penghuni ' . $propertyTitle }}</p>
                                        <p class="text-xs text-[#5C493D]">{{ $review->created_at?->translatedFormat('d M Y') }}</p>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif


        {{-- =====================================================
             FAQ ACCORDION
        ====================================================== --}}
        <section id="faq" class="scroll-mt-24 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 py-16 sm:py-20 jl-reveal">

            <div class="grid lg:grid-cols-[.8fr_1.2fr] gap-10 items-start">
                <div>
                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Tanya Jawab
                    </div>

                    <h2 class="jl-serif jl-section-title text-3xl sm:text-4xl mt-4">
                        Pertanyaan yang
                        <span class="text-[#8A6520] italic">Sering Diajukan.</span>
                    </h2>

                    <p class="text-[15px] leading-7 text-[#5C493D] mt-4">
                        Informasi ketentuan sewa di {{ $propertyTitle }}. Hubungi admin untuk detail aturan hunian terkini.
                    </p>
                </div>

                @php
                    $faqItems = [
                        [
                            'q' => 'Apakah ada aturan jam malam di ' . $propertyTitle . '?',
                            'a' => '[Placeholder kebijakan pengelola: silakan isi jam akses gerbang / aturan kepulangan penghuni atau konfirmasi langsung kepada pengelola.]',
                        ],
                        [
                            'q' => 'Bagaimana aturan menerima tamu atau kunjungan keluarga?',
                            'a' => '[Placeholder kebijakan pengelola: jelaskan apakah tamu diperbolehkan di area bersama, batas jam berkunjung, serta larangan tamu menginap sesuai ketentuan kos putri.]',
                        ],
                        [
                            'q' => 'Apakah diperlukan uang jaminan (deposit) saat check-in?',
                            'a' => '[Placeholder kebijakan pengelola: cantumkan nominal deposit keamanan jika berlaku serta syarat pengembaliannya saat masa sewa selesai.]',
                        ],
                        [
                            'q' => 'Berapa minimal durasi sewa kamar?',
                            'a' => 'Pilihan periode sewa mengikuti paket tarif resmi yang tercantum pada masing-masing kamar (bulanan atau tahunan). Untuk ketentuan khusus, silakan tanyakan kepada pengelola.',
                        ],
                        [
                            'q' => 'Bagaimana ketentuan biaya listrik dan air?',
                            'a' => '[Placeholder kebijakan pengelola: jelaskan apakah biaya listrik/air sudah termasuk sewa atau menggunakan token mandiri per kamar.]',
                        ],
                        [
                            'q' => 'Apakah tersedia layanan laundry dan area jemur?',
                            'a' => '[Placeholder kebijakan pengelola: jelaskan ketersediaan mesin cuci bersama, area jemur, atau layanan laundry berbayar di sekitar hunian.]',
                        ],
                        [
                            'q' => 'Bagaimana fasilitas parkir dan metode pembayaran sewa?',
                            'a' => 'Pembayaran sewa dapat dilakukan melalui metode transfer bank, QRIS, atau tunai di tempat sesuai opsi aktif di halaman reservasi. Untuk kapasitas parkir kendaraan, silakan konfirmasi kepada admin.',
                        ],
                    ];
                @endphp

                <div class="space-y-3">
                    @foreach($faqItems as $faq)
                        <details class="jl-faq-item bg-[#FFFCF8] border border-[#E9DDD2] rounded-2xl overflow-hidden">
                            <summary class="flex items-center justify-between gap-4 px-5 py-4 cursor-pointer text-sm sm:text-base font-bold text-[#3B2314] hover:bg-[#FFF8F1] min-h-[52px]">
                                <span>{{ $faq['q'] }}</span>
                                <i class="fa-solid fa-chevron-down jl-faq-chevron text-xs text-[#8A6520] transition-transform duration-200 shrink-0"></i>
                            </summary>
                            <div class="px-5 pb-4 pt-1 text-sm leading-7 text-[#5C493D] border-t border-[#E9DDD2]/70">
                                {{ $faq['a'] }}
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>

        </section>


        {{-- =====================================================
             LOCATION
        ====================================================== --}}
        <section id="lokasi"
            class="scroll-mt-24 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 pb-16 sm:pb-20 jl-reveal">

            <div class="grid lg:grid-cols-[.85fr_1.15fr] gap-6 items-stretch">

                <div class="bg-[#FFFCF8] border border-[#E9DDD2] rounded-2xl p-6 sm:p-8 flex flex-col justify-center">
                    <div class="flex items-center gap-3 text-[#8A6520] text-xs font-bold uppercase tracking-[.2em]">
                        <span class="jl-accent-line"></span>
                        Lokasi
                    </div>

                    <h2 class="jl-serif text-3xl font-semibold text-[#3B2314] mt-4">
                        {{ $propertyTitle }}
                    </h2>

                    <p class="text-[15px] leading-8 text-[#5C493D] mt-4">
                        {{ $propertyAddress }}
                    </p>

                    <div class="flex flex-wrap gap-3 mt-7">
                        <a href="{{ $mapsUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="jl-button min-h-[44px] inline-flex justify-center items-center gap-2 px-5 py-3 rounded-xl bg-[#3B2314] text-[#FFF8F1] text-sm font-bold hover:bg-[#C9A45C] hover:text-[#3B2314]">
                            <i class="fa-solid fa-map-location-dot text-[#C9A45C]"></i>
                            Buka di Google Maps
                        </a>
                    </div>
                </div>

                <div class="min-h-[360px] rounded-2xl overflow-hidden border border-[#E9DDD2] bg-[#E9DDD2]">
                    <iframe
                        title="Peta {{ $propertyTitle }}"
                        src="{{ $mapsEmbedUrl }}"
                        class="w-full h-full min-h-[360px]"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                </div>

            </div>

        </section>


        {{-- =====================================================
             FINAL CTA (PHOTO BACKDROP WITH GRADIENT OVERLAY)
        ====================================================== --}}
        <section class="pb-16 sm:pb-20">

            <div class="max-w-7xl mx-auto px-5 sm:px-6 lg:px-8">

                <div class="relative overflow-hidden rounded-[1.75rem] bg-[#3B2314] px-7 py-12 sm:px-12 sm:py-16 text-[#FFF8F1] border border-[#C9A45C]/35">

                    <div class="hidden md:block absolute inset-y-0 right-0 w-1/2 pointer-events-none">
                        <img
                            src="{{ $heroImage }}"
                            alt="Suasana {{ $propertyTitle }}"
                            onerror="this.onerror=null;this.src='{{ $fallbackLogoUrl }}';"
                            loading="lazy"
                            class="w-full h-full object-cover">
                    </div>

                    <div class="hidden md:block absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(90deg, #3B2314 0%, #3B2314 48%, rgba(59,35,20,0.72) 72%, rgba(59,35,20,0.35) 100%);"></div>

                    <div class="relative z-10 max-w-xl">
                        <div class="flex items-center gap-3 text-[#DFC286] text-xs font-bold uppercase tracking-[.2em]">
                            <span class="jl-accent-line"></span>
                            Mulai Perjalananmu
                        </div>

                        <h2 class="jl-serif text-3xl sm:text-5xl leading-tight mt-5">
                            Temukan Ruang Nyaman
                            <span class="text-[#C9A45C] italic">
                                untuk Cerita Barumu.
                            </span>
                        </h2>

                        <p class="text-[15px] leading-7 text-[#FFF8F1]/85 mt-5">
                            Mulai perjalanan tinggal yang lebih nyaman bersama {{ $propertyTitle }}.
                        </p>

                        <div class="flex flex-col sm:flex-row gap-3 mt-8">
                            <a href="#pilihan-kamar"
                                class="jl-button min-h-[48px] inline-flex justify-center items-center gap-2 px-6 py-3.5 rounded-xl bg-[#C9A45C] text-[#3B2314] text-sm font-bold hover:bg-[#DFC286]">
                                Lihat Pilihan Kamar
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>

                            <a href="{{ $waUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="jl-button jl-wa-outline min-h-[48px] inline-flex justify-center items-center gap-2 px-6 py-3.5 rounded-xl text-sm font-bold">
                                <i class="fa-brands fa-whatsapp text-[#C9A45C] text-base"></i>
                                Hubungi WhatsApp
                            </a>
                        </div>
                    </div>

                </div>

            </div>

        </section>

    </main>

    {{-- MOBILE FLOATING WHATSAPP CTA --}}
    <a href="{{ $waUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Konsultasi WhatsApp {{ $propertyTitle }}"
        class="fixed bottom-5 right-5 z-40 md:hidden w-14 h-14 rounded-full bg-[#3B2314] text-[#FFF8F1] border-2 border-[#C9A45C] shadow-xl flex items-center justify-center hover:bg-[#5A3524] transition-transform active:scale-95">
        <i class="fa-brands fa-whatsapp text-2xl text-[#C9A45C]"></i>
    </a>

    {{-- FOOTER --}}
    @include('frontend.footer')


    {{-- =====================================================
         JAVASCRIPT INTERACTION
    ====================================================== --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            /* ==========================================
               STICKY NAVBAR SHADOW
            ========================================== */

            const navbarWrapper = document.getElementById('jl-navbar-wrapper');

            function updateNavbar() {
                if (!navbarWrapper) return;
                navbarWrapper.classList.toggle('scrolled', window.scrollY > 20);
            }

            window.addEventListener('scroll', updateNavbar, { passive: true });
            updateNavbar();


            /* ==========================================
               QUICK SEARCH TAGS
            ========================================== */

            document.querySelectorAll('[data-search-tag]').forEach(button => {
                button.addEventListener('click', () => {
                    const input = document.getElementById('hero-search');
                    if (!input) return;
                    input.value = button.dataset.searchTag;
                    input.closest('form').submit();
                });
            });


            /* ==========================================
               REVEAL ANIMATION
            ========================================== */

            const revealElements = document.querySelectorAll('.jl-reveal');

            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver(entries => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('active');
                            revealObserver.unobserve(entry.target);
                        }
                    });
                }, {
                    threshold: 0.08,
                    rootMargin: '0px 0px -30px 0px'
                });

                revealElements.forEach(element => revealObserver.observe(element));
            } else {
                revealElements.forEach(element => element.classList.add('active'));
            }


            /* ==========================================
               ROOM FILTER AND SORT
            ========================================== */

            const availabilityFilter = document.getElementById('availability-filter');
            const roomSort = document.getElementById('room-sort');
            const roomGrid = document.getElementById('room-grid');
            const roomEmpty = document.getElementById('room-empty');
            const helperSlot = document.getElementById('room-helper-slot');

            if (roomGrid) {
                Array.from(roomGrid.querySelectorAll('.room-card')).forEach((card, idx) => {
                    card.dataset.originalIndex = String(idx);
                });
            }

            function updateRoomView() {
                if (!roomGrid) return;

                const cards = Array.from(roomGrid.querySelectorAll('.room-card'));
                const status = availabilityFilter?.value || 'semua';
                let visible = 0;

                cards.forEach(card => {
                    const show = status === 'semua' || card.dataset.status === status;
                    card.style.display = show ? 'flex' : 'none';
                    if (show) visible++;
                });

                const sortMode = roomSort?.value || 'default';
                const sortedCards = [...cards].sort((a, b) => {
                    if (sortMode === 'price-asc') {
                        return Number(a.dataset.price || 0) - Number(b.dataset.price || 0);
                    }
                    if (sortMode === 'price-desc') {
                        return Number(b.dataset.price || 0) - Number(a.dataset.price || 0);
                    }
                    return Number(a.dataset.originalIndex || 0) - Number(b.dataset.originalIndex || 0);
                });

                sortedCards.forEach(card => roomGrid.appendChild(card));

                if (helperSlot) {
                    const showHelper = visible > 0 && (visible % 3 !== 0);
                    helperSlot.style.display = showHelper ? 'flex' : 'none';
                    roomGrid.appendChild(helperSlot);
                }

                if (roomEmpty) {
                    roomEmpty.classList.toggle('hidden', visible !== 0);
                }
            }

            availabilityFilter?.addEventListener('change', updateRoomView);
            roomSort?.addEventListener('change', updateRoomView);

            document.getElementById('btn-reset-room-filter')?.addEventListener('click', () => {
                if (availabilityFilter) availabilityFilter.value = 'semua';
                if (roomSort) roomSort.value = 'default';
                updateRoomView();
            });


            /* ==========================================
               CLOSE FLASH MODALS
            ========================================== */

            const flashModals = [
                document.getElementById('flash-success-modal'),
                document.getElementById('flash-failed-modal')
            ];

            flashModals.forEach(modal => {
                if (!modal) return;
                modal.addEventListener('click', event => {
                    if (event.target === modal) modal.remove();
                });
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') {
                    flashModals.forEach(modal => modal?.remove());
                }
            });


            /* ==========================================
               PROPERTY PHOTO AUTO-SLIDER
            ========================================== */

            function initPropertySliders() {
                const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const sliders = document.querySelectorAll('[data-prop-slider]');

                sliders.forEach(slider => {
                    const slides = Array.from(slider.querySelectorAll('.jl-prop-slide'));
                    if (slides.length <= 1) return;

                    const dots = Array.from(slider.querySelectorAll('[data-slider-dot]'));
                    const counter = slider.querySelector('[data-slider-counter]');
                    const prevBtn = slider.querySelector('[data-slider-prev]');
                    const nextBtn = slider.querySelector('[data-slider-next]');
                    const intervalMs = Number(slider.dataset.interval) || 4500;

                    let current = 0;
                    let timer = null;
                    let paused = false;
                    let touchStartX = null;

                    function goTo(targetIndex) {
                        current = (targetIndex + slides.length) % slides.length;
                        slides.forEach((slide, idx) => {
                            slide.classList.toggle('is-active', idx === current);
                        });
                        dots.forEach((dot, idx) => {
                            dot.classList.toggle('is-active', idx === current);
                        });
                        if (counter) {
                            counter.textContent = `${current + 1} / ${slides.length}`;
                        }
                    }

                    function stopAuto() {
                        if (timer) {
                            clearInterval(timer);
                            timer = null;
                        }
                    }

                    function startAuto() {
                        stopAuto();
                        if (prefersReducedMotion || paused || document.hidden) return;
                        timer = setInterval(() => goTo(current + 1), intervalMs);
                    }

                    prevBtn?.addEventListener('click', () => {
                        goTo(current - 1);
                        startAuto();
                    });

                    nextBtn?.addEventListener('click', () => {
                        goTo(current + 1);
                        startAuto();
                    });

                    dots.forEach(dot => {
                        dot.addEventListener('click', () => {
                            const idx = Number(dot.dataset.sliderDot);
                            if (!Number.isNaN(idx)) {
                                goTo(idx);
                                startAuto();
                            }
                        });
                    });

                    slider.addEventListener('mouseenter', () => {
                        paused = true;
                        stopAuto();
                    });

                    slider.addEventListener('mouseleave', () => {
                        paused = false;
                        startAuto();
                    });

                    slider.addEventListener('focusin', () => {
                        paused = true;
                        stopAuto();
                    });

                    slider.addEventListener('focusout', () => {
                        paused = false;
                        startAuto();
                    });

                    slider.addEventListener('touchstart', event => {
                        if (event.touches.length === 1) {
                            touchStartX = event.touches[0].clientX;
                        }
                    }, { passive: true });

                    slider.addEventListener('touchend', event => {
                        if (touchStartX === null || !event.changedTouches.length) return;
                        const deltaX = event.changedTouches[0].clientX - touchStartX;
                        touchStartX = null;
                        if (Math.abs(deltaX) >= 40) {
                            goTo(deltaX < 0 ? current + 1 : current - 1);
                            startAuto();
                        }
                    }, { passive: true });

                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden) stopAuto();
                        else startAuto();
                    });

                    startAuto();
                });
            }

            initPropertySliders();


            /* ==========================================
               SMOOTH ANCHOR NAVIGATION
            ========================================== */

            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', function (event) {
                    const targetId = this.getAttribute('href');
                    if (!targetId || targetId === '#') return;
                    const target = document.querySelector(targetId);
                    if (!target) return;

                    event.preventDefault();
                    target.scrollIntoView({
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'start'
                    });
                });
            });

        });
    </script>

</body>
</html>
