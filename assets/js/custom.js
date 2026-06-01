//yardımcı bazı frontend kodları

(function ($) {
    'use strict';

    const CSRF = $('meta[name="csrf-token"]').attr('content') || '';

    $.ajaxSetup({
        headers: {
            'X-CSRF-Token': CSRF,
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    // Toplu olarak kulanılan dizayn ögesi
    window.toast = function (mesaj, tip) {
        tip = tip || 'info';
        const renkler = { success: 'success', error: 'danger', info: 'primary', warning: 'warning' };
        const renk = renkler[tip] || 'primary';
        const id = 't' + Date.now() + Math.floor(Math.random() * 999);
        const $div = $(
            '<div class="position-fixed top-0 end-0 p-3" style="z-index:1080" id="' + id + '">' +
            '<div class="toast align-items-center text-bg-' + renk + ' border-0 show" role="alert">' +
            '<div class="d-flex">' +
            '<div class="toast-body">' + $('<div>').text(mesaj).html() + '</div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>' +
            '</div>' +
            '</div>' +
            '</div>'
        );
        $('body').append($div);
        setTimeout(function () { $('#' + id).fadeOut(300, function () { $(this).remove(); }); }, 3800);
    };

    // favori 
    $(document).on('click', '.fav-btn', function (e) {
        e.preventDefault(); e.stopPropagation();
        const $b = $(this);
        const ilanId = $b.data('ilan');
        $.post('/ajax/favori.php', { eylem: 'toggle', ilan_id: ilanId, _token: CSRF })
            .done(function (r) {
                if (r.status === 'success') {
                    if (r.data && r.data.sonuc === 'eklendi') {
                        $b.addClass('aktif').find('i').removeClass('bi-heart').addClass('bi-heart-fill');
                    } else {
                        $b.removeClass('aktif').find('i').removeClass('bi-heart-fill').addClass('bi-heart');
                    }
                } else {
                    toast(r.message || 'İşlem yapılamadı.', 'error');
                }
            })
            .fail(function (xhr) {
                if (xhr.status === 401) {
                    window.location.href = '/giris.php?donus=' + encodeURIComponent(location.pathname);
                } else {
                    toast('Bağlantı hatası.', 'error');
                }
            });
    });

    // .edu.tr e-posta uzantısı kontrolü
    $(document).on('input', '#eposta', function () {
        const v = $(this).val().toLowerCase().trim();
        const $not = $('#eposta-uyari');
        if (!v) { $not.text(''); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
            $not.removeClass('text-success').addClass('text-danger').text('Geçersiz e-posta.');
            return;
        }
        if (/(^|\.)edu\.tr$/i.test(v.split('@')[1] || '')) {
            $not.removeClass('text-danger').addClass('text-success').text('.edu.tr uzantılı e-posta doğrulandı.');
        } else {
            $not.removeClass('text-success').addClass('text-danger')
                .text('Yalnızca .edu.tr uzantılı e-posta ile kayıt olabilirsiniz.');
        }
    });

    // şifre gizleme
    $(document).on('click', '.sifre-goz', function () {
        const $i = $($(this).data('hedef'));
        if ($i.attr('type') === 'password') {
            $i.attr('type', 'text');
            $(this).html('<i class="bi bi-eye-slash"></i>');
        } else {
            $i.attr('type', 'password');
            $(this).html('<i class="bi bi-eye"></i>');
        }
    });

    // Resim önizleme
    $(document).on('change', '.resim-input', function () {
        const $box = $($(this).data('onizleme'));
        if (!$box.length) return;
        $box.empty();
        const files = this.files;
        for (let i = 0; i < files.length && i < 6; i++) {
            const f = files[i];
            const url = URL.createObjectURL(f);
            $box.append('<div class="onizleme-thumb" style="background-image:url(\'' + url + '\')"></div>');
        }
    });

    // Sayfalama linklerini tutarlı yap
    $(document).on('click', '[data-onayla]', function (e) {
        if (!confirm($(this).data('onayla'))) {
            e.preventDefault();
        }
    });

})(jQuery);
