<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reservasi Kamar - {{ $kamar->room ?? 'Kamar Kos' }} - Jumala Living</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="icon" href="{{ asset('logo.jpeg') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
  @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif

  <style>
    :root {
      --brown: #3B2314;
      --red: #D99AA8;
      --yellow: #C9A45C;
      --green: #C9A45C;
      --cream: #FFF8F1;
      --line: #E9DDD2;
    }

    body.jl-booking-page {
      background:
        radial-gradient(circle at 6% 8%, rgba(201,164,92,.13), transparent 24rem),
        radial-gradient(circle at 94% 48%, rgba(217,154,168,.08), transparent 26rem),
        var(--cream);
      font-family: 'Plus Jakarta Sans', 'DM Sans', sans-serif;
      color: #3B2314;
    }

    .jl-serif {
      font-family: 'Playfair Display', Georgia, serif;
    }

    .tabular-nums {
      font-variant-numeric: tabular-nums;
    }

    .reveal {
      opacity: 0;
      transform: translateY(18px);
      transition: opacity .55s ease, transform .55s cubic-bezier(.16,1,.3,1);
    }

    .reveal.active {
      opacity: 1;
      transform: translateY(0);
    }

    .booking-card {
      background: #FFFCF8;
      border: 1px solid #E9DDD2;
      box-shadow: 0 14px 40px rgba(59,35,20,.055);
      transition: box-shadow .25s ease, border-color .25s ease;
    }

    /* Main 2-column hospitality layout (beats utility col-span mismatch) */
    .jl-booking-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr);
      gap: 1.75rem;
      align-items: start;
    }

    @media (min-width: 1024px) {
      .jl-booking-grid {
        grid-template-columns: minmax(0, 1fr) 390px;
        gap: 2rem;
      }
    }

    @media (min-width: 1280px) {
      .jl-booking-grid {
        grid-template-columns: minmax(0, 1fr) 416px;
        gap: 2.5rem;
      }
    }

    /* Room preview image containment — overrides unlayered app.css img { height: auto } */
    .jl-room-preview-media {
      position: relative;
      width: 100%;
      height: 224px;
      overflow: hidden;
      background: #3B2314;
    }

    .jl-room-preview-media img {
      width: 100% !important;
      height: 100% !important;
      max-width: none;
      object-fit: cover !important;
      object-position: center !important;
      display: block;
      transition: transform .65s cubic-bezier(.16,1,.3,1);
    }

    .jl-room-preview-card:hover .jl-room-preview-media img {
      transform: scale(1.035);
    }

    /* Form inputs & validation states */
    .input-scl {
      min-height: 50px;
      border-width: 1.5px;
      border-color: #DFD1C3;
      background-color: #FFFCF8;
      font-size: 0.9375rem;
      color: #3B2314;
      transition: border-color .2s ease, box-shadow .2s ease, background-color .2s ease;
    }

    .input-scl::placeholder {
      color: #9E8C7E;
      font-weight: 400;
    }

    .input-scl:hover:not(:disabled):not([readonly]) {
      border-color: #C9A45C;
    }

    .input-scl:focus {
      background-color: #FFFFFF;
      border-color: #C9A45C !important;
      box-shadow: 0 0 0 4px rgba(201,164,92,.16);
      outline: none;
    }

    .input-scl.is-invalid {
      border-color: #C95B72 !important;
      background-color: #FFF9FA;
      box-shadow: 0 0 0 3px rgba(201,91,114,.14);
    }

    .input-scl.is-valid {
      border-color: #C9A45C;
    }

    .input-scl:disabled,
    .input-scl[readonly] {
      background-color: #F6EFE7;
      color: #5C4638;
      cursor: default;
    }

    /* Remove native number spinner arrows so +/- stepper buttons look crisp */
    .jl-num-input::-webkit-outer-spin-button,
    .jl-num-input::-webkit-inner-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
    .jl-num-input {
      -moz-appearance: textfield;
    }

    .payment-option {
      transition: transform .2s ease, border-color .2s ease, background-color .2s ease, box-shadow .2s ease;
    }

    .payment-option:hover {
      transform: translateY(-2px);
      border-color: #C9A45C;
    }

    .jl-booking-section {
      scroll-margin-top: 108px;
    }

    @media (max-width: 767.98px) {
      .jl-booking-section {
        scroll-margin-top: 90px;
      }
    }

    /* Mobile & Tablet bottom floating bar clearance */
    @media (max-width: 1023.98px) {
      body.jl-booking-page {
        padding-bottom: calc(5.75rem + env(safe-area-inset-bottom));
      }
    }

    #mobile-floating-bar {
      transition: transform .3s cubic-bezier(.16,1,.3,1), opacity .25s ease;
    }

    #mobile-floating-bar.is-hidden-bar {
      transform: translateY(115%);
      opacity: 0;
      pointer-events: none;
    }

    /* FLATPICKR LUXURY THEME */
    .flatpickr-calendar {
      background: #FFFCF8 !important;
      border-radius: 1.35rem !important;
      box-shadow: 0 24px 60px rgba(59,35,20,0.18) !important;
      border: 1px solid var(--line) !important;
      font-family: inherit !important;
      width: min(326px, calc(100vw - 20px)) !important;
      max-width: calc(100vw - 20px) !important;
      padding: 12px !important;
      box-sizing: border-box !important;
      z-index: 99999 !important;
    }

    .flatpickr-calendar::before,
    .flatpickr-calendar::after {
      border-bottom-color: #FFFCF8 !important;
    }

    .flatpickr-months {
      position: relative !important;
      align-items: center !important;
      padding: 4px 0 10px 0 !important;
      border-bottom: 1px solid #F3EAE0 !important;
    }

    .flatpickr-months .flatpickr-month {
      color: #3B2314 !important;
      height: 38px !important;
    }

    .flatpickr-current-month {
      font-size: 105% !important;
      font-weight: 800 !important;
      padding-top: 2px !important;
    }

    .flatpickr-current-month .cur-month,
    .flatpickr-current-month input.cur-year {
      font-weight: 800 !important;
      color: #3B2314 !important;
    }

    .flatpickr-months .flatpickr-prev-month,
    .flatpickr-months .flatpickr-next-month {
      position: absolute !important;
      top: 6px !important;
      width: 32px !important;
      height: 32px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      border-radius: 10px !important;
      background: #FFF8F1 !important;
      border: 1px solid #E9DDD2 !important;
      color: #3B2314 !important;
      transition: all 0.2s ease !important;
      cursor: pointer !important;
      z-index: 10 !important;
    }

    .flatpickr-months .flatpickr-prev-month { left: 6px !important; }
    .flatpickr-months .flatpickr-next-month { right: 6px !important; }

    .flatpickr-months .flatpickr-prev-month:hover,
    .flatpickr-months .flatpickr-next-month:hover {
      background: #3B2314 !important;
      color: #FFF8F1 !important;
      border-color: #3B2314 !important;
    }

    .flatpickr-months .flatpickr-prev-month svg,
    .flatpickr-months .flatpickr-next-month svg {
      width: 14px !important;
      height: 14px !important;
      fill: currentColor !important;
      stroke: currentColor !important;
      stroke-width: 1px !important;
    }

    .flatpickr-weekdays {
      margin-top: 6px !important;
      height: 30px !important;
    }

    span.flatpickr-weekday {
      color: #765C55 !important;
      font-weight: 700 !important;
      font-size: 11px !important;
      letter-spacing: 0.04em !important;
    }

    .flatpickr-innerContainer {
      width: 100% !important;
      justify-content: center !important;
      overflow: visible !important;
    }

    .flatpickr-rContainer,
    .flatpickr-days {
      width: 100% !important;
    }

    .dayContainer {
      width: 100% !important;
      min-width: 100% !important;
      max-width: 100% !important;
      display: grid !important;
      grid-template-columns: repeat(7, 1fr) !important;
      gap: 3px !important;
      padding: 4px 0 !important;
    }

    .flatpickr-day {
      width: auto !important;
      max-width: none !important;
      height: 38px !important;
      line-height: 36px !important;
      margin: 0 !important;
      border-radius: 10px !important;
      font-weight: 700 !important;
      font-size: 13px !important;
      color: #3B2314 !important;
      border: 1px solid transparent !important;
      transition: all 0.15s ease !important;
    }

    .flatpickr-day:hover {
      background: #FFF8F1 !important;
      border-color: #C9A45C !important;
      color: #3B2314 !important;
    }

    .flatpickr-day.selected,
    .flatpickr-day.selected:hover {
      background: #3B2314 !important;
      border-color: #C9A45C !important;
      color: #FFF8F1 !important;
      font-weight: 800 !important;
      box-shadow: 0 4px 12px rgba(59,35,20,0.28) !important;
    }

    .flatpickr-day.today {
      border-color: #C9A45C !important;
      background: #FFF8F1 !important;
      color: #3B2314 !important;
      font-weight: 800 !important;
    }

    .flatpickr-day.flatpickr-disabled,
    .flatpickr-day.flatpickr-disabled:hover {
      color: #D5C5B8 !important;
      background: #FAF3EB !important;
      cursor: not-allowed !important;
      border-color: transparent !important;
      opacity: 0.75 !important;
      text-decoration: line-through !important;
    }

    .flatpickr-day.prevMonthDay,
    .flatpickr-day.nextMonthDay {
      color: #D5C5B8 !important;
    }

    .shine {
      position: relative;
      overflow: hidden;
    }

    .shine::after {
      content: "";
      position: absolute;
      inset: 0;
      transform: translateX(-110%);
      background: linear-gradient(110deg, transparent 35%, rgba(255,252,248,.22), transparent 65%);
      transition: transform .7s ease;
      pointer-events: none;
    }

    .shine:hover::after {
      transform: translateX(110%);
    }

    @media (max-width: 360px) {
      .flatpickr-calendar {
        width: calc(100vw - 16px) !important;
        max-width: calc(100vw - 16px) !important;
        padding: 8px !important;
        border-radius: 1rem !important;
      }
      .flatpickr-day {
        height: 33px !important;
        line-height: 31px !important;
        font-size: 11px !important;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .reveal, .payment-option, .shine::after, .input-scl, .jl-room-preview-media img, #mobile-floating-bar {
        transition: none !important;
      }
    }
  </style>
</head>

