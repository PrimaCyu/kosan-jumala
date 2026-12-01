@php
    $footerSocialLinks = collect($globalSosmed ?? [])
        ->filter(fn ($sm) => filled($sm->url ?? $sm->link ?? null))
        ->values();

    $footerProperty = $property
        ?? (isset($kosanList) ? collect($kosanList)->first() : null)
        ?? \Illuminate\Support\Facades\Cache::remember('home_kosan_list', 3600, fn () => \App\Models\ProductKosan::with(['productImageKosan', 'productKamarKosan.tamu'])->get())->first()
        ?? \App\Models\ProductKosan::jumala();

    $footerTitle = trim((string) ($footerProperty?->title ?? '')) ?: 'Jumala Living';
    $footerAddress = trim((string) ($footerProperty?->wilayah ?? '')) ?: 'Jl. Kenanga No. 3, Lowokwaru, Malang, Jawa Timur 65141';

    $sosmedIconMap = [
        'instagram' => 'fa-instagram',
        'ig'        => 'fa-instagram',
        'facebook'  => 'fa-facebook-f',
        'fb'        => 'fa-facebook-f',
        'twitter'   => 'fa-twitter',
        'x'         => 'fa-x-twitter',
        'youtube'   => 'fa-youtube',
        'tiktok'    => 'fa-tiktok',
        'linkedin'  => 'fa-linkedin-in',
        'whatsapp'  => 'fa-whatsapp',
        'wa'        => 'fa-whatsapp',
        'telegram'  => 'fa-telegram',
        'threads'   => 'fa-threads',
        'discord'   => 'fa-discord',
        'pinterest' => 'fa-pinterest',
    ];
@endphp

<footer class="jl-footer">

    <div class="jl-footer-container">

        {{-- MAIN FOOTER CONTENT (3 BALANCED COLUMNS) --}}
        <div class="jl-footer-main">

            {{-- COLUMN 1: BRAND IDENTITY & ALAMAT --}}
            <div class="jl-footer-col">
                <a
                    href="{{ url('/') }}"
                    aria-label="Beranda {{ $footerTitle }}"
                    class="jl-footer-brand"
                >
                    <div class="jl-footer-logo">
                        <img
                            src="{{ asset('logo.jpeg') }}"
                            alt="Logo {{ $footerTitle }}"
                            loading="lazy"
                        >
                    </div>

                    <div class="jl-footer-brand-info">
                        <span class="jl-footer-brand-name">
                            JUMALA <span>LIVING</span>
                        </span>

                        <span class="jl-footer-brand-subtitle">
                            PREMIUM FEMALE RESIDENCE
                        </span>
                    </div>
                </a>

                <p class="jl-footer-brand-description">
                    Hunian kos khusus putri &mdash; {{ $footerTitle }}. Nyaman, privat, dan tertata untuk aktivitas sehari-hari.
                </p>
                <p class="jl-footer-address">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <span>{{ $footerAddress }}</span>
                </p>
            </div>

            {{-- COLUMN 2: NAVIGASI LENGKAP --}}
            <div class="jl-footer-col">
                <span class="jl-footer-col-title">Navigasi</span>
                <nav class="jl-footer-nav" aria-label="Navigasi footer">
                    <a href="{{ url('/') }}">Beranda</a>
                    <a href="{{ url('/#tentang') }}">Tentang</a>
                    <a href="{{ url('/#pilihan-kamar') }}">Pilihan Kamar</a>
                    <a href="{{ url('/#fasilitas') }}">Fasilitas</a>
                    <a href="{{ url('/#lokasi') }}">Lokasi</a>
                </nav>
            </div>

            {{-- COLUMN 3: LOKASI & SOSIAL MEDIA --}}
            <div class="jl-footer-col jl-footer-social">
                <span class="jl-footer-col-title">Kunjungi &amp; Hubungi</span>
                <p class="jl-footer-brand-description" style="margin-top:0;">
                    Khusus penghuni perempuan · Lowokwaru, Malang
                </p>

                @if($footerSocialLinks->isNotEmpty())
                    <div class="jl-footer-social-list">
                        @foreach($footerSocialLinks as $sm)
                            @php
                                $title = (string) ($sm->title ?? $sm->name ?? $sm->platform ?? 'Situs web');
                                $titleLower = strtolower(trim($title));

                                $iconClass = 'fa-globe';
                                $iconPrefix = 'fa-solid';

                                foreach ($sosmedIconMap as $key => $icon) {
                                    if (str_contains($titleLower, $key)) {
                                        $iconClass = $icon;
                                        $iconPrefix = 'fa-brands';
                                        break;
                                    }
                                }
                            @endphp

                            <a
                                href="{{ $sm->url ?? $sm->link ?? '#' }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="{{ $title }}"
                                title="{{ $title }}"
                                class="jl-social-link"
                            >
                                <i class="{{ $iconPrefix }} {{ $iconClass }}"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

        </div>

        {{-- DIVIDER --}}
        <div class="jl-footer-divider">
            <span></span>
            <i class="fa-solid fa-star" aria-hidden="true"></i>
            <span></span>
        </div>

        {{-- COPYRIGHT --}}
        <div class="jl-footer-bottom">
            <p class="jl-footer-copyright">
                &copy; {{ date('Y') }}
                <span>{{ $footerTitle }}</span>.
                Seluruh hak cipta dilindungi.
            </p>

            <p class="jl-footer-made">
                Premium Female Residence &middot; Malang
            </p>
        </div>

    </div>

