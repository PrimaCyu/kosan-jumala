{{-- Kontrol input video global (toggle mode, deteksi provider, preview lokal) + anti double-submit untuk form [data-submit-loading]. --}}
<script>
// Global Video Input Controller (Mode Toggle, Provider Detection & Local Preview)
(function () {
  function detectVideoProvider(url) {
    if (!url) return null;
    if (/(youtube\.com|youtu\.be)/i.test(url)) return /\/shorts\//i.test(url) ? 'YouTube Shorts' : 'YouTube';
    if (/vimeo\.com/i.test(url)) return 'Vimeo';
    if (/drive\.google\.com/i.test(url)) return 'Google Drive';
    if (/tiktok\.com/i.test(url)) return 'TikTok';
    if (/instagram\.com/i.test(url)) return 'Instagram';
    if (/\.(mp4|webm|ogg|ogv|mov)(\?.*)?$/i.test(url)) return 'Video Langsung (Direct)';
    if (/^https?:\/\//i.test(url)) return 'Tautan Video Eksternal';
    return null;
  }

  document.addEventListener('change', function (e) {
    if (e.target && e.target.classList.contains('video-mode-radio')) {
      const group = e.target.closest('.video-input-group');
      if (!group) return;
      const mode = e.target.value;
      const linkPanel = group.querySelector('.video-panel-link');
      const uploadPanel = group.querySelector('.video-panel-upload');
      if (linkPanel) linkPanel.classList.toggle('d-none', mode !== 'link');
      if (uploadPanel) uploadPanel.classList.toggle('d-none', mode !== 'upload');
      return;
    }

    if (e.target && e.target.classList.contains('video-file-input')) {
      const group = e.target.closest('.video-input-group');
      if (!group) return;
      const previewWrap = group.querySelector('.video-file-preview');
      const metaBadge   = group.querySelector('.video-file-meta');
      const player      = group.querySelector('.video-local-preview-player');
      const file        = e.target.files && e.target.files[0];

      if (!file) {
        if (previewWrap) previewWrap.classList.add('d-none');
        if (player) player.removeAttribute('src');
        return;
      }

      const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
      if (file.size > 50 * 1024 * 1024) {
        alert('Ukuran file video melebihi batas maksimal 50 MB. Gunakan file lebih kecil atau gunakan opsi Link Video.');
        e.target.value = '';
        if (previewWrap) previewWrap.classList.add('d-none');
        return;
      }

      if (metaBadge) {
        metaBadge.textContent = `${file.name} (${sizeMb} MB)`;
      }
      if (player) {
        if (player.dataset.objectUrl) {
          URL.revokeObjectURL(player.dataset.objectUrl);
        }
        const objUrl = URL.createObjectURL(file);
        player.dataset.objectUrl = objUrl;
        player.src = objUrl;
      }
      if (previewWrap) previewWrap.classList.remove('d-none');
    }
  });

  document.addEventListener('click', function (e) {
    const clearBtn = e.target.closest('.btn-clear-video-file');
    if (!clearBtn) return;
    const group = clearBtn.closest('.video-input-group');
    if (!group) return;
    const input = group.querySelector('.video-file-input');
    const previewWrap = group.querySelector('.video-file-preview');
    const player = group.querySelector('.video-local-preview-player');
    if (input) input.value = '';
    if (player) {
      if (player.dataset.objectUrl) {
        URL.revokeObjectURL(player.dataset.objectUrl);
        delete player.dataset.objectUrl;
      }
      player.removeAttribute('src');
      player.load();
    }
    if (previewWrap) previewWrap.classList.add('d-none');
  });

  document.addEventListener('input', function (e) {
    if (e.target && e.target.classList.contains('video-url-input')) {
      const group = e.target.closest('.video-input-group');
      const statusEl = group ? group.querySelector('.video-url-status') : null;
      if (!statusEl) return;

      const val = e.target.value.trim();
      if (!val) {
        statusEl.classList.add('d-none');
        statusEl.innerHTML = '';
        return;
      }

      const provider = detectVideoProvider(val);
      statusEl.classList.remove('d-none');
      if (provider) {
        statusEl.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Terdeteksi: ${provider}</span>`;
      } else {
        statusEl.innerHTML = `<span class="text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>Pastikan link diawali dengan https:// atau http://</span>`;
      }
    }
  });

  // Prevent double-submit on admin action forms marked with data-submit-loading
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (!form || !form.matches('form[data-submit-loading]')) return;
    const btn = form.querySelector('button[type="submit"]');
    if (!btn || btn.disabled) return;
    btn.disabled = true;
    const loadingText = btn.dataset.loadingText || form.dataset.submitLoading || 'Memproses...';
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ${loadingText}`;
  });
})();
</script>
