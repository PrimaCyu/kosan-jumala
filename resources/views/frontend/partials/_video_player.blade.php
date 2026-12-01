@php
    $embed = $videoEmbed ?? null;
    $eyebrow = $eyebrow ?? 'Video Tour';
    $heading = $heading ?? 'Lihat Suasana Secara Langsung';
    $subtitle = $subtitle ?? 'Tonton video review singkat untuk melihat kondisi ruangan dan lingkungan secara nyata.';
    $compact = $compact ?? false;
    $poster = $poster ?? null;
    $videoDomId = 'jl-video-' . substr(md5((string) ($embed['src'] ?? $heading)), 0, 8);
@endphp

@if($embed)
<div class="bg-[#FFFCF8] rounded-[1.75rem] border border-[#E9DDD2] shadow-sm overflow-hidden">
    {{-- Header Bar --}}
    <div class="p-5 sm:p-6 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#E9DDD2]">
        <div>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[.18em] text-[#8A6520]">
                <i class="fa-solid fa-clapperboard"></i>
                {{ $eyebrow }}
            </span>
            <h3 class="{{ $compact ? 'text-xl sm:text-2xl' : 'text-2xl sm:text-3xl' }} font-bold text-[#3B2314] mt-1 leading-tight">
                {{ $heading }}
            </h3>
            @if(!empty($subtitle))
                <p class="text-sm text-[#5C493D] mt-1">{{ $subtitle }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFF8F1] border border-[#E9DDD2] text-[#5C493D] text-xs font-bold">
                <i class="fa-solid fa-play text-[#8A6520] text-[11px]"></i>
                <span>{{ $embed['label'] }}</span>
            </span>
            @if(($embed['provider'] ?? '') !== 'upload' && !empty($embed['original_url']))
                <a href="{{ $embed['original_url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#3B2314] hover:bg-[#5A3524] text-[#FFF8F1] text-xs font-bold transition-colors shadow-sm min-h-[44px] sm:min-h-0">
                    <span>Buka Link</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            @endif
        </div>
    </div>

    {{-- Video Player Stage --}}
    <div class="p-4 sm:p-6 bg-[#FFF8F1]/60">
        @if($embed['type'] === 'file')
            <div id="{{ $videoDomId }}-layout" class="grid grid-cols-1 gap-6 items-center">
                <div id="{{ $videoDomId }}-frame" class="relative w-full aspect-video rounded-2xl overflow-hidden bg-[#2C190E] shadow-lg border border-[#3B2314]/15 group">
                    <video
                        id="{{ $videoDomId }}"
                        controls
                        playsinline
                        preload="metadata"
                        @if($poster) poster="{{ $poster }}" @endif
                        class="w-full h-full object-cover block"
                    >
                        <source src="{{ $embed['src'] }}" type="{{ $embed['mime'] ?? 'video/mp4' }}">
                        Browser Anda tidak mendukung pemutar video HTML5.
                        <a href="{{ $embed['src'] }}" target="_blank" rel="noopener noreferrer" class="underline text-[#C9A45C]">Unduh video di sini</a>.
                    </video>

                    <button
                        type="button"
                        data-video-play-btn="{{ $videoDomId }}"
                        aria-label="Putar {{ $heading }}"
                        class="absolute inset-0 m-auto w-16 h-16 rounded-full bg-[#3B2314]/85 hover:bg-[#C9A45C] text-[#FFF8F1] hover:text-[#3B2314] border-2 border-[#C9A45C] flex items-center justify-center shadow-2xl transition-all cursor-pointer"
                    >
                        <i class="fa-solid fa-play text-xl ml-0.5"></i>
                    </button>
                </div>

                <div id="{{ $videoDomId }}-portrait-info" class="hidden space-y-3 text-center lg:text-left px-2">
                    <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[.18em] text-[#8A6520]">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        Video Tour Portrait
                    </span>
                    <h4 class="jl-serif text-2xl sm:text-3xl font-semibold text-[#3B2314]">
                        {{ $heading }}
                    </h4>
                    @if(!empty($subtitle))
                        <p class="text-sm leading-7 text-[#5C493D] max-w-md mx-auto lg:mx-0">
                            {{ $subtitle }}
                        </p>
                    @endif
                </div>
            </div>

            <script>
                (function () {
                    const video = document.getElementById('{{ $videoDomId }}');
                    const playBtn = document.querySelector('[data-video-play-btn="{{ $videoDomId }}"]');
                    const frame = document.getElementById('{{ $videoDomId }}-frame');
                    const layout = document.getElementById('{{ $videoDomId }}-layout');
                    const portraitInfo = document.getElementById('{{ $videoDomId }}-portrait-info');
                    if (!video) return;

                    video.addEventListener('loadedmetadata', function () {
                        if (video.videoWidth > 0 && video.videoHeight > video.videoWidth) {
                            layout?.classList.add('lg:grid-cols-[300px_1fr]');
                            frame?.classList.remove('aspect-video');
                            frame?.classList.add('aspect-[9/16]', 'max-w-[300px]', 'mx-auto');
                            portraitInfo?.classList.remove('hidden');
                        }
                    });

                    if (playBtn) {
                        playBtn.addEventListener('click', function () {
                            video.play().catch(() => {});
                        });
                        video.addEventListener('play', () => playBtn.classList.add('hidden'));
                        video.addEventListener('pause', () => {
                            if (video.currentTime === 0 || video.ended) {
                                playBtn.classList.remove('hidden');
                            }
                        });
                        video.addEventListener('ended', () => playBtn.classList.remove('hidden'));
                    }
                })();
            </script>
        @elseif($embed['type'] === 'iframe')
            @if(!empty($embed['is_vertical']))
                <div class="grid lg:grid-cols-[300px_1fr] gap-6 items-center">
                    <div class="w-full max-w-[300px] mx-auto aspect-[9/16] rounded-2xl overflow-hidden shadow-xl bg-[#2C190E] border border-[#3B2314]/15">
                        <iframe
                            src="{{ $embed['src'] }}"
                            title="{{ $heading }}"
                            class="w-full h-full border-0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                            loading="lazy"
                        ></iframe>
                    </div>
                    <div class="space-y-3 text-center lg:text-left px-2">
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[.18em] text-[#8A6520]">
                            <i class="fa-solid fa-clapperboard"></i>
                            {{ $eyebrow }}
                        </span>
                        <h4 class="jl-serif text-2xl sm:text-3xl font-semibold text-[#3B2314]">
                            {{ $heading }}
                        </h4>
                        @if(!empty($subtitle))
                            <p class="text-sm leading-7 text-[#5C493D] max-w-md mx-auto lg:mx-0">
                                {{ $subtitle }}
                            </p>
                        @endif
                    </div>
                </div>
            @else
                <div class="w-full aspect-video rounded-2xl overflow-hidden bg-[#2C190E] shadow-lg border border-[#3B2314]/15">
                    <iframe
                        src="{{ $embed['src'] }}"
                        title="{{ $heading }}"
                        class="w-full h-full border-0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                        loading="lazy"
                    ></iframe>
                </div>
            @endif
        @else
            <div class="rounded-2xl bg-[#3B2314] text-[#FFF8F1] p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between gap-5 shadow-lg">
                <div class="flex items-center gap-4 text-center sm:text-left">
                    <div class="w-14 h-14 rounded-2xl bg-[#D99AA8] text-[#3B2314] flex items-center justify-center text-xl shadow-lg shrink-0">
                        <i class="fa-solid fa-play"></i>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-widest font-bold text-[#C9A45C]">Tautan Video Eksternal</p>
                        <h4 class="text-base sm:text-lg font-bold mt-0.5">Tonton Video {{ $heading }}</h4>
                        <p class="text-xs text-[#FFF8F1]/80 mt-1 break-all line-clamp-1">{{ $embed['original_url'] }}</p>
                    </div>
                </div>
                <a href="{{ $embed['original_url'] }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="px-5 py-3 bg-[#C9A45C] hover:bg-[#FFFCF8] text-[#3B2314] text-sm font-bold rounded-xl shadow-md transition-all flex items-center gap-2 shrink-0 min-h-[44px]">
                    <i class="fa-solid fa-play text-xs"></i>
                    <span>Putar Video</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                </a>
            </div>
        @endif
    </div>
</div>
@endif