</footer>

<style>
    :root {
        --jl-footer-brown: #3B2314;
        --jl-footer-gold: #C9A45C;
        --jl-footer-gold-light: #DFC286;
        --jl-footer-ivory: #FFF8F1;
        --jl-footer-muted: #E3D5C8;
        --jl-footer-border: rgba(201,164,92,.25);
    }

    .jl-footer {
        position: relative;
        width: 100%;
        font-family: "DM Sans", "Plus Jakarta Sans", sans-serif;
        background: var(--jl-footer-brown);
        color: var(--jl-footer-ivory);
        border-top: 1px solid var(--jl-footer-border);
    }

    .jl-footer-container {
        max-width: 1280px;
        margin: 0 auto;
        padding: 40px 24px 24px;
    }

    .jl-footer-main {
        display: grid;
        grid-template-columns: 1.35fr .9fr 1fr;
        gap: 32px;
        align-items: start;
    }

    .jl-footer-col {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .jl-footer-col-title {
        color: var(--jl-footer-gold-light);
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .jl-footer-brand {
        display: inline-flex;
        align-items: center;
        gap: 14px;
        text-decoration: none;
    }

    .jl-footer-brand:focus-visible,
    .jl-footer-nav a:focus-visible,
    .jl-social-link:focus-visible {
        outline: 2px solid var(--jl-footer-gold);
        outline-offset: 2px;
        border-radius: 6px;
    }

    .jl-footer-logo {
        width: 54px;
        height: 54px;
        padding: 3px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
        background: var(--jl-footer-ivory);
        border: 1px solid var(--jl-footer-gold);
        border-radius: 12px;
    }

    .jl-footer-logo img {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover !important;
        border-radius: 9px;
    }

    .jl-footer-brand-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .jl-footer-brand-name {
        font-family: "Playfair Display", serif;
        font-size: 22px;
        font-weight: 700;
        letter-spacing: 1px;
        color: var(--jl-footer-ivory);
    }

    .jl-footer-brand-name span {
        color: var(--jl-footer-gold);
    }

    .jl-footer-brand-subtitle {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.5px;
        color: var(--jl-footer-gold-light);
    }

    .jl-footer-brand-description {
        margin: 4px 0 0;
        font-size: 14px;
        line-height: 1.65;
        color: var(--jl-footer-muted);
    }

    .jl-footer-address {
        margin: 2px 0 0;
        display: inline-flex;
        align-items: flex-start;
        gap: 8px;
        font-size: 13px;
        line-height: 1.6;
        color: var(--jl-footer-ivory);
    }

    .jl-footer-address i {
        color: var(--jl-footer-gold);
        margin-top: 4px;
        flex-shrink: 0;
    }

    .jl-footer-nav {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 16px;
    }

    .jl-footer-nav a {
        display: inline-flex;
        align-items: center;
        min-height: 36px;
        font-size: 14px;
        font-weight: 500;
        color: var(--jl-footer-muted);
        text-decoration: none;
        transition: color .2s ease;
    }

    .jl-footer-nav a:hover {
        color: var(--jl-footer-gold-light);
    }

    .jl-footer-social-list {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 4px;
    }

    .jl-social-link {
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--jl-footer-border);
        border-radius: 12px;
        background: rgba(255,248,241,.06);
        color: var(--jl-footer-gold-light);
        font-size: 16px;
        text-decoration: none;
        transition: all .2s ease;
    }

    .jl-social-link:hover {
        background: var(--jl-footer-gold);
        border-color: var(--jl-footer-gold);
        color: var(--jl-footer-brown);
        transform: translateY(-2px);
    }

    .jl-footer-divider {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin: 28px 0 18px;
    }

    .jl-footer-divider span {
        width: 64px;
        height: 1px;
        background: var(--jl-footer-border);
    }

    .jl-footer-divider i {
        color: var(--jl-footer-gold);
        font-size: 10px;
    }

    .jl-footer-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .jl-footer-copyright,
    .jl-footer-made {
        margin: 0;
        font-size: 13px;
        color: var(--jl-footer-muted);
    }

    .jl-footer-copyright span {
        color: var(--jl-footer-gold-light);
        font-weight: 700;
    }

    @media (max-width: 900px) {
        .jl-footer-main {
            grid-template-columns: 1fr 1fr;
        }
        .jl-footer-col:first-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 639.98px) {
        .jl-footer-container {
            padding: 32px 18px 22px;
        }
        .jl-footer-main {
            grid-template-columns: 1fr;
            gap: 24px;
        }
        .jl-footer-nav a {
            min-height: 44px;
        }
        .jl-footer-bottom {
            flex-direction: column;
            text-align: center;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .jl-footer *, .jl-footer *::before, .jl-footer *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
        }
    }
</style>
