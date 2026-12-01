@once
  @push('styles')
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <style>
      @font-face {
        font-family: 'summernote';
        src: url('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/font/summernote.woff2') format('woff2'),
             url('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/font/summernote.woff') format('woff'),
             url('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/font/summernote.ttf') format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: swap;
      }
      .note-editor [class*=" note-icon"]:before,
      .note-editor [class^="note-icon"]:before,
      .note-editor [class*=" note-icon"]::before,
      .note-editor [class^="note-icon"]::before {
        font-family: 'summernote' !important;
        font-style: normal !important;
        font-weight: normal !important;
        display: inline-block !important;
      }
    </style>
  @endpush

  @push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
    <script>
      $(document).ready(function() {
        const summernoteConfig = {
          placeholder: 'Tuliskan deskripsi lengkap dan informasi detail...',
          tabsize: 2,
          height: 190,
          toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link']],
            ['view', ['fullscreen', 'codeview']]
          ]
        };

        $('.summernote-editor').each(function() {
          if (!$(this).next('.note-editor').length) {
            $(this).summernote(summernoteConfig);
          }
        });

        $(document).on('focusin', function(e) {
          if ($(e.target).closest('.note-modal, .note-editor').length) {
            e.stopImmediatePropagation();
          }
        });

        $('.modal').on('shown.bs.modal', function () {
          $(this).find('.summernote-edit, .summernote-init').each(function() {
            if (!$(this).next('.note-editor').length) {
              $(this).summernote(summernoteConfig);
            }
          });
        });

        $(document).on('submit', 'form', function () {
          $(this).find('.summernote-editor, .summernote-init, .summernote-edit, textarea').each(function () {
            if (typeof $.fn.summernote !== 'undefined' && $(this).data('summernote')) {
              $(this).val($(this).summernote('code'));
            }
          });
        });
      });
    </script>
  @endpush
@endonce