<body class="jl-booking-page bg-[#FFF8F1] text-[#3B2314] antialiased overflow-x-clip min-h-screen flex flex-col justify-between">

  <!-- 1. BAR LOADING -->
  <div id="page-loader"
       class="fixed top-0 left-0 w-full h-1 bg-gradient-to-r from-[#3B2314] via-[#C9A45C] to-[#D99AA8] z-[10000] transition-all duration-500 ease-out">
  </div>

  <!-- TOAST FEEDBACK (INLINE / NON-INTRUSIVE) -->
  <div id="booking-toast"
       role="status"
       aria-live="polite"
       class="fixed top-24 right-4 z-[9998] hidden max-w-sm rounded-2xl border border-[#C9A45C]/50 bg-[#3B2314] text-[#FFF8F1] px-4 py-3 shadow-2xl items-center gap-3 text-xs sm:text-sm font-semibold">
    <i id="booking-toast-icon" class="fa-solid fa-circle-info text-[#C9A45C] text-base shrink-0"></i>
    <span id="booking-toast-text">Pesan</span>
  </div>

  <!-- 2. NAVBAR -->
  @include('frontend.navbar')

  <!-- MAIN CONTENT CONTAINER -->
  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-9 pb-14 lg:pb-20 flex-grow w-full">

    @php
      $namaKosan = $kamar->productKosan->title ?? 'Jumala Living';
      $wilayahKosan = trim((string) ($kamar->productKosan->wilayah ?? '')) ?: 'Jl. Kenanga No. 3, Lowokwaru, Malang';
      $bookedRanges = $bookedRanges ?? [];
      $latestBookedEnd = $latestBookedEnd ?? null;
      $isTodayBooked = $isTodayBooked ?? false;
      $firstAvailableDate = $firstAvailableDate ?? now()->format('Y-m-d');

      $monthlyPriceObj = $kamar->monthly_price;
      $yearlyPriceObj  = $kamar->yearly_price;
      $monthlyNetPrice = $monthlyPriceObj ? (float) $monthlyPriceObj->price : 0;
      $monthlyDisc = $monthlyPriceObj
          ? ((float) $monthlyPriceObj->discount > 0 ? (float) $monthlyPriceObj->discount : (float) ($kamar->cumulative_discount ?? 0))
          : 0;
      if ($monthlyNetPrice > 0 && $monthlyDisc > 0) {
          $monthlyNetPrice = $monthlyDisc <= 100
              ? max(0, round($monthlyNetPrice * (1 - $monthlyDisc / 100)))
              : max(0, $monthlyNetPrice - $monthlyDisc);
      }

      $yearlyNetPrice = $yearlyPriceObj ? (float) $yearlyPriceObj->price : 0;
      $yearlyDisc = $yearlyPriceObj ? (float) ($yearlyPriceObj->discount ?? 0) : 0;
      if ($yearlyNetPrice > 0 && $yearlyDisc > 0) {
          $yearlyNetPrice = $yearlyDisc <= 100
              ? max(0, round($yearlyNetPrice * (1 - $yearlyDisc / 100)))
              : max(0, $yearlyNetPrice - $yearlyDisc);
      }
    @endphp

    <!-- BREADCRUMB -->
    <nav class="reveal mb-6" aria-label="Breadcrumb">
      <div class="inline-flex flex-wrap items-center gap-2 bg-[#FFFCF8] border border-[#E9DDD2] rounded-full px-4 py-2 shadow-sm text-xs">
        <a href="{{ route('home') }}" class="font-semibold text-[#765C55] hover:text-[#3B2314] transition-colors">Beranda</a>
        <i class="fa-solid fa-chevron-right text-[#C9A45C] text-[9px]"></i>
        <a href="{{ route('kosan.index') }}" class="font-semibold text-[#765C55] hover:text-[#3B2314] transition-colors">{{ $namaKosan }}</a>
        <i class="fa-solid fa-chevron-right text-[#C9A45C] text-[9px]"></i>
        <a href="{{ route('kamar.detail', $kamar->id) }}" class="font-semibold text-[#765C55] hover:text-[#3B2314] transition-colors">{{ $kamar->room }}</a>
        <i class="fa-solid fa-chevron-right text-[#C9A45C] text-[9px]"></i>
        <span class="font-extrabold text-[#3B2314]">Reservasi Kamar</span>
      </div>
    </nav>

    <!-- EDITORIAL HEADER -->
    <header class="reveal mb-7 flex flex-col lg:flex-row lg:items-end justify-between gap-5">
      <div class="max-w-2xl">
        <div class="inline-flex items-center gap-2.5 text-[11px] uppercase tracking-[.2em] font-extrabold text-[#8E7B6D]">
          <span class="w-7 h-7 rounded-lg bg-[#3B2314] text-[#C9A45C] flex items-center justify-center text-xs shadow-sm">
            <i class="fa-solid fa-key"></i>
          </span>
          <span>Reservasi Resmi · {{ $namaKosan }}</span>
        </div>
        <h1 class="jl-serif text-3xl sm:text-4xl lg:text-[44px] font-bold tracking-tight leading-[1.12] mt-3.5 text-[#3B2314]">
          Amankan Kamar <span class="italic text-[#C9A45C]">Pilihanmu.</span>
        </h1>
        <p class="text-sm sm:text-[15px] text-[#6E5D50] mt-3 leading-relaxed">
          Lengkapi data penyewa, pilih durasi & jadwal masuk, lalu selesaikan pembayaran. Rincian tagihan dihitung otomatis secara transparan.
        </p>
      </div>

      <div class="flex items-center justify-between sm:justify-start gap-4 rounded-2xl bg-[#3B2314] text-[#FFF8F1] px-5 py-4 shadow-lg border border-[#C9A45C]/30 shrink-0">
        <div class="flex items-center gap-3.5 min-w-0">
          <span class="w-11 h-11 rounded-xl bg-[#C9A45C] text-[#3B2314] flex items-center justify-center text-base shrink-0">
            <i class="fa-solid fa-door-open"></i>
          </span>
          <div class="min-w-0">
            <p class="text-[11px] uppercase tracking-wider text-[#FFF8F1]/65 font-bold">Unit Terpilih</p>
            <p class="text-sm sm:text-base font-extrabold truncate">{{ $kamar->room }}</p>
            @if($kamar->tipe_kamar || $kamar->lantai)
              <p class="text-xs text-[#C9A45C] font-semibold mt-0.5 truncate">
                {{ collect([$kamar->tipe_kamar, $kamar->luas_kamar, $kamar->lantai])->filter()->implode(' · ') }}
              </p>
            @endif
          </div>
        </div>
        <a href="{{ route('kamar.detail', $kamar->id) }}"
           class="px-3 py-1.5 rounded-xl bg-[#FFFCF8]/10 hover:bg-[#FFFCF8]/20 border border-[#FFF8F1]/15 text-xs font-bold text-[#FFF8F1] whitespace-nowrap transition-colors">
          Detail
        </a>
      </div>
    </header>

    <!-- REFINED STEPPER (CLEAR PROGRESS, ZERO NAVBAR COLLISION) -->
    <section class="reveal mb-8" aria-label="Tahapan Booking">
      <div class="bg-[#FFFCF8] border border-[#E9DDD2] rounded-2xl p-3 sm:p-4 shadow-[0_10px_28px_rgba(59,35,20,0.045)]">
        <div class="grid grid-cols-[1fr_auto_1fr_auto_1fr] items-center gap-1.5 sm:gap-3">

          <button type="button" onclick="scrollToSection('sec-data-diri')" id="step-btn-1"
            class="step-btn group flex items-center gap-2.5 sm:gap-3 text-left rounded-xl p-1.5 sm:px-3 sm:py-2 transition-all hover:bg-[#FFF8F1] min-w-0">
            <span class="step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#3B2314] text-[#C9A45C] border border-[#C9A45C]/60 flex items-center justify-center text-xs sm:text-sm font-extrabold shadow-sm shrink-0 transition-all">1</span>
            <span class="min-w-0 block">
              <span class="step-kicker block text-[10px] sm:text-[11px] uppercase tracking-wider font-extrabold text-[#C9A45C] truncate">
                <span class="sm:hidden">Penyewa</span>
                <span class="hidden sm:inline">Langkah 01 · Penyewa</span>
              </span>
              <span class="step-label hidden sm:block text-xs sm:text-sm font-extrabold text-[#3B2314] truncate">Informasi Penyewa</span>
              <span class="step-status block text-[10px] sm:text-[11px] font-semibold text-[#765C55] truncate">Sedang diisi</span>
            </span>
          </button>

          <div id="step-line-1" class="h-[2px] w-4 sm:w-10 md:w-16 bg-[#E9DDD2] rounded-full transition-colors"></div>

          <button type="button" onclick="scrollToSection('sec-durasi')" id="step-btn-2"
            class="step-btn group flex items-center gap-2.5 sm:gap-3 text-left rounded-xl p-1.5 sm:px-3 sm:py-2 transition-all hover:bg-[#FFF8F1] min-w-0">
            <span class="step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#F4ECE3] text-[#765C55] border border-[#E9DDD2] flex items-center justify-center text-xs sm:text-sm font-extrabold shrink-0 transition-all">2</span>
            <span class="min-w-0 block">
              <span class="step-kicker block text-[10px] sm:text-[11px] uppercase tracking-wider font-extrabold text-[#8E7B6D] truncate">
                <span class="sm:hidden">Jadwal</span>
                <span class="hidden sm:inline">Langkah 02 · Jadwal</span>
              </span>
              <span class="step-label hidden sm:block text-xs sm:text-sm font-bold text-[#6E5D50] truncate">Durasi & Tanggal</span>
              <span class="step-status block text-[10px] sm:text-[11px] font-medium text-[#8E7B6D] truncate">Menunggu</span>
            </span>
          </button>

          <div id="step-line-2" class="h-[2px] w-4 sm:w-10 md:w-16 bg-[#E9DDD2] rounded-full transition-colors"></div>

          <button type="button" onclick="scrollToSection('sec-pembayaran')" id="step-btn-3"
            class="step-btn group flex items-center gap-2.5 sm:gap-3 text-left rounded-xl p-1.5 sm:px-3 sm:py-2 transition-all hover:bg-[#FFF8F1] min-w-0">
            <span class="step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#F4ECE3] text-[#765C55] border border-[#E9DDD2] flex items-center justify-center text-xs sm:text-sm font-extrabold shrink-0 transition-all">3</span>
            <span class="min-w-0 block">
              <span class="step-kicker block text-[10px] sm:text-[11px] uppercase tracking-wider font-extrabold text-[#8E7B6D] truncate">
                <span class="sm:hidden">Bayar</span>
                <span class="hidden sm:inline">Langkah 03 · Bayar</span>
              </span>
              <span class="step-label hidden sm:block text-xs sm:text-sm font-bold text-[#6E5D50] truncate">Opsi Pembayaran</span>
              <span class="step-status block text-[10px] sm:text-[11px] font-medium text-[#8E7B6D] truncate">Menunggu</span>
            </span>
          </button>

        </div>
      </div>
    </section>

    <!-- FORM UTAMA -->
    <form id="booking-form" action="{{ route('tamu.booking', $kamar->id) }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="total_price" id="input-hidden-total-price" value="0">

      <div class="jl-booking-grid">

        <!-- KOLOM KIRI: FORM 3 TAHAP -->
        <div class="space-y-6 sm:space-y-7 min-w-0">

          <!-- SECTION 1: INFORMASI PENYEWA -->
          <section id="sec-data-diri" class="jl-booking-section booking-card rounded-3xl overflow-hidden reveal">
            <div class="bg-[#3B2314] text-[#FFF8F1] px-5 py-4 sm:px-7 sm:py-5 border-b border-[#C9A45C]/30 flex items-center justify-between gap-4">
              <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#C9A45C] text-[#3B2314] flex items-center justify-center font-extrabold text-sm sm:text-base shadow-sm shrink-0">01</span>
                <div class="min-w-0">
                  <p class="text-[11px] uppercase tracking-[.18em] font-bold text-[#C9A45C]">Tahap 01 · Data Penyewa</p>
                  <h2 class="jl-serif text-xl sm:text-2xl font-bold text-[#FFF8F1] leading-snug">Informasi Penyewa</h2>
                </div>
              </div>
              <span class="hidden sm:flex w-10 h-10 rounded-xl bg-[#FFFCF8]/10 border border-[#FFF8F1]/15 text-[#C9A45C] items-center justify-center shrink-0">
                <i class="fa-solid fa-user-check"></i>
              </span>
            </div>

            <div class="p-5 sm:p-7 space-y-5">
              <div>
                <label class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-2">Tipe Unit Kamar Terpilih</label>
                <div class="flex items-center justify-between gap-3 rounded-xl bg-[#FFF8F1] border border-[#E9DDD2] px-4 py-3.5">
                  <div class="flex items-center gap-3 min-w-0 flex-1">
                    <i class="fa-solid fa-bed text-[#C9A45C] text-base shrink-0"></i>
                    <input type="text" value="{{ $kamar->room }} — {{ $namaKosan }}" readonly
                      class="w-full bg-transparent text-sm sm:text-[15px] font-bold text-[#3B2314] focus:outline-none cursor-default truncate">
                  </div>
                  @if($kamar->tipe_kamar)
                    <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-lg bg-[#3B2314] text-[#C9A45C] text-[11px] font-bold shrink-0">
                      {{ $kamar->tipe_kamar }}
                    </span>
                  @endif
                </div>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                  <label for="input-nama" class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-2">
                    Nama Lengkap (sesuai KTP) <span class="text-[#C95B72]">*</span>
                  </label>
                  <div class="relative">
                    <i class="fa-regular fa-user absolute left-4 top-1/2 -translate-y-1/2 text-[#8E7B6D] pointer-events-none"></i>
                    <input type="text" name="name" id="input-nama" required value="{{ old('name') }}" placeholder="Contoh: Nadia Putri"
                      class="input-scl w-full pl-11 pr-4 py-3 rounded-xl font-medium">
                  </div>
                  <p id="err-input-nama" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-1.5"></p>
                </div>

                <div>
                  <label for="input-wa" class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-2">
                    Nomor WhatsApp / HP <span class="text-[#C95B72]">*</span>
                  </label>
                  <div class="relative">
                    <i class="fa-brands fa-whatsapp absolute left-4 top-1/2 -translate-y-1/2 text-[#C9A45C] text-base pointer-events-none"></i>
                    <input type="tel" name="telp" id="input-wa" required value="{{ old('telp') }}" placeholder="08123456XXXX"
                      class="input-scl w-full pl-11 pr-4 py-3 rounded-xl font-medium tabular-nums">
                  </div>
                  <p id="err-input-wa" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-1.5"></p>
                  <p class="text-xs text-[#6E5D50] mt-1.5">Digunakan admin untuk konfirmasi serah terima kunci (mis. <code class="px-1 py-0.5 rounded bg-[#F4ECE3] text-[#3B2314]">081234567890</code>).</p>
                </div>
              </div>

              <div>
                <label for="input-email" class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-2">
                  Alamat Email Aktif <span class="text-[#C95B72]">*</span>
                </label>
                <div class="relative">
                  <i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-[#8E7B6D] pointer-events-none"></i>
                  <input type="email" name="email" id="input-email" required value="{{ old('email') }}" placeholder="nadia@example.com"
                    class="input-scl w-full pl-11 pr-4 py-3 rounded-xl font-medium">
                </div>
                <p id="err-input-email" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-1.5"></p>
                <p class="text-xs text-[#6E5D50] mt-1.5">E-tiket dan invoice PDF resmi akan dikirim otomatis ke alamat email ini.</p>
              </div>
            </div>
          </section>

          <!-- SECTION 2: DURASI & TANGGAL MASUK -->
          <section id="sec-durasi" class="jl-booking-section booking-card rounded-3xl overflow-hidden reveal">
            <div class="bg-[#FFF8F1] px-5 py-4 sm:px-7 sm:py-5 border-b border-[#E9DDD2] flex items-center justify-between gap-4">
              <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center font-extrabold text-sm sm:text-base shadow-sm shrink-0">02</span>
                <div class="min-w-0">
                  <p class="text-[11px] uppercase tracking-[.18em] font-bold text-[#8E7B6D]">Tahap 02 · Jadwal Hunian</p>
                  <h2 class="jl-serif text-xl sm:text-2xl font-bold text-[#3B2314] leading-snug">Durasi & Tanggal Masuk</h2>
                </div>
              </div>
              <span class="hidden sm:flex w-10 h-10 rounded-xl bg-[#C9A45C]/15 border border-[#C9A45C]/30 text-[#3B2314] items-center justify-center shrink-0">
                <i class="fa-solid fa-calendar-days text-[#C9A45C]"></i>
              </span>
            </div>

            <div class="p-5 sm:p-7 space-y-6">
              <div>
                <span class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-3">
                  Pilih Durasi Sewa <span class="text-[#C95B72]">*</span>
                </span>

                <input type="hidden" id="durasi-jam" name="jam" value="0">
                <input type="hidden" id="durasi-hari" name="hari" value="0">
                <input type="hidden" id="durasi-minggu" name="minggu" value="0">

                <div class="grid grid-cols-1 {{ $yearlyPriceObj ? 'sm:grid-cols-2' : '' }} gap-4">
                  <!-- DURASI BULANAN -->
                  <div id="card-durasi-bulan" class="rounded-2xl border-2 border-[#C9A45C] bg-[#FFF8F1] p-4 sm:p-5 transition-all">
                    <div class="flex items-start justify-between gap-2 mb-3.5">
                      <label for="durasi-bulan" class="font-extrabold text-sm text-[#3B2314] cursor-pointer flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center shrink-0">
                          <i class="fa-solid fa-calendar"></i>
                        </span>
                        <span>
                          <span class="block leading-tight">Sewa Bulanan</span>
                          @if($monthlyNetPrice > 0)
                            <span class="block text-xs font-bold text-[#765C55] mt-0.5 tabular-nums">Rp {{ number_format($monthlyNetPrice, 0, ',', '.') }}/bulan</span>
                          @endif
                        </span>
                      </label>
                      <span class="text-[10px] font-extrabold text-[#3B2314] bg-[#C9A45C]/30 px-2.5 py-1 rounded-full uppercase tracking-wider shrink-0">Bulanan</span>
                    </div>

                    <div class="flex items-center gap-2">
                      <button type="button" onclick="adjustDuration('durasi-bulan', -1)"
                        aria-label="Kurangi jumlah bulan"
                        class="w-11 h-12 rounded-xl border border-[#DFD1C3] bg-[#FFFCF8] hover:border-[#C9A45C] hover:bg-[#3B2314] hover:text-[#FFF8F1] text-[#3B2314] font-bold flex items-center justify-center transition-colors shrink-0">
                        <i class="fa-solid fa-minus text-xs"></i>
                      </button>
                      <div class="relative flex-1 min-w-0">
                        <input type="number" id="durasi-bulan" name="bulan" value="{{ old('bulan', 1) }}" min="0"
                          class="input-scl jl-num-input w-full text-center pl-3 pr-14 py-2.5 rounded-xl font-extrabold text-lg tabular-nums">
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#765C55] pointer-events-none">Bulan</span>
                      </div>
                      <button type="button" onclick="adjustDuration('durasi-bulan', 1)"
                        aria-label="Tambah jumlah bulan"
                        class="w-11 h-12 rounded-xl border border-[#DFD1C3] bg-[#FFFCF8] hover:border-[#C9A45C] hover:bg-[#3B2314] hover:text-[#FFF8F1] text-[#3B2314] font-bold flex items-center justify-center transition-colors shrink-0">
                        <i class="fa-solid fa-plus text-xs"></i>
                      </button>
                    </div>
                  </div>

                  <!-- DURASI TAHUNAN (JIKA TERSEDIA) -->
                  @if($yearlyPriceObj)
                    <div id="card-durasi-tahun" class="rounded-2xl border border-[#E9DDD2] bg-[#FFFCF8] p-4 sm:p-5 transition-all hover:border-[#C9A45C]">
                      <div class="flex items-start justify-between gap-2 mb-3.5">
                        <label for="durasi-tahun" class="font-extrabold text-sm text-[#3B2314] cursor-pointer flex items-center gap-2.5">
                          <span class="w-9 h-9 rounded-xl bg-[#C9A45C]/15 text-[#C9A45C] flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-calendar-days"></i>
                          </span>
                          <span>
                            <span class="block leading-tight">Sewa Tahunan</span>
                            @if($yearlyNetPrice > 0)
                              <span class="block text-xs font-bold text-[#765C55] mt-0.5 tabular-nums">Rp {{ number_format($yearlyNetPrice, 0, ',', '.') }}/tahun</span>
                            @endif
                          </span>
                        </label>
                        <span class="text-[10px] font-extrabold text-[#765C55] bg-[#F4ECE3] px-2.5 py-1 rounded-full uppercase tracking-wider shrink-0">Tahunan</span>
                      </div>

                      <div class="flex items-center gap-2">
                        <button type="button" onclick="adjustDuration('durasi-tahun', -1)"
                          aria-label="Kurangi jumlah tahun"
                          class="w-11 h-12 rounded-xl border border-[#DFD1C3] bg-[#FFF8F1] hover:border-[#C9A45C] hover:bg-[#3B2314] hover:text-[#FFF8F1] text-[#3B2314] font-bold flex items-center justify-center transition-colors shrink-0">
                          <i class="fa-solid fa-minus text-xs"></i>
                        </button>
                        <div class="relative flex-1 min-w-0">
                          <input type="number" id="durasi-tahun" name="tahun" value="{{ old('tahun', 0) }}" min="0"
                            class="input-scl jl-num-input w-full text-center pl-3 pr-14 py-2.5 rounded-xl font-extrabold text-lg tabular-nums">
                          <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-[#765C55] pointer-events-none">Tahun</span>
                        </div>
                        <button type="button" onclick="adjustDuration('durasi-tahun', 1)"
                          aria-label="Tambah jumlah tahun"
                          class="w-11 h-12 rounded-xl border border-[#DFD1C3] bg-[#FFF8F1] hover:border-[#C9A45C] hover:bg-[#3B2314] hover:text-[#FFF8F1] text-[#3B2314] font-bold flex items-center justify-center transition-colors shrink-0">
                          <i class="fa-solid fa-plus text-xs"></i>
                        </button>
                      </div>
                    </div>
                  @else
                    <input type="hidden" id="durasi-tahun" name="tahun" value="0">
                  @endif
                </div>

                <p id="err-durasi" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-2"></p>
                <p class="mt-3 text-xs text-[#6E5D50] flex items-start gap-2 leading-relaxed">
                  <i class="fa-solid fa-circle-info text-[#C9A45C] mt-0.5 shrink-0"></i>
                  @if($yearlyPriceObj)
                    <span>Anda dapat memilih paket sewa bulanan atau tahunan (minimal 1 bulan atau 1 tahun).</span>
                  @else
                    <span>Unit ini menggunakan paket sewa bulanan. Tentukan minimal 1 bulan masa sewa.</span>
                  @endif
                </p>
              </div>

              <div class="pt-1 border-t border-[#E9DDD2] grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                  <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <label for="input-tanggal" class="block text-xs sm:text-[13px] font-bold text-[#3B2314]">
                      Tanggal Mulai Masuk <span class="text-[#C95B72]">*</span>
                    </label>
                    @if($isTodayBooked && $latestBookedEnd)
                      <span class="text-[11px] font-bold text-[#3B2314] bg-[#D99AA8]/20 border border-[#D99AA8]/50 px-2 py-0.5 rounded-md">
                        Terisi s/d {{ \Carbon\Carbon::parse($latestBookedEnd)->locale('id')->isoFormat('D MMM Y') }}
                      </span>
                    @endif
                  </div>

                  @if($isTodayBooked && $latestBookedEnd)
                    <div class="mb-3 p-3.5 rounded-2xl bg-[#FFF8F1] border border-[#C9A45C] shadow-sm flex items-start gap-3 text-xs text-[#3B2314] leading-relaxed">
                      <span class="w-8 h-8 rounded-xl bg-[#C9A45C]/20 text-[#3B2314] flex items-center justify-center shrink-0 text-sm mt-0.5">
                        <i class="fa-solid fa-circle-exclamation"></i>
                      </span>
                      <div class="flex-1 min-w-0">
                        <span class="font-extrabold text-[#3B2314] block">Unit sedang ditempati saat ini.</span>
                        <p class="text-xs text-[#6E5D50] mt-0.5">
                          Tersedia kembali: <strong class="text-[#3B2314]">{{ \Carbon\Carbon::parse($firstAvailableDate)->locale('id')->isoFormat('D MMMM Y') }}</strong>
                        </p>
                        <button
                          type="button"
                          onclick="selectQuickDate('{{ $firstAvailableDate }}')"
                          class="mt-2 inline-flex items-center gap-1.5 px-3.5 py-2 bg-[#3B2314] hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] rounded-xl font-bold text-xs shadow-sm transition-colors cursor-pointer">
                          <i class="fa-solid fa-calendar-check text-[#C9A45C]"></i>
                          <span>Pilih Cepat ({{ \Carbon\Carbon::parse($firstAvailableDate)->locale('id')->isoFormat('D MMM Y') }})</span>
                        </button>
                      </div>
                    </div>
                  @endif

                  <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-[#C9A45C] z-10">
                      <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <input type="text" id="input-tanggal" name="start_date" required value="{{ old('start_date') }}" placeholder="Pilih tanggal mulai masuk..."
                      class="input-scl w-full pl-11 pr-10 py-3 rounded-xl font-bold cursor-pointer">
                    <button type="button" onclick="if(fpInstance) fpInstance.toggle()" aria-label="Buka kalender"
                      class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#765C55] hover:text-[#3B2314] transition-colors cursor-pointer z-10" title="Buka/Tutup Kalender">
                      <i class="fa-solid fa-chevron-down text-xs"></i>
                    </button>
                  </div>
                  <p id="err-input-tanggal" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-1.5"></p>

                  <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6E5D50]">
                    <span class="flex items-center gap-1.5 font-semibold">
                      <span class="w-2.5 h-2.5 rounded-full bg-[#C9A45C]"></span>
                      <span>Tersedia</span>
                    </span>
                    <span class="flex items-center gap-1.5 font-semibold text-[#3B2314]">
                      <span class="w-2.5 h-2.5 rounded-full bg-[#D99AA8]"></span>
                      <span>Terisi / Booked</span>
                    </span>
                    <span class="text-[#8E7B6D] ml-auto text-[11px]">Geser kalender ↔</span>
                  </div>
                </div>

                <div>
                  <label for="input-jam" class="block text-xs sm:text-[13px] font-bold text-[#3B2314] mb-2">
                    Perkiraan Jam Check-in <span class="text-[#C95B72]">*</span>
                  </label>
                  <div class="relative">
                    <i class="fa-solid fa-clock absolute left-4 top-1/2 -translate-y-1/2 text-[#C9A45C] pointer-events-none"></i>
                    <input type="time" id="input-jam" name="start_time" value="{{ old('start_time', '13:00') }}" required
                      class="input-scl w-full pl-11 pr-4 py-3 rounded-xl font-semibold tabular-nums">
                  </div>
                  <p class="text-xs text-[#6E5D50] mt-2">Waktu standar check-in mulai pukul 12:00 – 20:00 WIB.</p>
                </div>
              </div>
            </div>
          </section>

          <!-- SECTION 3: OPSI & METODE PEMBAYARAN -->
          @php
            $methodsList = isset($paymentMethods) && $paymentMethods->count() > 0 
                ? $paymentMethods 
                : \App\Models\PaymentMethod::where('is_active', true)->orderBy('sort_order', 'asc')->get();

            if ($methodsList->isEmpty()) {
                $methodsList = collect([
                    (object)['code' => 'bca', 'name' => 'Bank Central Asia (BCA)', 'type' => 'bank', 'bank_code' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'Jumala Living', 'qr_image_url' => null, 'instructions' => 'Transfer tepat sesuai nominal tagihan ke rekening BCA kami.', 'is_active' => true],
                    (object)['code' => 'cash', 'name' => 'Bayar di Tempat (COD)', 'type' => 'cash', 'bank_code' => 'COD', 'account_number' => null, 'account_holder' => null, 'qr_image_url' => null, 'instructions' => 'Pembayaran dilakukan secara langsung kepada pengelola kos saat serah terima kunci di lokasi.', 'is_active' => true],
                ]);
            }

            $onlineMethods = $methodsList->filter(fn($m) => $m->type !== 'cash');
            $cashMethod = $methodsList->firstWhere('type', 'cash');
            $hasOnline = $onlineMethods->isNotEmpty();
            $hasCash = !is_null($cashMethod);

            $oldPaymentCode = strtolower((string) old('payment_method', ''));
            $oldMethod = $oldPaymentCode !== ''
                ? $methodsList->first(fn($m) => strtolower((string) $m->code) === $oldPaymentCode)
                : null;

            $firstOnline = $onlineMethods->first(fn($m) => $m->type !== 'qris' || !empty($m->qr_image_url))
                ?? $onlineMethods->first();

            if ($oldMethod) {
                $defaultMethod = $oldMethod;
                $defaultPaymentType = $oldMethod->type === 'cash' ? 'cod' : 'transfer';
            } elseif ($oldPaymentCode === 'cash' && $hasCash) {
                $defaultMethod = $cashMethod;
                $defaultPaymentType = 'cod';
            } else {
                $defaultMethod = $hasOnline ? $firstOnline : $cashMethod;
                $defaultPaymentType = $hasOnline ? 'transfer' : 'cod';
            }
            $defaultCode = $defaultMethod ? $defaultMethod->code : ($oldPaymentCode ?: 'transfer');
            $cashCode = $cashMethod ? $cashMethod->code : 'cash';

            $ppnRate = ($kamar && $kamar->productKosan)
                ? $kamar->productKosan->effective_ppn
                : \App\Models\ProductKosan::jumala()->effective_ppn;
            $ppnLabel = rtrim(rtrim(number_format($ppnRate, 2, ',', ''), '0'), ',');
            if ($ppnLabel === '') { $ppnLabel = '0'; }

            $hasInitQrImage = (bool) ($defaultMethod && $defaultMethod->type === 'qris' && !empty($defaultMethod->qr_image_url));
            $initQrSrc = $hasInitQrImage ? $defaultMethod->qr_image_url : '';
          @endphp

          <section id="sec-pembayaran" class="jl-booking-section booking-card rounded-3xl overflow-hidden reveal">
            <div class="bg-[#FFF8F1] px-5 py-4 sm:px-7 sm:py-5 border-b border-[#E9DDD2] flex items-center justify-between gap-4">
              <div class="flex items-center gap-3.5 sm:gap-4 min-w-0">
                <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center font-extrabold text-sm sm:text-base shadow-sm shrink-0">03</span>
                <div class="min-w-0">
                  <p class="text-[11px] uppercase tracking-[.18em] font-bold text-[#8E7B6D]">Tahap 03 · Pembayaran</p>
                  <h2 class="jl-serif text-xl sm:text-2xl font-bold text-[#3B2314] leading-snug">Opsi & Metode Pembayaran</h2>
                </div>
              </div>
              <span class="hidden sm:flex w-10 h-10 rounded-xl bg-[#D99AA8]/15 border border-[#D99AA8]/30 text-[#3B2314] items-center justify-center shrink-0">
                <i class="fa-solid fa-wallet text-[#D99AA8]"></i>
              </span>
            </div>

            <div class="p-5 sm:p-7 space-y-6">
              <!-- PILIHAN TIPE PEMBAYARAN (ONLINE VS COD) -->
              @if($hasOnline && $hasCash)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <button type="button" onclick="selectPaymentOption('transfer')" id="opt-transfer"
                    class="payment-option p-4 sm:p-5 rounded-2xl border-2 border-[#3B2314] bg-[#FFF8F1] text-left shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center shrink-0">
                          <i class="fa-solid fa-building-columns text-sm"></i>
                        </span>
                        <div class="min-w-0">
                          <span class="font-extrabold text-sm text-[#3B2314] block">Transfer Online / E-Wallet</span>
                          <span class="text-xs text-[#6E5D50] block mt-0.5">QRIS, Transfer Bank & E-Wallet</span>
                        </div>
                      </div>
                      <i class="fa-solid fa-circle-check text-[#C9A45C] text-lg shrink-0 mt-0.5"></i>
                    </div>
                  </button>

                  <button type="button" onclick="selectPaymentOption('cod')" id="opt-cod"
                    class="payment-option p-4 sm:p-5 rounded-2xl border border-[#DFD1C3] bg-[#FFFCF8] text-left">
                    <div class="flex items-start justify-between gap-3">
                      <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#F4ECE3] text-[#765C55] flex items-center justify-center shrink-0">
                          <i class="fa-solid fa-hand-holding-dollar text-sm"></i>
                        </span>
                        <div class="min-w-0">
                          <span class="font-extrabold text-sm text-[#3B2314] block">Bayar di Tempat (COD)</span>
                          <span class="text-xs text-[#6E5D50] block mt-0.5">Tunai saat check-in di lokasi</span>
                        </div>
                      </div>
                      <i class="fa-regular fa-circle text-[#9E8C7E] text-lg shrink-0 mt-0.5"></i>
                    </div>
                  </button>
                </div>
              @elseif($hasOnline && !$hasCash)
                <div class="p-4 rounded-2xl bg-[#FFF8F1] border border-[#C9A45C]/40 flex items-center justify-between gap-3">
                  <div>
                    <span class="font-extrabold text-sm text-[#3B2314] block">Transfer Online / E-Wallet</span>
                    <span class="text-xs text-[#6E5D50]">Pilih rekening bank, QRIS, atau e-wallet yang tersedia di bawah.</span>
                  </div>
                  <i class="fa-solid fa-circle-check text-[#C9A45C] text-lg shrink-0"></i>
                </div>
              @elseif(!$hasOnline && $hasCash)
                <div class="p-4 rounded-2xl bg-[#FFF8F1] border border-[#C9A45C]/40 flex items-center justify-between gap-3">
                  <div>
                    <span class="font-extrabold text-sm text-[#3B2314] block">Bayar di Tempat (Tunai / COD)</span>
                    <span class="text-xs text-[#6E5D50]">Pembayaran dilakukan langsung saat serah terima kunci kamar.</span>
                  </div>
                  <i class="fa-solid fa-circle-check text-[#C9A45C] text-lg shrink-0"></i>
                </div>
              @endif

              <input type="hidden" name="payment_method" id="input-payment-method" value="{{ $defaultCode }}">

              <!-- CONTAINER TRANSFER ONLINE (BANK, E-WALLET, QRIS) -->
              <div id="transfer-method-container" class="{{ $defaultPaymentType === 'transfer' ? '' : 'hidden' }} space-y-5">
                @if($hasOnline)
                  <div>
                    <label for="select-bank" class="block font-bold text-xs sm:text-[13px] text-[#3B2314] mb-2">
                      Pilih Rekening / Saluran Pembayaran
                    </label>
                    <div class="relative">
                      <i class="fa-solid fa-landmark absolute left-4 top-1/2 -translate-y-1/2 text-[#C9A45C] pointer-events-none"></i>
                      <select id="select-bank" onchange="updateSelectedBank(this.value); toggleQrisDisplay();"
                        class="input-scl w-full pl-11 pr-10 py-3 rounded-xl font-semibold appearance-none cursor-pointer">
                        @foreach($onlineMethods as $m)
                          <option value="{{ $m->code }}" {{ $m->code === $defaultCode ? 'selected' : '' }}>
                            {{ $m->name }} @if($m->account_number) — {{ $m->account_number }} @endif @if($m->account_holder) (a/n {{ $m->account_holder }}) @endif
                          </option>
                        @endforeach
                      </select>
                      <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-xs text-[#765C55] pointer-events-none"></i>
                    </div>
                  </div>

                  <!-- BLOK QRIS DISPLAY -->
                  <div id="qris-display" class="{{ $defaultMethod && $defaultMethod->type === 'qris' ? '' : 'hidden' }} rounded-2xl bg-[#3B2314] p-5 sm:p-6 text-center text-[#FFF8F1] border border-[#C9A45C]/35 shadow-md">
                    <div class="flex flex-col sm:flex-row items-center gap-6">
                      <div id="qris-ready-box" class="{{ $hasInitQrImage ? '' : 'hidden' }} shrink-0">
                        <p class="text-[11px] uppercase tracking-widest text-[#C9A45C] font-extrabold mb-3">Scan Barcode QRIS</p>
                        <div class="p-3 bg-[#FFFCF8] rounded-2xl shadow-xl aspect-square w-44 h-44 sm:w-48 sm:h-48 flex items-center justify-center mx-auto overflow-hidden">
                          <img id="qris-image-el" src="{{ $initQrSrc }}"
                            alt="Kode QRIS Pembayaran" class="w-full h-full object-contain">
                        </div>
                        <div class="mt-3 flex items-center justify-center gap-2">
                          <a id="btn-download-qris" href="{{ $initQrSrc }}" download="QRIS-Pembayaran-Kosan.png" target="_blank"
                             class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FFFCF8]/10 hover:bg-[#C9A45C] hover:text-[#3B2314] text-xs font-bold text-[#FFF8F1] transition-colors">
                            <i class="fa-solid fa-download text-[11px]"></i>
                            <span>Simpan QRIS</span>
                          </a>
                        </div>
                      </div>

                      <div class="text-left space-y-2.5 flex-1 min-w-0">
                        <h3 class="jl-serif text-xl sm:text-2xl font-bold text-[#FFF8F1]" id="qris-title-label">
                          {{ $defaultMethod && $defaultMethod->type === 'qris' ? 'Scan & bayar via ' . $defaultMethod->name : 'Scan & selesaikan pembayaran' }}
                        </h3>

                        <div id="qris-missing-box" class="{{ $hasInitQrImage ? 'hidden' : '' }} rounded-2xl bg-[#D99AA8]/15 border border-[#D99AA8]/45 p-4 text-left text-xs text-[#FFF8F1] leading-relaxed">
                          <p class="font-bold text-[#D99AA8] mb-1">
                            <i class="fa-solid fa-triangle-exclamation mr-1"></i> Kode QRIS Belum Diunggah Pengelola
                          </p>
                          <p class="text-[#FFF8F1]/85">
                            Gambar barcode QRIS resmi untuk metode ini belum tersedia. Silakan pilih metode <strong>Transfer Rekening Bank</strong> pada daftar di atas atau gunakan opsi <strong>Bayar di Tempat (COD)</strong>.
                          </p>
                        </div>

                        <p class="text-xs sm:text-[13px] leading-relaxed text-[#FFF8F1]/80" id="qris-instructions-label">
                          {{ ($defaultMethod && $defaultMethod->instructions) ? $defaultMethod->instructions : 'Buka aplikasi m-Banking (BCA, Mandiri, BRI, BNI) atau e-Wallet (GoPay, OVO, DANA, ShopeePay), pilih menu QRIS / Scan, lalu bayar sesuai total tagihan.' }}
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-2.5">
                          <span id="qris-verified-badge" class="{{ $hasInitQrImage ? 'inline-flex' : 'hidden' }} items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#C9A45C]/20 border border-[#C9A45C]/30 text-[#C9A45C] text-[11px] font-bold">
                            <i class="fa-solid fa-shield-halved"></i> QRIS Resmi Terverifikasi
                          </span>
                          <span class="text-xs text-[#FFF8F1]/65">Mendukung seluruh m-Banking & e-Wallet</span>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- BLOK BANK / E-WALLET TRANSFER CARD -->
                  <div id="bank-transfer-card" class="{{ $defaultMethod && $defaultMethod->type !== 'qris' ? '' : 'hidden' }} rounded-2xl bg-[#3B2314] p-5 sm:p-6 text-[#FFF8F1] space-y-4 shadow-md border border-[#C9A45C]/35">
                    <div class="flex items-center justify-between gap-3 border-b border-[#FFF8F1]/12 pb-4">
                      <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-[#FFFCF8] text-[#3B2314] font-extrabold flex items-center justify-center text-xs tracking-wider uppercase shadow-sm shrink-0" id="bank-badge-name">
                          {{ $defaultMethod ? ($defaultMethod->bank_code ?: strtoupper(substr($defaultMethod->code, 0, 3))) : 'BANK' }}
                        </div>
                        <div class="min-w-0">
                          <h3 class="text-sm sm:text-base font-extrabold text-[#FFF8F1] truncate" id="bank-name-label">
                            {{ $defaultMethod ? 'Transfer ' . $defaultMethod->name : 'Transfer Bank' }}
                          </h3>
                          <p class="text-xs text-[#FFF8F1]/70">Verifikasi admin via bukti resi transfer</p>
                        </div>
                      </div>
                      <span class="px-3 py-1 rounded-full bg-[#C9A45C]/20 border border-[#C9A45C]/35 text-[#C9A45C] text-xs font-bold shrink-0">
                        <i class="fa-solid fa-circle-check mr-1"></i> Aktif
                      </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                      <div class="bg-[#FFFCF8]/7 border border-[#FFF8F1]/12 rounded-2xl p-4">
                        <span class="text-[11px] uppercase font-bold tracking-wider text-[#FFF8F1]/65 block">Nomor Rekening / Tujuan</span>
                        <div class="flex items-center justify-between gap-2 mt-1.5">
                          <span id="bank-account-number" class="text-lg sm:text-xl font-extrabold tracking-wider text-[#FFF8F1] tabular-nums break-all">
                            {{ $defaultMethod->account_number ?? '-' }}
                          </span>
                          <button
                            type="button"
                            id="btn-copy-rekening"
                            onclick="copyToClipboard(document.getElementById('bank-account-number').textContent, 'btn-copy-rekening', 'Tersalin')"
                            class="px-3 py-1.5 rounded-xl bg-[#FFFCF8]/12 hover:bg-[#C9A45C] hover:text-[#3B2314] border border-[#FFF8F1]/15 text-xs font-bold text-[#FFF8F1] transition-colors flex items-center gap-1.5 shrink-0 cursor-pointer"
                            title="Salin Nomor Rekening">
                            <i class="fa-regular fa-copy text-[11px]"></i>
                            <span>Salin</span>
                          </button>
                        </div>
                        <span id="bank-account-holder" class="text-xs font-semibold text-[#C9A45C] block mt-1.5">
                          {{ $defaultMethod && $defaultMethod->account_holder ? 'a/n ' . $defaultMethod->account_holder : 'a/n Pengelola Kos' }}
                        </span>
                      </div>

                      <div class="bg-[#FFFCF8]/7 border border-[#FFF8F1]/12 rounded-2xl p-4">
                        <span class="text-[11px] uppercase font-bold tracking-wider text-[#FFF8F1]/65 block">Total Nominal Transfer</span>
                        <div class="flex items-center justify-between gap-2 mt-1.5">
                          <span id="bank-nominal-transfer" class="text-lg sm:text-xl font-extrabold text-[#C9A45C] tabular-nums">Rp 0</span>
                          <button
                            type="button"
                            id="btn-copy-nominal"
                            onclick="copyNominalTransfer()"
                            class="px-3 py-1.5 rounded-xl bg-[#FFFCF8]/12 hover:bg-[#C9A45C] hover:text-[#3B2314] border border-[#FFF8F1]/15 text-xs font-bold text-[#FFF8F1] transition-colors flex items-center gap-1.5 shrink-0 cursor-pointer"
                            title="Salin Nominal Transfer">
                            <i class="fa-regular fa-copy text-[11px]"></i>
                            <span>Salin</span>
                          </button>
                        </div>
                        <span class="text-xs text-[#FFF8F1]/70 block mt-1.5">Transfer tepat sesuai nominal di atas</span>
                      </div>
                    </div>

                    <div id="bank-instructions-box" class="p-3.5 bg-[#FFFCF8]/7 rounded-xl border border-[#FFF8F1]/12 flex items-start gap-2.5 text-xs text-[#FFF8F1]/85 leading-relaxed">
                      <i class="fa-solid fa-circle-info text-[#C9A45C] mt-0.5 shrink-0"></i>
                      <span id="bank-instructions-text">
                        {{ ($defaultMethod && $defaultMethod->instructions) ? $defaultMethod->instructions : 'Setelah transfer berhasil, simpan dan lampirkan bukti transfer/struk di bawah ini untuk verifikasi admin yang lebih cepat.' }}
                      </span>
                    </div>

                    <!-- OPSIONAL QR CODE PADA E-WALLET / REKENING BANK -->
                    <div id="bank-optional-qr-container" class="{{ ($defaultMethod && $defaultMethod->qr_image_url && $defaultMethod->type !== 'qris') ? '' : 'hidden' }} p-3.5 bg-[#FFFCF8]/7 rounded-xl border border-[#FFF8F1]/12 text-center">
                      <span class="text-xs text-[#FFF8F1]/75 block mb-2">Atau pindai barcode pembayaran berikut:</span>
                      <div class="p-2 bg-[#FFFCF8] rounded-xl aspect-square w-36 h-36 mx-auto flex items-center justify-center">
                        <img id="bank-optional-qr-img" src="{{ $defaultMethod->qr_image_url ?? '' }}" alt="QR Pembayaran" class="w-full h-full object-contain">
                      </div>
                    </div>
                  </div>

                  <!-- UPLOAD BUKTI TRANSFER -->
                  <div>
                    <label for="file-bukti" class="block font-bold text-xs sm:text-[13px] text-[#3B2314] mb-2">
                      Unggah Bukti Transfer / Resi <span class="text-[#C95B72]">*</span>
                    </label>
                    <div id="upload-dropzone" onclick="document.getElementById('file-bukti').click()"
                      class="border-2 border-dashed border-[#DFD1C3] hover:border-[#C9A45C] rounded-2xl p-6 sm:p-7 text-center bg-[#FFF8F1] hover:bg-[#FFFDF9] transition-all cursor-pointer group">
                      <input type="file" id="file-bukti" name="proof_of_transfer" accept="image/*" class="hidden" onchange="handleFileUpload(event)">

                      <div id="upload-placeholder" class="space-y-2">
                        <span class="mx-auto w-13 h-13 rounded-2xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform">
                          <i class="fa-solid fa-cloud-arrow-up text-xl"></i>
                        </span>
                        <p class="text-sm font-extrabold text-[#3B2314]">Klik untuk unggah bukti pembayaran</p>
                        <p class="text-xs text-[#6E5D50]">Format JPG, PNG, WEBP · Ukuran maksimal 5 MB</p>
                      </div>

                      <div id="upload-preview" class="hidden flex-col items-center justify-center space-y-2.5">
                        <img id="preview-img" src="" alt="Pratinjau Bukti Transfer" class="h-36 rounded-xl object-contain border border-[#E9DDD2] bg-white p-1 shadow-sm">
                        <span id="preview-filename" class="text-xs sm:text-sm font-bold text-[#3B2314] truncate max-w-full block"></span>
                        <div class="flex items-center gap-2">
                          <span class="text-xs text-[#3B2314] font-bold bg-[#C9A45C]/25 px-3 py-1 rounded-full">
                            <i class="fa-solid fa-circle-check text-[#3B2314] mr-1"></i> File Siap Diunggah
                          </span>
                          <span class="text-xs font-bold text-[#765C55] underline">Ganti file</span>
                        </div>
                      </div>
                    </div>
                    <p id="err-file-bukti" class="field-error hidden text-xs font-semibold text-[#C95B72] mt-1.5"></p>
                  </div>
                @endif
              </div>

              <!-- CONTAINER INFORMASI COD / TUNAI -->
              <div id="cod-method-container" class="{{ $defaultPaymentType === 'cod' ? '' : 'hidden' }} rounded-2xl bg-[#FFF8F1] border border-[#C9A45C] p-5 text-[#3B2314] text-xs sm:text-sm leading-relaxed">
                <span class="font-extrabold flex items-center gap-2 mb-2 text-[#3B2314]">
                  <i class="fa-solid fa-circle-info text-[#C9A45C]"></i>
                  <span>Informasi Pembayaran Tunai (Bayar di Tempat)</span>
                </span>
                <p id="cod-instructions-text" class="text-[#6E5D50]">
                  {{ $cashMethod->instructions ?? 'Pembayaran dilakukan secara langsung kepada pengelola kos saat serah terima kunci di lokasi. Pastikan nomor WhatsApp aktif untuk konfirmasi jadwal kedatangan.' }}
                </p>
              </div>
            </div>
          </section>

        </div>

        <!-- KOLOM KANAN: SIDEBAR RINGKASAN KAMAR & TAGIHAN -->
        <aside class="lg:sticky lg:top-[108px] reveal min-w-0">
          @php
            $imgKamar = $kamar->productKamarImageKosan->first();
            $previewKamarImg = $imgKamar
              ? asset('storage/' . $imgKamar->image)
              : asset('logo.jpeg');
          @endphp

          <div class="jl-room-preview-card rounded-3xl bg-[#FFFCF8] border border-[#E9DDD2] shadow-[0_20px_50px_rgba(59,35,20,.09)] overflow-hidden">

            <!-- FOTO KAMAR DENGAN CONTAINER TERKUNCI -->
            <div class="jl-room-preview-media">
              <img src="{{ $previewKamarImg }}" alt="{{ $kamar->room }}">
              <div class="absolute inset-0 bg-gradient-to-t from-[#3B2314]/90 via-[#3B2314]/35 to-transparent pointer-events-none"></div>
              <div class="absolute left-5 right-5 bottom-4 text-[#FFF8F1]">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#C9A45C] text-[#3B2314] text-[10px] uppercase tracking-wider font-extrabold">
                  Ringkasan Kamar
                </span>
                <h2 class="jl-serif text-xl sm:text-2xl font-bold mt-1.5 leading-tight text-[#FFF8F1]">{{ $kamar->room }}</h2>
                <p class="text-xs text-[#FFF8F1]/85 mt-1 flex items-center gap-1.5">
                  <i class="fa-solid fa-location-dot text-[#C9A45C] shrink-0"></i>
                  <span class="truncate">{{ $wilayahKosan }}</span>
                </p>
              </div>
            </div>

            <!-- SPESIFIKASI RINGKAS UNIT -->
            @if($kamar->tipe_kamar || $kamar->luas_kamar || $kamar->lantai)
              <div class="px-5 py-3 bg-[#FFF8F1] border-b border-[#E9DDD2] flex flex-wrap items-center gap-2 text-xs text-[#6E5D50]">
                @if($kamar->tipe_kamar)
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFFCF8] border border-[#E9DDD2] font-bold text-[#3B2314]">
                    <i class="fa-solid fa-star text-[#C9A45C] text-[10px]"></i> {{ $kamar->tipe_kamar }}
                  </span>
                @endif
                @if($kamar->luas_kamar)
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFFCF8] border border-[#E9DDD2] font-semibold">
                    <i class="fa-solid fa-ruler-combined text-[#C9A45C] text-[10px]"></i> {{ $kamar->luas_kamar }}
                  </span>
                @endif
                @if($kamar->lantai)
                  <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#FFFCF8] border border-[#E9DDD2] font-semibold">
                    <i class="fa-solid fa-layer-group text-[#C9A45C] text-[10px]"></i> {{ $kamar->lantai }}
                  </span>
                @endif
              </div>
            @endif

            <!-- RINCIAN JADWAL & BIAYA -->
            <div class="p-5 sm:p-6 space-y-5">
              <div class="rounded-2xl bg-[#FFF8F1] border border-[#E9DDD2] p-4 space-y-2.5 text-xs sm:text-[13px]">
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold text-[#6E5D50]">Check-in</span>
                  <span id="summary-checkin-text" class="font-bold text-[#3B2314] text-right">Belum dipilih</span>
                </div>
                <div class="h-px bg-[#E9DDD2]/80"></div>
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold text-[#6E5D50]">Durasi Sewa</span>
                  <span id="summary-durasi-text" class="font-extrabold text-[#3B2314] bg-[#C9A45C]/25 px-2.5 py-0.5 rounded-full">1 Bulan</span>
                </div>
              </div>

              <div class="space-y-2.5 text-[13px] sm:text-sm tabular-nums">
                <div class="flex justify-between gap-4 text-[#6E5D50]">
                  <span>Subtotal Sewa</span>
                  <span id="summary-subtotal" class="font-bold text-[#3B2314]">Rp 0</span>
                </div>

                <div id="summary-discount-row" class="flex justify-between gap-4 hidden">
                  <span class="text-[#765C55] font-bold">Diskon Promo</span>
                  <span id="summary-discount-amount" class="font-extrabold text-[#C9A45C]">- Rp 0</span>
                </div>

                <div id="summary-ppn-row" class="flex justify-between gap-4 text-[#6E5D50] {{ $ppnRate <= 0 ? 'hidden' : '' }}">
                  <span>PPN ({{ $ppnLabel }}%)</span>
                  <span id="summary-ppn" class="font-bold text-[#3B2314]">+ Rp 0</span>
                </div>
              </div>

              <div class="rounded-2xl bg-[#3B2314] p-4 sm:p-5 text-[#FFF8F1] border border-[#C9A45C]/30 shadow-inner">
                <div class="flex items-center justify-between gap-2">
                  <span class="text-[11px] uppercase tracking-widest text-[#FFF8F1]/75 font-bold">Total Pembayaran</span>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#FFFCF8]/10 text-[#C9A45C]">
                    {{ $ppnRate > 0 ? 'Termasuk PPN' : 'Harga All-In' }}
                  </span>
                </div>
                <div id="summary-grand-total" class="text-2xl sm:text-[28px] font-extrabold text-[#C9A45C] mt-1.5 tabular-nums leading-tight">Rp 0</div>
              </div>

              @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
                <!-- Anti-Bot Turnstile Security Widget -->
                <div class="rounded-2xl bg-[#FFF8F1] border border-[#E9DDD2] p-3 text-center">
                  <div class="flex items-center justify-center gap-1.5 mb-2 text-xs font-bold text-[#6E5D50]">
                    <i class="fa-solid fa-shield-halved text-[#C9A45C]"></i>
                    <span>Verifikasi Keamanan Reservasi</span>
                  </div>
                  <div class="flex justify-center overflow-hidden rounded-lg">
                    <div class="cf-turnstile"
                         data-sitekey="{{ config('services.turnstile.site_key') }}"
                         data-theme="light"
                         data-size="flexible"></div>
                  </div>
                </div>
              @endif

              <!-- Tombol Submit Form (Memicu Review Modal) -->
              <button id="btn-submit-booking" type="button" onclick="triggerBookingReview()"
                class="shine w-full py-4 px-5 bg-[#3B2314] hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] border border-[#C9A45C] font-extrabold rounded-2xl transition-all shadow-lg flex items-center justify-center gap-2.5 active:scale-[.98] text-sm cursor-pointer">
                <span>Konfirmasi & Selesaikan Booking</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
              </button>

              <div class="p-3.5 rounded-xl bg-[#FFF8F1] border border-[#E9DDD2] flex items-start gap-2.5 text-xs text-[#6E5D50] leading-relaxed">
                <i class="fa-solid fa-shield-halved text-[#C9A45C] text-sm mt-0.5 shrink-0"></i>
                <span>Data Anda tersimpan aman. E-tiket & invoice PDF diterbitkan otomatis setelah konfirmasi.</span>
              </div>
            </div>
          </div>
        </aside>

      </div>
    </form>

  </main>

  <!-- MOBILE & TABLET FLOATING ACTION BAR (OTOMATIS SEMBUNYI SAAT TOMBOL UTAMA / FOOTER TERLIHAT) -->
  <aside id="mobile-floating-bar" class="lg:hidden fixed bottom-0 left-0 right-0 z-40 bg-[#FFFCF8]/96 backdrop-blur-md border-t border-[#E9DDD2] py-3 px-4 shadow-[0_-8px_28px_rgba(59,35,20,0.12)]">
    <div class="max-w-2xl mx-auto flex items-center justify-between gap-3">
      <div class="min-w-0">
        <span class="text-[11px] uppercase font-bold tracking-wider text-[#6E5D50] block leading-none">Total Pembayaran</span>
        <div id="mobile-grand-total" class="text-base sm:text-lg font-extrabold text-[#3B2314] mt-1 leading-tight tabular-nums truncate">Rp 0</div>
      </div>
      <button type="button" onclick="document.getElementById('btn-submit-booking').click();"
        class="shine px-4 sm:px-5 py-3 bg-[#3B2314] hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] border border-[#C9A45C] font-extrabold rounded-xl text-xs sm:text-sm shadow-md active:scale-95 flex items-center gap-2 transition-all shrink-0 cursor-pointer">
        <span>Konfirmasi Booking</span>
        <i class="fa-solid fa-arrow-right text-xs"></i>
      </button>
    </div>
  </aside>

  <!-- MODAL REVIEW DATA RESERVASI SEBELUM SUBMIT -->
  <div id="modal-review-booking" 
       onclick="if(event.target.id === 'modal-review-booking') closeReviewModal();"
       class="fixed inset-0 z-[10001] hidden items-center justify-center p-3 sm:p-4 bg-[#3B2314]/75 backdrop-blur-sm overflow-y-auto">
    <div class="bg-[#FFFCF8] w-full max-w-lg rounded-3xl p-5 sm:p-7 shadow-2xl border border-[#E9DDD2] my-auto max-h-[92vh] flex flex-col transform transition-all duration-200">
      
      <!-- HEADER MODAL -->
      <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#E9DDD2]">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-xl bg-[#3B2314] text-[#C9A45C] flex items-center justify-center text-lg shrink-0">
            <i class="fa-solid fa-clipboard-check"></i>
          </div>
          <div>
            <h3 class="jl-serif text-lg sm:text-xl font-bold text-[#3B2314] leading-tight">Periksa Data Reservasi</h3>
            <p class="text-xs text-[#6E5D50] mt-0.5">Pastikan kontak & jadwal sudah sesuai sebelum mengirim.</p>
          </div>
        </div>
        <button type="button" onclick="closeReviewModal()" 
          class="w-9 h-9 rounded-full bg-[#FFF8F1] hover:bg-[#E9DDD2] text-[#765C55] flex items-center justify-center text-sm transition-colors shrink-0 cursor-pointer"
          title="Tutup dialog">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <!-- KONTEN RINCIAN -->
      <div class="overflow-y-auto py-4 space-y-3 pr-1 text-xs sm:text-sm">
        
        <div class="bg-[#FFF8F1] rounded-2xl p-4 border border-[#E9DDD2] space-y-2.5">
          <div class="flex items-center justify-between gap-3 border-b border-[#E9DDD2]/80 pb-2">
            <span class="text-xs font-semibold text-[#6E5D50] shrink-0">Unit Kamar</span>
            <span class="font-extrabold text-[#3B2314] text-right truncate">{{ $kamar->room }} - {{ $namaKosan }}</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-[#6E5D50] shrink-0">Tanggal Check-in</span>
            <span id="review-modal-tanggal" class="font-bold text-[#3B2314] text-right">-</span>
          </div>
          <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-[#6E5D50] shrink-0">Durasi Sewa</span>
            <span id="review-modal-durasi" class="font-extrabold text-[#3B2314] bg-[#C9A45C]/25 px-2.5 py-0.5 rounded-full text-right">-</span>
          </div>
        </div>

        <div class="bg-[#FFFCF8] rounded-2xl p-4 border border-[#E9DDD2] space-y-2.5 shadow-sm">
          <div class="flex items-center justify-between">
            <span class="text-[11px] uppercase tracking-wider font-extrabold text-[#765C55]">
              <i class="fa-solid fa-address-card text-[#C9A45C] mr-1"></i> Data Penerima Tiket
            </span>
            <span class="text-[11px] text-[#3B2314] font-bold bg-[#C9A45C]/20 px-2.5 py-0.5 rounded-full">
              Wajib Aktif
            </span>
          </div>
          <div class="space-y-2 pt-1">
            <div class="flex items-start justify-between gap-3">
              <span class="text-xs font-semibold text-[#6E5D50] shrink-0">Nama Lengkap</span>
              <span id="review-modal-nama" class="font-bold text-[#3B2314] text-right break-words">-</span>
            </div>
            <div class="flex items-start justify-between gap-3">
              <span class="text-xs font-semibold text-[#6E5D50] shrink-0">WhatsApp / HP</span>
              <span id="review-modal-wa" class="font-bold text-[#3B2314] text-right tabular-nums break-words">-</span>
            </div>
            <div class="flex items-start justify-between gap-3">
              <span class="text-xs font-semibold text-[#6E5D50] shrink-0">Email Penerima</span>
              <span id="review-modal-email" class="font-bold text-[#3B2314] text-right break-words text-xs sm:text-sm">-</span>
            </div>
          </div>
        </div>

        <div class="bg-[#3B2314] text-[#FFF8F1] rounded-2xl p-4 space-y-2 shadow-md border border-[#C9A45C]/30">
          <div class="flex items-center justify-between gap-3 text-xs">
            <span class="text-[#FFF8F1]/75 font-semibold shrink-0">Metode Bayar</span>
            <span id="review-modal-metode" class="font-bold text-[#FFF8F1] text-right truncate">-</span>
          </div>
          <div class="flex items-center justify-between gap-3 pt-2 border-t border-[#FFF8F1]/12">
            <span class="text-[11px] uppercase tracking-wider text-[#FFF8F1]/75 font-bold shrink-0">Total Pembayaran</span>
            <span id="review-modal-total" class="text-lg sm:text-xl font-extrabold text-[#C9A45C] text-right tabular-nums">Rp 0</span>
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-[#FFF8F1] border border-[#C9A45C]/50 text-[#3B2314] text-xs leading-relaxed flex items-start gap-2.5">
          <i class="fa-solid fa-circle-info text-[#C9A45C] mt-0.5 shrink-0"></i>
          <span>Invoice resmi dan bukti booking akan diterbitkan segera serta dikirimkan ke email Anda.</span>
        </div>

      </div>

      <!-- FOOTER TOMBOL AKSI -->
      <div class="pt-3 border-t border-[#E9DDD2] grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <button type="button" onclick="cancelReviewAndEdit()"
          class="w-full py-3.5 px-4 bg-[#FFF8F1] hover:bg-[#E9DDD2] text-[#3B2314] font-bold rounded-xl transition-all border border-[#DFD1C3] text-xs sm:text-sm flex items-center justify-center gap-1.5 active:scale-95 cursor-pointer">
          <i class="fa-solid fa-pen-to-square text-xs"></i>
          <span>Ubah Data</span>
        </button>

        <button type="button" id="btn-modal-confirm-submit" onclick="executeFinalBookingSubmit()"
          class="shine w-full py-3.5 px-4 bg-[#3B2314] hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] border border-[#C9A45C] font-extrabold rounded-xl transition-all shadow-md text-xs sm:text-sm flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
          <span>Ya, Lanjutkan Booking</span>
          <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>
      </div>

    </div>
  </div>

  <!-- MODAL POP-UP FAILED BOOKING / VALIDATION ERROR -->
  @if (session('failed') || (isset($errors) && $errors->any()))
    <div id="flash-failed-modal" class="fixed inset-0 bg-[#3B2314]/75 backdrop-blur-sm z-[10002] flex items-center justify-center p-4">
      <div class="bg-[#FFFCF8] w-full max-w-md rounded-3xl p-6 sm:p-8 shadow-2xl relative space-y-5 border border-[#E9DDD2]">
        <button type="button" onclick="closeFailedModal()"
          class="absolute top-5 right-5 w-9 h-9 rounded-full bg-[#FFF8F1] flex items-center justify-center text-[#765C55] hover:bg-[#E9DDD2] transition-colors cursor-pointer">
          <i class="fa-solid fa-xmark text-sm"></i>
        </button>

        <div class="text-center">
          <div class="w-16 h-16 rounded-2xl bg-[#D99AA8]/15 text-[#C95B72] flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-circle-xmark text-3xl"></i>
          </div>
          <h3 class="jl-serif text-2xl font-bold text-[#3B2314]">Booking Belum Berhasil</h3>
          <div class="text-xs sm:text-sm text-[#6E5D50] mt-3 leading-6 space-y-1.5 text-left bg-[#FFF8F1] border border-[#E9DDD2] rounded-2xl p-4">
            @if (session('failed'))
              <p class="flex items-start gap-2">
                <i class="fa-solid fa-circle-exclamation text-[#C95B72] mt-1 shrink-0"></i>
                <span>{{ session('failed') }}</span>
              </p>
            @endif
            @if (isset($errors) && $errors->any())
              @foreach ($errors->all() as $err)
                <p class="flex items-start gap-2">
                  <i class="fa-solid fa-circle-exclamation text-[#C95B72] mt-1 shrink-0"></i>
                  <span>{{ $err }}</span>
                </p>
              @endforeach
            @endif
          </div>
        </div>

        <button type="button" onclick="closeFailedModal()"
          class="w-full py-3.5 bg-[#3B2314] hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] font-extrabold rounded-xl transition-all shadow-md active:scale-95 text-xs sm:text-sm cursor-pointer">
          Tutup & Perbaiki Data
        </button>
      </div>
    </div>
  @endif

  @include('frontend.footer')

  <!-- Flatpickr JS & Locale ID -->
  <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
  <script src="https://npmcdn.com/flatpickr/dist/l10n/id.js"></script>

  <script>
    let currentPaymentType = '{{ $defaultPaymentType }}';
    const defaultCashCode = @json($cashCode);
    const ppnRateVal = parseFloat(@json($ppnRate)) || 0;
    const allPaymentMethods = @json($methodsList->keyBy('code'));
    let uploadedFileBase64 = '';
    let fpInstance = null;
    let activeStepIndex = 0;
    let toastTimer = null;

    const kamarPriceData = @json($kamar->priceKamar);
    const cumulativeDiscountVal = parseFloat("{{ $kamar->cumulative_discount ?? 0 }}") || 0;
    const bookedRanges = @json($bookedRanges);
    const firstAvailableDateStr = "{{ $firstAvailableDate }}";

    function showToast(message, type = 'info') {
      const toast = document.getElementById('booking-toast');
      const icon = document.getElementById('booking-toast-icon');
      const text = document.getElementById('booking-toast-text');
      if (!toast || !text) return;

      text.textContent = message;
      if (icon) {
        if (type === 'error') {
          icon.className = 'fa-solid fa-circle-exclamation text-[#D99AA8] text-base shrink-0';
        } else if (type === 'success') {
          icon.className = 'fa-solid fa-circle-check text-[#C9A45C] text-base shrink-0';
        } else {
          icon.className = 'fa-solid fa-circle-info text-[#C9A45C] text-base shrink-0';
        }
      }

      toast.classList.remove('hidden');
      toast.classList.add('flex');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => {
        toast.classList.add('hidden');
        toast.classList.remove('flex');
      }, 3600);
    }

    function setFieldError(inputId, errorId, message) {
      const input = document.getElementById(inputId);
      const errEl = document.getElementById(errorId);
      if (input) {
        input.classList.toggle('is-invalid', Boolean(message));
        input.classList.toggle('is-valid', !message && Boolean(input.value?.trim()));
      }
      if (errEl) {
        if (message) {
          errEl.textContent = message;
          errEl.classList.remove('hidden');
        } else {
          errEl.textContent = '';
          errEl.classList.add('hidden');
        }
      }
    }

    function adjustDuration(inputId, delta) {
      const el = document.getElementById(inputId);
      if (!el) return;
      const current = parseInt(el.value, 10) || 0;
      const next = Math.max(0, current + delta);
      el.value = next;
      calculateRealtimePrice();
      refreshStepperState();
    }

    function updateCheckinSummary() {
      const el = document.getElementById('summary-checkin-text');
      const tanggalVal = document.getElementById('input-tanggal')?.value.trim() || '';
      if (!el) return;
      if (!tanggalVal) {
        el.textContent = 'Belum dipilih';
        return;
      }
      el.textContent = formatReviewIndonesianDate(tanggalVal);
    }

    function selectQuickDate(dateStr) {
      if (fpInstance) {
        fpInstance.setDate(dateStr, true);
        fpInstance.jumpToDate(dateStr);
      }
      setFieldError('input-tanggal', 'err-input-tanggal', '');
      updateCheckinSummary();
      refreshStepperState();
    }

    const BOOKING_DRAFT_KEY = 'jumala_booking_draft_{{ $kamar->id }}';
    const HAS_SERVER_OLD_INPUT = @json($errors->any() || session('failed') || old('name') || old('telp') || old('email') || old('start_date') || old('payment_method'));

    function addMonthsNoOverflowJs(dateObj, monthsToAdd) {
      const target = new Date(dateObj.getTime());
      const origDay = target.getDate();
      target.setDate(1);
      target.setMonth(target.getMonth() + monthsToAdd);
      const maxDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
      target.setDate(Math.min(origDay, maxDay));
      return target;
    }

    function calculateProjectedEndDateStr(startStr) {
      if (!startStr) return null;
      const parts = startStr.split('-').map(n => parseInt(n, 10));
      if (parts.length !== 3 || parts.some(isNaN)) return null;

      const tahun = Math.max(0, parseInt(document.getElementById('durasi-tahun')?.value, 10) || 0);
      const bulan = Math.max(0, parseInt(document.getElementById('durasi-bulan')?.value, 10) || 0);
      const minggu = Math.max(0, parseInt(document.getElementById('durasi-minggu')?.value, 10) || 0);
      const hari = Math.max(0, parseInt(document.getElementById('durasi-hari')?.value, 10) || 0);
      if (tahun + bulan + minggu + hari <= 0) return null;

      let endObj = new Date(parts[0], parts[1] - 1, parts[2]);
      if (tahun > 0) endObj = addMonthsNoOverflowJs(endObj, tahun * 12);
      if (bulan > 0) endObj = addMonthsNoOverflowJs(endObj, bulan);
      if (minggu > 0 || hari > 0) endObj.setDate(endObj.getDate() + (minggu * 7) + hari);

      const y = endObj.getFullYear();
      const m = String(endObj.getMonth() + 1).padStart(2, '0');
      const d = String(endObj.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    }

    function findDateRangeOverlap(startStr) {
      const endStr = calculateProjectedEndDateStr(startStr);
      if (!startStr || !endStr || !Array.isArray(bookedRanges)) return null;
      for (const r of bookedRanges) {
        if (r && r.from && r.to && startStr <= r.to && endStr >= r.from) {
          return r;
        }
      }
      return null;
    }

    function validateClientDateOverlapInline() {
      const startStr = document.getElementById('input-tanggal')?.value.trim() || '';
      if (!startStr) return true;
      const conflict = findDateRangeOverlap(startStr);
      if (conflict) {
        setFieldError('input-tanggal', 'err-input-tanggal', `Rentang durasi sewa bertabrakan dengan jadwal terisi (${conflict.from} s/d ${conflict.to}). Silakan pilih tanggal lain atau kurangi durasi.`);
        return false;
      }
      setFieldError('input-tanggal', 'err-input-tanggal', '');
      return true;
    }

    function saveBookingDraft() {
      try {
        const draft = {
          name: document.getElementById('input-nama')?.value || '',
          telp: document.getElementById('input-wa')?.value || '',
          email: document.getElementById('input-email')?.value || '',
          start_date: document.getElementById('input-tanggal')?.value || '',
          start_time: document.getElementById('input-jam')?.value || '',
          bulan: document.getElementById('durasi-bulan')?.value || '',
          tahun: document.getElementById('durasi-tahun')?.value || '',
          payment_type: currentPaymentType || 'transfer',
          payment_method: document.getElementById('input-payment-method')?.value || ''
        };
        sessionStorage.setItem(BOOKING_DRAFT_KEY, JSON.stringify(draft));
      } catch (e) {}
    }

    function restoreBookingDraftIfNeeded() {
      if (HAS_SERVER_OLD_INPUT) return;
      try {
        const raw = sessionStorage.getItem(BOOKING_DRAFT_KEY);
        if (!raw) return;
        const draft = JSON.parse(raw);
        if (!draft || typeof draft !== 'object') return;

        const fieldMap = {
          'input-nama': draft.name,
          'input-wa': draft.telp,
          'input-email': draft.email,
          'input-jam': draft.start_time,
          'durasi-bulan': draft.bulan,
          'durasi-tahun': draft.tahun,
        };
        Object.entries(fieldMap).forEach(([id, val]) => {
          const el = document.getElementById(id);
          if (el && !el.value && val !== undefined && val !== '') {
            el.value = val;
          }
        });

        if (draft.start_date && fpInstance && !document.getElementById('input-tanggal')?.value) {
          fpInstance.setDate(draft.start_date, true);
        }

        if (draft.payment_method && allPaymentMethods[draft.payment_method]) {
          const m = allPaymentMethods[draft.payment_method];
          if (m.type === 'cash') {
            selectPaymentOption('cod');
          } else {
            const selectBank = document.getElementById('select-bank');
            if (selectBank) selectBank.value = m.code;
            selectPaymentOption('transfer');
          }
        }
      } catch (e) {}
    }

    document.addEventListener("DOMContentLoaded", function() {
      fpInstance = flatpickr("#input-tanggal", {
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "j F Y",
        minDate: "today",
        locale: "id",
        disable: bookedRanges,
        defaultDate: @json(old('start_date')) || null,
        appendTo: document.body,
        position: "auto left",
        onReady: function(selectedDates, dateStr, instance) {
          if (instance.altInput) {
            instance.altInput.className = "input-scl w-full pl-11 pr-10 py-3 rounded-xl font-bold cursor-pointer";
          }
          if (firstAvailableDateStr) {
            instance.jumpToDate(firstAvailableDateStr);
          }
          attachFlatpickrSwipe(instance);
          updateCheckinSummary();
        },
        onChange: function() {
          validateClientDateOverlapInline();
          updateCheckinSummary();
          refreshStepperState();
          saveBookingDraft();
        },
        onOpen: function(selectedDates, dateStr, instance) {
          if (!instance.selectedDates.length && firstAvailableDateStr) {
            instance.jumpToDate(firstAvailableDateStr);
          }
        }
      });

      function attachFlatpickrSwipe(instance) {
        if (!instance || !instance.calendarContainer) return;
        const container = instance.calendarContainer;
        let startX = 0;
        let endX = 0;

        container.addEventListener('touchstart', function(e) {
          startX = e.changedTouches[0].screenX;
        }, { passive: true });

        container.addEventListener('touchend', function(e) {
          endX = e.changedTouches[0].screenX;
          const deltaX = endX - startX;
          if (Math.abs(deltaX) > 35) {
            if (deltaX < 0) {
              instance.changeMonth(1);
            } else {
              instance.changeMonth(-1);
            }
          }
        }, { passive: true });
      }

      const durationInputs = ['durasi-jam', 'durasi-hari', 'durasi-minggu', 'durasi-bulan', 'durasi-tahun'];
      durationInputs.forEach(id => {
        const inputEl = document.getElementById(id);
        if (inputEl) {
          inputEl.addEventListener('input', () => {
            calculateRealtimePrice();
            validateClientDateOverlapInline();
            refreshStepperState();
            saveBookingDraft();
          });
        }
      });

      ['input-nama', 'input-wa', 'input-email', 'input-jam'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', () => {
          if (id === 'input-nama' && el.value.trim()) setFieldError('input-nama', 'err-input-nama', '');
          if (id === 'input-wa' && el.value.trim()) setFieldError('input-wa', 'err-input-wa', '');
          if (id === 'input-email' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim())) setFieldError('input-email', 'err-input-email', '');
          if (id === 'input-jam') updateCheckinSummary();
          refreshStepperState();
          saveBookingDraft();
        });
      });

      selectPaymentOption(currentPaymentType);
      restoreBookingDraftIfNeeded();
      calculateRealtimePrice();
      toggleQrisDisplay();
      updateCheckinSummary();
      validateClientDateOverlapInline();
      refreshStepperState();

      // Auto-hide mobile floating bar when main submit CTA or footer enters viewport
      const floatingBar = document.getElementById('mobile-floating-bar');
      const submitBtn = document.getElementById('btn-submit-booking');
      const footerEl = document.querySelector('.jl-footer');

      if (floatingBar && 'IntersectionObserver' in window) {
        const visibleTargets = new Set();
        const observer = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              visibleTargets.add(entry.target);
            } else {
              visibleTargets.delete(entry.target);
            }
          });
          floatingBar.classList.toggle('is-hidden-bar', visibleTargets.size > 0);
        }, { threshold: 0.08 });

        if (submitBtn) observer.observe(submitBtn);
        if (footerEl) observer.observe(footerEl);
      }

      // Intercept native submit (misal tekan Enter) agar diarahkan ke modal review, bukan mengunci tombol permanen
      const bookingForm = document.getElementById('booking-form');
      if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
          if (!isFinalBookingSubmitting) {
            e.preventDefault();
            triggerBookingReview();
          }
        });
      }
    });

    function calculateRealtimePrice() {
      const bulan = Math.max(0, parseInt(document.getElementById('durasi-bulan')?.value, 10) || 0);
      const tahun = Math.max(0, parseInt(document.getElementById('durasi-tahun')?.value, 10) || 0);

      // Highlight duration cards that have quantity > 0
      const cardBulan = document.getElementById('card-durasi-bulan');
      const cardTahun = document.getElementById('card-durasi-tahun');
      if (cardBulan) {
        cardBulan.classList.toggle('border-2', bulan > 0);
        cardBulan.classList.toggle('border-[#C9A45C]', bulan > 0);
        cardBulan.classList.toggle('bg-[#FFF8F1]', bulan > 0);
        cardBulan.classList.toggle('border', bulan === 0);
        cardBulan.classList.toggle('border-[#E9DDD2]', bulan === 0);
        cardBulan.classList.toggle('bg-[#FFFCF8]', bulan === 0);
      }
      if (cardTahun) {
        cardTahun.classList.toggle('border-2', tahun > 0);
        cardTahun.classList.toggle('border-[#C9A45C]', tahun > 0);
        cardTahun.classList.toggle('bg-[#FFF8F1]', tahun > 0);
        cardTahun.classList.toggle('border', tahun === 0);
        cardTahun.classList.toggle('border-[#E9DDD2]', tahun === 0);
        cardTahun.classList.toggle('bg-[#FFFCF8]', tahun === 0);
      }

      if (bulan + tahun > 0) {
        setFieldError('', 'err-durasi', '');
      }

      const durationMap = {
        'bulan': bulan,
        'tahun': tahun
      };

      const filledCategories = Object.keys(durationMap).filter(cat => durationMap[cat] > 0);
      const isSingleInput = filledCategories.length === 1;
      const isMultipleInputs = filledCategories.length > 1;

      let totalBasePrice = 0;
      let totalDiscountAmount = 0;
      let durationTexts = [];

      function getCategoryPriceAndDiscount(categoryName) {
        if (!kamarPriceData || !Array.isArray(kamarPriceData)) {
          return { price: 0, discount: 0 };
        }

        const key = categoryName.toLowerCase().trim();
        const found = kamarPriceData.find(item => {
          const itemCat = (item.kategori || '').toLowerCase().trim();
          return itemCat === key || itemCat.startsWith(key) || key.startsWith(itemCat);
        });

        if (found) {
          return {
            price: parseFloat(found.price) || 0,
            discount: parseFloat(found.discount) || 0
          };
        }

        return { price: 0, discount: 0 };
      }

      Object.keys(durationMap).forEach(cat => {
        const qty = durationMap[cat];
        if (qty > 0) {
          const label = cat.charAt(0).toUpperCase() + cat.slice(1);
          durationTexts.push(`${qty} ${label}`);

          const pInfo = getCategoryPriceAndDiscount(cat);
          const categorySubtotal = pInfo.price * qty;
          totalBasePrice += categorySubtotal;

          if (isSingleInput) {
            let discVal = pInfo.discount;
            if (discVal <= 0 && cat === 'bulan') {
              discVal = cumulativeDiscountVal;
            }
            if (discVal > 0) {
              totalDiscountAmount = discVal <= 100
                ? (categorySubtotal * discVal) / 100
                : discVal * qty;
            }
          }
        }
      });

      if (isMultipleInputs && cumulativeDiscountVal > 0) {
        totalDiscountAmount = cumulativeDiscountVal <= 100
          ? (totalBasePrice * cumulativeDiscountVal) / 100
          : cumulativeDiscountVal;
      }

      if (totalDiscountAmount > totalBasePrice) {
        totalDiscountAmount = totalBasePrice;
      }

      const priceAfterDiscount = Math.max(0, totalBasePrice - totalDiscountAmount);
      const ppnAmount = ppnRateVal > 0 ? Math.round(priceAfterDiscount * (ppnRateVal / 100)) : 0;
      const grandTotal = Math.round(priceAfterDiscount + ppnAmount);

      const ppnRow = document.getElementById('summary-ppn-row');
      if (ppnRow) {
        ppnRow.classList.toggle('hidden', ppnRateVal <= 0);
      }

      const durasiTextElem = document.getElementById('summary-durasi-text');
      const subtotalElem = document.getElementById('summary-subtotal');
      const ppnElem = document.getElementById('summary-ppn');
      const grandTotalElem = document.getElementById('summary-grand-total');

      if (durasiTextElem) {
        durasiTextElem.textContent = durationTexts.length > 0 ? durationTexts.join(', ') : '0 Durasi';
      }

      if (subtotalElem) {
        subtotalElem.textContent = formatRupiah(totalBasePrice);
      }

      const discountRow = document.getElementById('summary-discount-row');
      const discountAmountText = document.getElementById('summary-discount-amount');
      if (discountRow) {
        if (totalDiscountAmount > 0) {
          discountRow.classList.remove('hidden');
          if (discountAmountText) {
            discountAmountText.textContent = `- ${formatRupiah(totalDiscountAmount)}`;
          }
        } else {
          discountRow.classList.add('hidden');
        }
      }

      if (ppnElem) {
        ppnElem.textContent = `+ ${formatRupiah(ppnAmount)}`;
      }

      if (grandTotalElem) {
        grandTotalElem.textContent = formatRupiah(grandTotal);
      }

      const mobileGrandTotal = document.getElementById('mobile-grand-total');
      if (mobileGrandTotal) {
        mobileGrandTotal.textContent = formatRupiah(grandTotal);
      }

      const bankNominal = document.getElementById('bank-nominal-transfer');
      if (bankNominal) {
        bankNominal.textContent = formatRupiah(grandTotal);
      }

      const hiddenTotalPrice = document.getElementById('input-hidden-total-price');
      if (hiddenTotalPrice) {
        hiddenTotalPrice.value = String(Math.round(grandTotal));
      }
    }

    function formatRupiah(number) {
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
      }).format(number);
    }

    window.addEventListener('load', () => {
      const loader = document.getElementById('page-loader');
      if (loader) {
        loader.style.width = '100%';
        setTimeout(() => {
          loader.style.opacity = '0';
        }, 400);
      }
      toggleQrisDisplay();
      refreshStepperState();
    });

    function toggleQrisDisplay() {
      const selectBank = document.getElementById('select-bank');
      const qrisDisplay = document.getElementById('qris-display');
      const bankCard = document.getElementById('bank-transfer-card');
      const bankBadge = document.getElementById('bank-badge-name');
      const bankNameLabel = document.getElementById('bank-name-label');
      const bankAccNo = document.getElementById('bank-account-number');
      const bankAccHolder = document.getElementById('bank-account-holder');
      const bankInstructions = document.getElementById('bank-instructions-text');
      const optionalQrContainer = document.getElementById('bank-optional-qr-container');
      const optionalQrImg = document.getElementById('bank-optional-qr-img');

      const qrisImageEl = document.getElementById('qris-image-el');
      const qrisReadyBox = document.getElementById('qris-ready-box');
      const qrisMissingBox = document.getElementById('qris-missing-box');
      const qrisVerifiedBadge = document.getElementById('qris-verified-badge');
      const qrisTitleLabel = document.getElementById('qris-title-label');
      const qrisInstructionsLabel = document.getElementById('qris-instructions-label');
      const btnDownloadQris = document.getElementById('btn-download-qris');

      if (!selectBank) return;

      const code = selectBank.value;
      const method = allPaymentMethods[code];
      if (!method) return;

      if (method.type === 'qris') {
        if (qrisDisplay) qrisDisplay.classList.remove('hidden');
        if (bankCard) bankCard.classList.add('hidden');

        if (qrisTitleLabel) qrisTitleLabel.textContent = `Scan & bayar via ${method.name}`;
        if (qrisInstructionsLabel && method.instructions) {
          qrisInstructionsLabel.textContent = method.instructions;
        }

        const qrSrc = method.qr_image_url || '';
        const hasQr = Boolean(qrSrc);
        if (qrisReadyBox) qrisReadyBox.classList.toggle('hidden', !hasQr);
        if (qrisMissingBox) qrisMissingBox.classList.toggle('hidden', hasQr);
        if (qrisVerifiedBadge) {
          qrisVerifiedBadge.classList.toggle('hidden', !hasQr);
          qrisVerifiedBadge.classList.toggle('inline-flex', hasQr);
        }
        if (qrisImageEl) qrisImageEl.src = hasQr ? qrSrc : '';
        if (btnDownloadQris) {
          btnDownloadQris.href = hasQr ? qrSrc : '#';
          btnDownloadQris.download = `QRIS-${method.code}.png`;
        }
      } else {
        if (qrisDisplay) qrisDisplay.classList.add('hidden');
        if (bankCard) {
          bankCard.classList.remove('hidden');
          if (bankBadge) bankBadge.textContent = method.bank_code || method.code.toUpperCase().slice(0, 4);
          if (bankNameLabel) bankNameLabel.textContent = `Transfer ${method.name}`;
          if (bankAccNo) bankAccNo.textContent = method.account_number || '-';
          if (bankAccHolder) bankAccHolder.textContent = method.account_holder ? `a/n ${method.account_holder}` : '';
          if (bankInstructions && method.instructions) {
            bankInstructions.textContent = method.instructions;
          }

          if (method.qr_image_url && optionalQrContainer && optionalQrImg) {
            optionalQrImg.src = method.qr_image_url;
            optionalQrContainer.classList.remove('hidden');
          } else if (optionalQrContainer) {
            optionalQrContainer.classList.add('hidden');
          }
        }
      }
    }

    function copyToClipboard(text, btnId, successMsg) {
      const cleanText = text.replace(/[^0-9]/g, '') || text.trim();
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(cleanText)
          .then(() => showBtnFeedback(btnId, successMsg))
          .catch(() => fallbackClipboardCopy(cleanText, btnId, successMsg));
      } else {
        fallbackClipboardCopy(cleanText, btnId, successMsg);
      }
    }

    function copyNominalTransfer() {
      const hiddenPrice = document.getElementById('input-hidden-total-price');
      const numericNominal = hiddenPrice ? Math.round(parseFloat(hiddenPrice.value) || 0) : 0;
      copyToClipboard(String(numericNominal), 'btn-copy-nominal', 'Tersalin');
    }

    function fallbackClipboardCopy(text, btnId, successMsg) {
      const ta = document.createElement("textarea");
      ta.value = text;
      ta.style.position = "fixed";
      ta.style.left = "-999999px";
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      try {
        document.execCommand('copy');
        showBtnFeedback(btnId, successMsg);
      } catch (e) {}
      document.body.removeChild(ta);
    }

    function showBtnFeedback(btnId, msg) {
      const btn = document.getElementById(btnId);
      if (!btn) return;
      const span = btn.querySelector('span');
      const icon = btn.querySelector('i');
      if (span) {
        const orig = span.textContent;
        const origIcon = icon ? icon.className : '';
        span.textContent = msg || 'Tersalin';
        if (icon) icon.className = 'fa-solid fa-check text-[11px]';
        btn.classList.add('bg-[#C9A45C]', 'text-[#3B2314]');
        showToast('Berhasil disalin ke clipboard.', 'success');
        setTimeout(() => {
          span.textContent = orig;
          if (icon) icon.className = origIcon;
          btn.classList.remove('bg-[#C9A45C]', 'text-[#3B2314]');
        }, 2000);
      }
    }

    function scrollToSection(id) {
      const element = document.getElementById(id);
      if (element) {
        const offset = 104;
        const top = element.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({
          top,
          behavior: 'smooth'
        });
      }
    }

    function getStepCompletionStatus() {
      const nama = document.getElementById('input-nama')?.value.trim() || '';
      const wa = document.getElementById('input-wa')?.value.trim() || '';
      const email = document.getElementById('input-email')?.value.trim() || '';
      const step1Done = Boolean(nama && wa && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email));

      const bulan = parseInt(document.getElementById('durasi-bulan')?.value, 10) || 0;
      const tahun = parseInt(document.getElementById('durasi-tahun')?.value, 10) || 0;
      const tanggal = document.getElementById('input-tanggal')?.value.trim() || '';
      const step2Done = (bulan + tahun) > 0 && Boolean(tanggal);

      const fileBukti = document.getElementById('file-bukti');
      const hasProof = Boolean(fileBukti && fileBukti.files && fileBukti.files.length > 0);
      const step3Done = currentPaymentType === 'cod' || hasProof;

      return [step1Done, step2Done, step3Done];
    }

    function refreshStepperState() {
      const completion = getStepCompletionStatus();
      const ids = ['step-btn-1', 'step-btn-2', 'step-btn-3'];

      ids.forEach((btnId, idx) => {
        const btn = document.getElementById(btnId);
        if (!btn) return;
        const badge = btn.querySelector('.step-badge');
        const kicker = btn.querySelector('.step-kicker');
        const label = btn.querySelector('.step-label');
        const statusEl = btn.querySelector('.step-status');

        const isDone = completion[idx];
        const isActive = idx === activeStepIndex;

        if (badge) {
          if (isDone) {
            badge.className = 'step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#C9A45C] text-[#3B2314] border border-[#C9A45C] flex items-center justify-center text-xs sm:text-sm font-extrabold shadow-sm shrink-0 transition-all';
            badge.innerHTML = '<i class="fa-solid fa-check"></i>';
          } else if (isActive) {
            badge.className = 'step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#3B2314] text-[#C9A45C] border border-[#C9A45C]/60 flex items-center justify-center text-xs sm:text-sm font-extrabold shadow-sm shrink-0 transition-all';
            badge.textContent = String(idx + 1);
          } else {
            badge.className = 'step-badge w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#F4ECE3] text-[#765C55] border border-[#E9DDD2] flex items-center justify-center text-xs sm:text-sm font-extrabold shrink-0 transition-all';
            badge.textContent = String(idx + 1);
          }
        }

        if (kicker) {
          kicker.style.color = (isDone || isActive) ? '#C9A45C' : '#8E7B6D';
        }
        if (label) {
          label.style.color = (isDone || isActive) ? '#3B2314' : '#6E5D50';
        }
        if (statusEl) {
          if (isDone) {
            statusEl.textContent = 'Selesai';
            statusEl.style.color = '#765C55';
          } else if (isActive) {
            statusEl.textContent = 'Sedang diisi';
            statusEl.style.color = '#3B2314';
          } else {
            statusEl.textContent = 'Menunggu';
            statusEl.style.color = '#8E7B6D';
          }
        }
      });

      const line1 = document.getElementById('step-line-1');
      const line2 = document.getElementById('step-line-2');
      if (line1) line1.style.backgroundColor = completion[0] ? '#C9A45C' : '#E9DDD2';
      if (line2) line2.style.backgroundColor = completion[1] ? '#C9A45C' : '#E9DDD2';
    }

    window.addEventListener('scroll', () => {
      const sections = ['sec-data-diri', 'sec-durasi', 'sec-pembayaran'];
      const scrollPosition = window.scrollY + 210;
      let nextActive = 0;

      sections.forEach((secId, idx) => {
        const el = document.getElementById(secId);
        if (el && scrollPosition >= el.offsetTop) {
          nextActive = idx;
        }
      });

      if (nextActive !== activeStepIndex) {
        activeStepIndex = nextActive;
        refreshStepperState();
      }
    }, { passive: true });

    function selectPaymentOption(type) {
      currentPaymentType = type;

      const optTransfer = document.getElementById('opt-transfer');
      const optCod = document.getElementById('opt-cod');
      const transferContainer = document.getElementById('transfer-method-container');
      const codContainer = document.getElementById('cod-method-container');

      const transferRadio = optTransfer?.querySelector('i.fa-circle-check, i.fa-circle');
      const codRadio = optCod?.querySelector('i.fa-circle-check, i.fa-circle');

      if (type === 'transfer') {
        if (optTransfer) optTransfer.className = "payment-option p-4 sm:p-5 rounded-2xl border-2 border-[#3B2314] bg-[#FFF8F1] text-left shadow-sm";
        if (optCod) optCod.className = "payment-option p-4 sm:p-5 rounded-2xl border border-[#DFD1C3] bg-[#FFFCF8] text-left";

        if (transferRadio) transferRadio.className = "fa-solid fa-circle-check text-[#C9A45C] text-lg shrink-0 mt-0.5";
        if (codRadio) codRadio.className = "fa-regular fa-circle text-[#9E8C7E] text-lg shrink-0 mt-0.5";

        if (transferContainer) transferContainer.classList.remove('hidden');
        if (codContainer) codContainer.classList.add('hidden');

        const selectBank = document.getElementById('select-bank');
        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = selectBank ? selectBank.value : 'transfer';
        }
      } else {
        if (optCod) optCod.className = "payment-option p-4 sm:p-5 rounded-2xl border-2 border-[#3B2314] bg-[#FFF8F1] text-left shadow-sm";
        if (optTransfer) optTransfer.className = "payment-option p-4 sm:p-5 rounded-2xl border border-[#DFD1C3] bg-[#FFFCF8] text-left";

        if (codRadio) codRadio.className = "fa-solid fa-circle-check text-[#C9A45C] text-lg shrink-0 mt-0.5";
        if (transferRadio) transferRadio.className = "fa-regular fa-circle text-[#9E8C7E] text-lg shrink-0 mt-0.5";

        if (transferContainer) transferContainer.classList.add('hidden');
        if (codContainer) codContainer.classList.remove('hidden');

        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = defaultCashCode;
        }
      }

      refreshStepperState();
      saveBookingDraft();
    }

    function updateSelectedBank(val) {
      if (currentPaymentType === 'transfer') {
        const paymentInput = document.getElementById('input-payment-method');
        if (paymentInput) {
          paymentInput.value = val;
        }
        saveBookingDraft();
      }
    }

    function handleFileUpload(event) {
      const file = event.target.files[0];
      const dropzone = document.getElementById('upload-dropzone');

      if (file) {
        if (file.size > 5 * 1024 * 1024) {
          showToast('Ukuran file maksimal 5 MB.', 'error');
          setFieldError('', 'err-file-bukti', 'Ukuran file melebihi batas maksimal 5 MB.');
          event.target.value = '';
          return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
          uploadedFileBase64 = e.target.result;

          document.getElementById('upload-placeholder').classList.add('hidden');
          const previewContainer = document.getElementById('upload-preview');
          previewContainer.classList.remove('hidden');
          previewContainer.classList.add('flex');

          if (dropzone) {
            dropzone.classList.remove('border-[#C95B72]');
            dropzone.classList.add('border-[#C9A45C]');
          }

          document.getElementById('preview-img').src = uploadedFileBase64;
          const sizeKb = Math.max(1, Math.round(file.size / 1024));
          document.getElementById('preview-filename').textContent = `${file.name} (${sizeKb} KB)`;
          setFieldError('', 'err-file-bukti', '');
          refreshStepperState();
          showToast('Bukti pembayaran berhasil dilampirkan.', 'success');
        };

        reader.readAsDataURL(file);
      }
    }

    function closeFailedModal() {
      const modal = document.getElementById('flash-failed-modal');
      if (modal) {
        modal.remove();
      }
    }

    const revealElements = document.querySelectorAll('.reveal');
    const revealOnScroll = () => {
      const windowHeight = window.innerHeight;
      revealElements.forEach((el, index) => {
        if (el.getBoundingClientRect().top < windowHeight - 40) {
          el.style.transitionDelay = `${Math.min(index * 40, 200)}ms`;
          el.classList.add('active');
        }
      });
    };

    let isFinalBookingSubmitting = false;

    function formatReviewIndonesianDate(dateStr) {
      if (!dateStr) return '-';
      const parts = dateStr.split('-');
      if (parts.length !== 3) return dateStr;
      const year = parts[0];
      const monthIdx = parseInt(parts[1], 10) - 1;
      const day = parseInt(parts[2], 10);
      const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
      const jamVal = document.getElementById('input-jam')?.value || '13:00';
      return `${day} ${months[monthIdx] || ''} ${year} (${jamVal} WIB)`;
    }

    function getReviewPaymentMethodLabel() {
      if (currentPaymentType === 'cod') {
        const cashM = Object.values(allPaymentMethods).find(m => m.type === 'cash');
        return cashM ? cashM.name : 'Bayar di Tempat (COD / Tunai)';
      }
      const bankSelect = document.getElementById('select-bank');
      const selectedBankVal = bankSelect ? bankSelect.value : '';
      if (allPaymentMethods[selectedBankVal]) {
        const m = allPaymentMethods[selectedBankVal];
        if (m.type === 'qris') {
          return m.name;
        }
        return `${m.name} (${m.account_number || 'Transfer'})`;
      }
      return 'Transfer Online';
    }

    function validateBookingFormBeforeReview() {
      const namaInput = document.getElementById('input-nama');
      const waInput = document.getElementById('input-wa');
      const emailInput = document.getElementById('input-email');
      const tanggalInput = document.getElementById('input-tanggal');

      if (!namaInput || !namaInput.value.trim()) {
        setFieldError('input-nama', 'err-input-nama', 'Nama lengkap penyewa wajib diisi.');
        showToast('Silakan isi Nama Lengkap penyewa terlebih dahulu.', 'error');
        scrollToSection('sec-data-diri');
        if (namaInput) namaInput.focus();
        return false;
      }

      const waRegex = /^(\+62|62|0)[0-9\s\-]{7,18}$/;
      if (!waInput || !waInput.value.trim()) {
        setFieldError('input-wa', 'err-input-wa', 'Nomor WhatsApp aktif wajib diisi.');
        showToast('Silakan isi Nomor WhatsApp / HP aktif terlebih dahulu.', 'error');
        scrollToSection('sec-data-diri');
        if (waInput) waInput.focus();
        return false;
      }
      if (!waRegex.test(waInput.value.trim())) {
        setFieldError('input-wa', 'err-input-wa', 'Gunakan nomor HP Indonesia yang valid (misal: 08123456789).');
        showToast('Format nomor WhatsApp tidak valid. Gunakan awalan 08 / +62.', 'error');
        scrollToSection('sec-data-diri');
        waInput.focus();
        return false;
      }

      if (!emailInput || !emailInput.value.trim()) {
        setFieldError('input-email', 'err-input-email', 'Alamat email aktif wajib diisi.');
        showToast('Silakan isi Alamat Email untuk pengiriman invoice & tiket.', 'error');
        scrollToSection('sec-data-diri');
        if (emailInput) emailInput.focus();
        return false;
      }

      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(emailInput.value.trim())) {
        setFieldError('input-email', 'err-input-email', 'Format alamat email tidak valid.');
        showToast('Format alamat email tidak valid. Mohon periksa kembali.', 'error');
        scrollToSection('sec-data-diri');
        emailInput.focus();
        return false;
      }

      const bulanVal = parseInt(document.getElementById('durasi-bulan')?.value, 10) || 0;
      const tahunVal = parseInt(document.getElementById('durasi-tahun')?.value, 10) || 0;
      if (bulanVal + tahunVal <= 0) {
        setFieldError('', 'err-durasi', 'Pilih minimal 1 bulan atau 1 tahun masa sewa.');
        showToast('Durasi sewa harus minimal 1 bulan atau 1 tahun.', 'error');
        scrollToSection('sec-durasi');
        return false;
      }

      if (!tanggalInput || !tanggalInput.value.trim()) {
        setFieldError('input-tanggal', 'err-input-tanggal', 'Tanggal check-in wajib dipilih.');
        showToast('Silakan pilih Tanggal Mulai Masuk terlebih dahulu.', 'error');
        scrollToSection('sec-durasi');
        if (fpInstance && fpInstance.altInput) fpInstance.altInput.focus();
        return false;
      }

      if (!validateClientDateOverlapInline()) {
        showToast('Rentang durasi sewa bertabrakan dengan jadwal kamar yang sudah terisi.', 'error');
        scrollToSection('sec-durasi');
        if (fpInstance && fpInstance.altInput) fpInstance.altInput.focus();
        return false;
      }

      if (currentPaymentType === 'transfer') {
        const selectBank = document.getElementById('select-bank');
        const selectedMethod = selectBank ? allPaymentMethods[selectBank.value] : null;
        if (selectedMethod && selectedMethod.type === 'qris' && !selectedMethod.qr_image_url) {
          showToast('Metode QRIS ini belum memiliki gambar barcode resmi. Pilih Transfer Bank atau COD.', 'error');
          scrollToSection('sec-pembayaran');
          if (selectBank) selectBank.focus();
          return false;
        }

        const fileBukti = document.getElementById('file-bukti');
        if (!fileBukti || !fileBukti.files || fileBukti.files.length === 0) {
          setFieldError('', 'err-file-bukti', 'Foto bukti transfer wajib dilampirkan untuk pembayaran online.');
          showToast('Silakan unggah foto bukti transfer pembayaran terlebih dahulu.', 'error');
          scrollToSection('sec-pembayaran');
          return false;
        }
      }

      @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
        const turnstileInput = document.querySelector('#booking-form [name="cf-turnstile-response"]');
        if (turnstileInput && !turnstileInput.value) {
          showToast('Harap selesaikan verifikasi keamanan bot (Turnstile) terlebih dahulu.', 'error');
          return false;
        }
      @endif

      return true;
    }

    function triggerBookingReview() {
      if (!validateBookingFormBeforeReview()) {
        return;
      }

      const namaVal = document.getElementById('input-nama')?.value.trim() || '-';
      const waVal = document.getElementById('input-wa')?.value.trim() || '-';
      const emailVal = document.getElementById('input-email')?.value.trim() || '-';
      const tanggalVal = document.getElementById('input-tanggal')?.value.trim() || '';
      const durasiText = document.getElementById('summary-durasi-text')?.textContent.trim() || '1 Bulan';
      const grandTotalText = document.getElementById('summary-grand-total')?.textContent.trim() || 'Rp 0';

      document.getElementById('review-modal-nama').textContent = namaVal;
      document.getElementById('review-modal-wa').textContent = waVal;
      document.getElementById('review-modal-email').textContent = emailVal;
      document.getElementById('review-modal-tanggal').textContent = formatReviewIndonesianDate(tanggalVal);
      document.getElementById('review-modal-durasi').textContent = durasiText;
      document.getElementById('review-modal-metode').textContent = getReviewPaymentMethodLabel();
      document.getElementById('review-modal-total').textContent = grandTotalText;

      const modal = document.getElementById('modal-review-booking');
      if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
      }
    }

    function closeReviewModal() {
      const modal = document.getElementById('modal-review-booking');
      if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
      }
    }

    function cancelReviewAndEdit() {
      closeReviewModal();
      scrollToSection('sec-data-diri');
      setTimeout(() => {
        const namaInput = document.getElementById('input-nama');
        if (namaInput) namaInput.focus();
      }, 450);
    }

    function executeFinalBookingSubmit() {
      if (isFinalBookingSubmitting) return;
      isFinalBookingSubmitting = true;

      const modalSubmitBtn = document.getElementById('btn-modal-confirm-submit');
      const sidebarSubmitBtn = document.getElementById('btn-submit-booking');

      if (modalSubmitBtn) {
        modalSubmitBtn.disabled = true;
        modalSubmitBtn.classList.add('opacity-75', 'cursor-not-allowed');
        modalSubmitBtn.innerHTML = `
          <svg class="animate-spin mr-2 h-4 w-4 text-[#FFF8F1] inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
          </svg>
          <span>Memproses Reservasi...</span>
        `;
      }

      if (sidebarSubmitBtn) {
        sidebarSubmitBtn.disabled = true;
        sidebarSubmitBtn.classList.add('opacity-75', 'cursor-not-allowed');
      }

      const bookingForm = document.getElementById('booking-form');
      if (bookingForm) {
        try { sessionStorage.removeItem(BOOKING_DRAFT_KEY); } catch (e) {}
        bookingForm.submit();
      }
    }

    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
      bookingForm.addEventListener('submit', function(e) {
        if (!isFinalBookingSubmitting) {
          e.preventDefault();
          triggerBookingReview();
        }
      });
    }

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closeReviewModal();
      }
    });

    window.addEventListener('scroll', revealOnScroll, { passive: true });
    window.addEventListener('load', revealOnScroll);
  </script>
</body>
</html>
