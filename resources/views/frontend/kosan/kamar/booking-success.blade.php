<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bukti Reservasi - #BOOK-{{ str_pad($tamu->id, 5, '0', STR_PAD_LEFT) }} - Jumala Living</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="icon" href="{{ asset('logo.jpeg') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <style>
    :root {
      --brown: #3B2314;
      --red: #D99AA8;
      --yellow: #C9A45C;
      --green: #C9A45C;
      --cream: #FFF8F1;
      --line: #E9DDD2;
    }

    body {
      background:
        radial-gradient(circle at 10% 10%, rgba(201,164,92,.12), transparent 25rem),
        radial-gradient(circle at 90% 40%, rgba(118,92,85,.07), transparent 28rem),
        radial-gradient(circle at 50% 90%, rgba(142,123,109,.06), transparent 26rem),
        var(--cream);
      font-family: inherit;
    }

    .ticket-perforation {
      background-image: radial-gradient(circle at 0 50%, transparent 12px, #FFFCF8 13px),
                        radial-gradient(circle at 100% 50%, transparent 12px, #FFFCF8 13px);
    }

    .shine {
      position: relative;
      overflow: hidden;
    }
    .shine::after {
      content: '';
      position: absolute;
      top: -50%;
      left: -60%;
      width: 40%;
      height: 200%;
      background: linear-gradient(
        to right,
        rgba(255,252,248,0) 0%,
        rgba(255,252,248,0.3) 50%,
        rgba(255,252,248,0) 100%
      );
      transform: rotate(25deg);
      animation: shineAnimation 4s infinite;
    }
    @keyframes shineAnimation {
      0% { left: -60%; }
      20% { left: 140%; }
      100% { left: 140%; }
    }
  </style>
</head>

<body class="bg-[#FFF8F1] text-[#3B2314] font-sans antialiased overflow-x-clip min-h-screen flex flex-col justify-between">

  @include('frontend.navbar')

  <main class="flex-grow max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-8 pb-16 w-full">

    <!-- BREADCRUMBS -->
    <nav class="flex items-center gap-2 text-xs text-[#8E7B6D] mb-6">
      <a href="{{ route('home') }}" class="hover:text-[#D99AA8] transition-colors">Beranda</a>
      <i class="fa-solid fa-chevron-right text-[10px] text-[#E9DDD2]"></i>
      <a href="{{ route('kosan.index') }}" class="hover:text-[#D99AA8] transition-colors">Katalog Kos</a>
      <i class="fa-solid fa-chevron-right text-[10px] text-[#E9DDD2]"></i>
      <span class="text-[#3B2314] font-bold">Bukti Booking</span>
    </nav>

    <!-- SUCCESS HERO HEADER -->
    <div class="text-center mb-8">
      @if($tamu->status === 'approved')
        <div class="inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-[#C9A45C]/15 text-[#C9A45C] border-2 border-[#C9A45C]/80 shadow-lg mb-4">
          <i class="fa-solid fa-check text-2xl sm:text-3xl"></i>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#C9A45C]/15 text-[#C9A45C] text-xs font-black uppercase tracking-wider mb-2">
          <i class="fa-solid fa-circle-check"></i> Reservasi Terkonfirmasi
        </div>

        <h1 class="text-2xl sm:text-4xl font-black text-[#3B2314] tracking-tight">
          Bukti Reservasi & e-Ticket
        </h1>
        <p class="text-xs sm:text-sm text-[#8E7B6D] mt-2 max-w-md mx-auto leading-relaxed">
          Selamat, <strong>{{ $tamu->name }}</strong>! Reservasi Anda telah disetujui dan siap digunakan untuk check-in.
        </p>
      @elseif($tamu->status === 'reject')
        <div class="inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-[#D99AA8]/15 text-[#C95B72] border-2 border-[#D99AA8] shadow-lg mb-4">
          <i class="fa-solid fa-circle-xmark text-2xl sm:text-3xl"></i>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#D99AA8]/20 text-[#C95B72] text-xs font-black uppercase tracking-wider mb-2">
          <i class="fa-solid fa-ban"></i> Reservasi Ditolak / Dibatalkan
        </div>

        <h1 class="text-2xl sm:text-4xl font-black text-[#3B2314] tracking-tight">
          Status Permohonan Reservasi
        </h1>
        <p class="text-xs sm:text-sm text-[#8E7B6D] mt-2 max-w-md mx-auto leading-relaxed">
          Halo <strong>{{ $tamu->name }}</strong>, mohon maaf permohonan reservasi Anda saat ini berstatus <strong>Ditolak / Dibatalkan</strong>.
        </p>

        <div class="mt-5 max-w-xl mx-auto p-4 rounded-2xl bg-[#FFFCF8] border border-[#D99AA8] text-left shadow-sm">
          <div class="flex items-start gap-3">
            <i class="fa-solid fa-circle-exclamation text-[#C95B72] text-base mt-0.5 shrink-0"></i>
            <div class="text-xs text-[#3B2314] leading-relaxed">
              <strong class="block mb-1">Alasan Penolakan / Pembatalan:</strong>
              <p class="text-[#765C55]">
                {{ $tamu->rejection_reason ?: 'Permohonan reservasi belum dapat disetujui atau telah melewati batas waktu konfirmasi pembayaran.' }}
              </p>
              <a href="{{ url('/#pilihan-kamar') }}" class="inline-flex items-center gap-1.5 mt-3 px-3.5 py-2 rounded-xl bg-[#3B2314] text-[#FFF8F1] font-bold hover:bg-[#C9A45C] hover:text-[#3B2314] transition-colors">
                <i class="fa-solid fa-door-open"></i>
                <span>Pilih Jadwal / Kamar Lain</span>
              </a>
            </div>
          </div>
        </div>
      @else
        <div class="inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-[#C9A45C]/10 text-[#C9A45C] border-2 border-[#C9A45C]/80 shadow-lg mb-4 animate-bounce motion-reduce:animate-none">
          <i class="fa-solid fa-check text-2xl sm:text-3xl"></i>
        </div>

        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#C9A45C]/10 text-[#C9A45C] text-xs font-black uppercase tracking-wider mb-2">
          <i class="fa-solid fa-shield-halved"></i> Reservasi Berhasil Diajukan
        </div>

        <h1 class="text-2xl sm:text-4xl font-black text-[#3B2314] tracking-tight">
          Bukti Reservasi & e-Ticket
        </h1>
        <p class="text-xs sm:text-sm text-[#8E7B6D] mt-2 max-w-md mx-auto leading-relaxed">
          Terima kasih, <strong>{{ $tamu->name }}</strong>! Rincian pemesanan Anda telah tersimpan rapi dalam sistem kami.
        </p>
      @endif
    </div>

    <!-- FLASH MESSAGE -->
    @if(session('success'))
      <div class="mb-6 p-4 rounded-2xl bg-[#C9A45C]/10 border border-[#C9A45C]/30 text-[#C9A45C] text-xs sm:text-sm font-semibold flex items-center gap-3">
        <i class="fa-solid fa-circle-check text-base shrink-0"></i>
        <span>{{ session('success') }}</span>
      </div>
    @endif

    <!-- MAIN E-TICKET CARD -->
    <div class="bg-[#FFFCF8] rounded-[2.5rem] border border-[#E9DDD2] shadow-xl overflow-hidden mb-8">
      
      <!-- TICKET TOP BAR -->
      <div class="bg-[#3B2314] p-6 sm:p-8 text-[#FFF8F1] relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-[#C9A45C]/10 rounded-full blur-2xl"></div>
        <div class="absolute -left-10 -top-10 w-40 h-40 bg-[#D99AA8]/10 rounded-full blur-2xl"></div>

        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 relative z-10">
          <div>
            <span class="text-[10px] uppercase font-black tracking-widest text-[#C9A45C] block mb-1">Kode Booking Resmi</span>
            <div class="flex items-center gap-3">
              <span id="booking-code-text" class="text-2xl sm:text-3xl font-black tracking-wider text-[#FFF8F1]">
                #BOOK-{{ str_pad($tamu->id, 5, '0', STR_PAD_LEFT) }}
              </span>
              <button
                type="button"
                id="btn-copy-code"
                onclick="copyBookingCode('#BOOK-{{ str_pad($tamu->id, 5, '0', STR_PAD_LEFT) }}')"
                class="px-3 py-1.5 rounded-xl bg-[#FFFCF8]/10 hover:bg-[#FFFCF8]/20 border border-[#FFF8F1]/15 text-xs text-[#FFF8F1] font-bold transition-all flex items-center gap-1.5 active:scale-95"
                title="Salin Kode Booking"
              >
                <i class="fa-regular fa-copy"></i>
                <span id="copy-btn-text">Salin</span>
              </button>
            </div>
          </div>

          <div class="sm:text-right">
            <span class="text-[10px] uppercase font-bold tracking-wider text-[#FFF8F1]/60 block mb-1">Status Reservasi</span>
            @if($tamu->status === 'approved')
              <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#C9A45C]/20 text-[#C9A45C] border border-[#C9A45C]/30 text-xs font-black uppercase">
                <i class="fa-solid fa-circle-check"></i> Terkonfirmasi
              </span>
            @elseif($tamu->status === 'reject')
              <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#D99AA8]/20 text-[#D99AA8] border border-[#D99AA8]/40 text-xs font-black uppercase">
                <i class="fa-solid fa-circle-xmark"></i> Ditolak / Batal
              </span>
            @else
              <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#C9A45C]/20 text-[#C9A45C] border border-[#C9A45C]/30 text-xs font-black uppercase">
                <i class="fa-solid fa-clock"></i> Menunggu Verifikasi
              </span>
            @endif
          </div>
        </div>
      </div>

      <!-- TICKET BODY: 2 COLUMNS -->
      <div class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">

        <!-- COLUMN 1: GUEST & SCHEDULE -->
        <div class="space-y-6">
          <!-- GUEST DETAILS -->
          <div class="bg-[#FFF8F1] p-5 rounded-2xl border border-[#E9DDD2]">
            <h3 class="text-xs font-black uppercase tracking-wider text-[#8E7B6D] mb-3 flex items-center gap-2">
              <i class="fa-solid fa-user text-[#D99AA8]"></i> Data Penyewa
            </h3>
            <div class="space-y-2.5 text-xs">
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">Nama Lengkap</span>
                <span class="font-extrabold text-[#3B2314] text-right">{{ $tamu->name }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">No. WhatsApp</span>
                <span class="font-extrabold text-[#3B2314] text-right">{{ $tamu->telp }}</span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">Email Konfirmasi</span>
                <span class="font-extrabold text-[#3B2314] text-right">{{ $tamu->email }}</span>
              </div>
            </div>
          </div>

          <!-- SCHEDULE DETAILS -->
          <div class="bg-[#FFF8F1] p-5 rounded-2xl border border-[#E9DDD2]">
            <h3 class="text-xs font-black uppercase tracking-wider text-[#8E7B6D] mb-3 flex items-center gap-2">
              <i class="fa-solid fa-calendar-days text-[#C9A45C]"></i> Jadwal Hunian
            </h3>
            <div class="space-y-2.5 text-xs">
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">Check-In</span>
                <span class="font-extrabold text-[#3B2314] text-right">
                  {{ \Carbon\Carbon::parse($tamu->start_date)->translatedFormat('d F Y') }}
                  <span class="text-[#D99AA8] font-black">({{ $tamu->start_time }})</span>
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">Check-Out</span>
                <span class="font-extrabold text-[#3B2314] text-right">
                  {{ \Carbon\Carbon::parse($tamu->end_date)->translatedFormat('d F Y') }}
                </span>
              </div>
              <div class="flex justify-between">
                <span class="text-[#8E7B6D]">Tanggal Reservasi</span>
                <span class="font-semibold text-[#8E7B6D] text-right">
                  {{ \Carbon\Carbon::parse($tamu->created_at ?? now())->translatedFormat('d F Y, H:i') }} WIB
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- COLUMN 2: ROOM & PAYMENT SUMMARY -->
        <div class="space-y-6">
          <!-- ROOM CARD -->
          @php
            $kamar = $tamu->productKamarKosan;
            $kosan = $kamar ? $kamar->productKosan : null;
            $kamarImg = $kamar && $kamar->productKamarImageKosan ? $kamar->productKamarImageKosan->first() : null;
          @endphp
          <div class="bg-[#FFF8F1] p-5 rounded-2xl border border-[#E9DDD2]">
            <h3 class="text-xs font-black uppercase tracking-wider text-[#8E7B6D] mb-3 flex items-center gap-2">
              <i class="fa-solid fa-door-closed text-[#C9A45C]"></i> Informasi Kamar & Properti
            </h3>
            <div class="flex gap-4 items-center">
              <div class="w-16 h-16 rounded-xl bg-[#E9DDD2] overflow-hidden shrink-0 border border-[#E9DDD2]">
                @if($kamarImg)
                  <img src="{{ asset('storage/' . $kamarImg->image) }}" alt="{{ $kamar->room }}" class="w-full h-full object-cover">
                @else
                  <div class="w-full h-full flex items-center justify-center text-[#8E7B6D]">
                    <i class="fa-solid fa-bed text-xl"></i>
                  </div>
                @endif
              </div>
              <div>
                <h4 class="font-black text-sm text-[#3B2314]">{{ $kamar->room ?? 'Unit Kamar' }}</h4>
                <p class="text-xs text-[#8E7B6D] mt-0.5">{{ $kosan->title ?? 'Jumala Living' }}</p>
                <span class="inline-flex items-center gap-1 text-[11px] text-[#8E7B6D] mt-1">
                  <i class="fa-solid fa-location-dot text-[#D99AA8] text-[10px]"></i>
                  {{ $kosan->wilayah ?? 'Lokasi Terdaftar' }}
                </span>
              </div>
            </div>
          </div>

          <!-- PAYMENT SUMMARY -->
          <div class="bg-[#3B2314] p-5 rounded-2xl text-[#FFF8F1]">
            <h3 class="text-xs font-black uppercase tracking-wider text-[#C9A45C] mb-3 flex items-center gap-2">
              <i class="fa-solid fa-receipt"></i> Rincian Pembayaran
            </h3>
            <div class="space-y-2 text-xs">
              <div class="flex justify-between text-[#FFF8F1]/70">
                <span>Metode Pembayaran</span>
                <span class="font-bold text-[#FFF8F1]">{{ $tamu->payment_method_label }}</span>
              </div>
              <div class="flex justify-between text-[#FFF8F1]/70">
                <span>Status Verifikasi</span>
                @if($tamu->status === 'approved')
                  <span class="font-bold text-[#C9A45C]">LUNAS / DISETUJUI</span>
                @elseif($tamu->status === 'reject')
                  <span class="font-bold text-[#D99AA8]">DITOLAK / DIBATALKAN</span>
                @else
                  <span class="font-bold text-[#C9A45C]">MENUNGGU VERIFIKASI</span>
                @endif
              </div>
              @if(!is_null($tamu->base_price))
                <div class="flex justify-between text-[#FFF8F1]/70">
                  <span>Subtotal Sewa</span>
                  <span class="font-semibold text-[#FFF8F1]">Rp {{ number_format((float) $tamu->base_price, 0, ',', '.') }}</span>
                </div>
                @if((float) ($tamu->discount_amount ?? 0) > 0)
                  <div class="flex justify-between text-[#C9A45C]">
                    <span>Diskon / Promo</span>
                    <span class="font-semibold">- Rp {{ number_format((float) $tamu->discount_amount, 0, ',', '.') }}</span>
                  </div>
                @endif
                @if((float) ($tamu->ppn_amount ?? 0) > 0)
                  <div class="flex justify-between text-[#FFF8F1]/70">
                    <span>PPN ({{ rtrim(rtrim(number_format((float) ($tamu->ppn_percentage ?? 0), 2, ',', ''), '0'), ',') }}%)</span>
                    <span class="font-semibold text-[#FFF8F1]">+ Rp {{ number_format((float) $tamu->ppn_amount, 0, ',', '.') }}</span>
                  </div>
                @endif
              @endif
              <div class="h-px bg-[#FFFCF8]/15 my-2"></div>
              <div class="flex justify-between items-baseline pt-1">
                <span class="text-xs font-bold text-[#FFF8F1]/80">Total Tagihan:</span>
                <span class="text-xl sm:text-2xl font-black text-[#C9A45C]">
                  Rp {{ number_format($tamu->total_price, 0, ',', '.') }}
                </span>
              </div>
            </div>
          </div>
        </div>

      </div>

      <!-- ACTION BUTTONS SECTION -->
      <div class="p-6 sm:p-8 bg-[#FFF8F1] border-t border-[#E9DDD2]">
        <div class="flex flex-col md:flex-row flex-wrap md:flex-nowrap gap-3 items-stretch md:items-center justify-between">
          
          <!-- PDF INVOICE DOWNLOAD -->
          <a
            href="{{ route('booking.download.invoice', $tamu->access_token) }}"
            target="_blank"
            class="shine w-full md:w-auto px-6 py-3.5 bg-[#3B2314] hover:bg-[#2A180D] text-[#FFF8F1] font-extrabold text-xs sm:text-sm rounded-2xl transition-all shadow-md active:scale-95 flex items-center justify-center gap-2.5"
          >
            <i class="fa-solid fa-file-pdf text-base"></i>
            <span>Unduh Bukti Invoice PDF</span>
          </a>

          @php
            $waMessage = "Halo Admin Jumala Living,\nSaya ingin mengonfirmasi booking kamar kos:\n\n"
              . "• Kode Booking: #BOOK-" . str_pad($tamu->id, 5, '0', STR_PAD_LEFT) . "\n"
              . "• Nama Penyewa: " . $tamu->name . "\n"
              . "• Properti: " . ($kosan->title ?? 'Jumala Living') . " (" . ($kamar->room ?? '-') . ")\n"
              . "• Check-in: " . \Carbon\Carbon::parse($tamu->start_date)->translatedFormat('d M Y') . " (" . $tamu->start_time . ")\n"
              . "• Total: Rp " . number_format($tamu->total_price, 0, ',', '.') . "\n\n"
              . "Mohon bantuannya untuk verifikasi. Terima kasih!";
            $waNumberSuccess = \App\Support\ContactHelper::whatsappFromSocials($globalSosmed ?? []);
            $waUrl = "https://wa.me/" . $waNumberSuccess . "?text=" . rawurlencode($waMessage);
          @endphp

          <!-- WHATSAPP CONFIRMATION BUTTON -->
          <a
            href="{{ $waUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="w-full md:w-auto px-6 py-3.5 bg-[#C9A45C] hover:bg-[#B89042] text-[#3B2314] font-extrabold text-xs sm:text-sm rounded-2xl transition-all shadow-md active:scale-95 flex items-center justify-center gap-2.5"
          >
            <i class="fa-brands fa-whatsapp text-base"></i>
            <span>Konfirmasi ke WhatsApp Admin</span>
          </a>

          <!-- BACK TO HOME BUTTON -->
          <a
            href="{{ route('home') }}"
            class="w-full md:w-auto px-5 py-3.5 bg-[#FFFCF8] hover:bg-[#E9DDD2] text-[#3B2314] border border-[#E9DDD2] font-extrabold text-xs sm:text-sm rounded-2xl transition-all active:scale-95 flex items-center justify-center gap-2"
          >
            <i class="fa-solid fa-house text-xs"></i>
            <span>Beranda</span>
          </a>

        </div>
      </div>

    </div>

    <!-- NEXT STEPS / INFORMATION CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
      <div class="bg-[#FFFCF8] p-5 rounded-2xl border border-[#E9DDD2] shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-[#D99AA8]/10 text-[#D99AA8] flex items-center justify-center text-base mb-3">
          <i class="fa-solid fa-envelope-circle-check"></i>
        </div>
        <h4 class="font-extrabold text-xs text-[#3B2314]">Cek Kotak Masuk Email</h4>
        <p class="text-[11px] text-[#8E7B6D] mt-1 leading-relaxed">
          @if($tamu->status === 'approved')
            Salinan bukti persetujuan resmi &amp; kwitansi PDF lunas telah dikirimkan ke email <strong>{{ $tamu->email }}</strong>.
          @elseif($tamu->status === 'reject')
            Pemberitahuan status penolakan reservasi telah dikirimkan ke email <strong>{{ $tamu->email }}</strong>.
          @else
            Tanda terima permohonan reservasi telah dikirim ke email <strong>{{ $tamu->email }}</strong>. Kwitansi PDF resmi akan dikirim otomatis setelah pembayaran diverifikasi admin.
          @endif
        </p>
      </div>

      <div class="bg-[#FFFCF8] p-5 rounded-2xl border border-[#E9DDD2] shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-[#C9A45C]/10 text-[#C9A45C] flex items-center justify-center text-base mb-3">
          <i class="fa-solid fa-headset"></i>
        </div>
        <h4 class="font-extrabold text-xs text-[#3B2314]">Verifikasi Cepat</h4>
        <p class="text-[11px] text-[#8E7B6D] mt-1 leading-relaxed">
          Admin kami akan memeriksa kelengkapan pembayaran dan menghubungi Anda dalam 1x24 jam untuk serah terima kunci.
        </p>
      </div>

      <div class="bg-[#FFFCF8] p-5 rounded-2xl border border-[#E9DDD2] shadow-sm">
        <div class="w-10 h-10 rounded-xl bg-[#C9A45C]/15 text-[#3B2314] flex items-center justify-center text-base mb-3">
          <i class="fa-solid fa-key"></i>
        </div>
        <h4 class="font-extrabold text-xs text-[#3B2314]">Check-In Tanpa Ribet</h4>
        <p class="text-[11px] text-[#8E7B6D] mt-1 leading-relaxed">
          Cukup tunjukkan kode booking <strong>#BOOK-{{ str_pad($tamu->id, 5, '0', STR_PAD_LEFT) }}</strong> kepada petugas kos saat tiba di lokasi.
        </p>
      </div>
    </div>

  </main>

  @include('frontend.footer')

  <!-- JAVASCRIPT COPY FUNCTION -->
  <script>
    function copyBookingCode(code) {
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(code).then(showCopiedFeedback).catch(() => fallbackCopy(code));
      } else {
        fallbackCopy(code);
      }
    }

    function fallbackCopy(text) {
      const textArea = document.createElement("textarea");
      textArea.value = text;
      textArea.style.position = "fixed";
      textArea.style.left = "-999999px";
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();
      try {
        document.execCommand('copy');
        showCopiedFeedback();
      } catch (err) {
        alert("Gagal menyalin kode booking.");
      }
      document.body.removeChild(textArea);
    }

    function showCopiedFeedback() {
      const btn = document.getElementById('btn-copy-code');
      const textSpan = document.getElementById('copy-btn-text');
      if (btn && textSpan) {
        const originalText = textSpan.textContent;
        textSpan.textContent = 'Tersalin! ✅';
        btn.classList.add('bg-[#C9A45C]', 'text-[#FFF8F1]');
        setTimeout(() => {
          textSpan.textContent = originalText;
          btn.classList.remove('bg-[#C9A45C]', 'text-[#FFF8F1]');
        }, 2000);
      }
    }
  </script>

</body>
</html>
