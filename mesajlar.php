<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/db.php';
//kullanıcılar arasındaki mesajlar burada gözükür.
girisli_zorunlu();
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesajlar · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <h1 class="h4 mb-3">Mesajlar</h1>

        <div class="msj-wrap">
            <div class="msj-konusma-listesi" id="konusmaList">
                <div class="bos-durum"><i class="bi bi-hourglass"></i>
                    <p class="mt-2 small mb-0">Yükleniyor…</p>
                </div>
            </div>

            <div class="msj-panel" id="msjPanel">
                <div class="msj-bantta" id="msjBant"><span class="text-muted">Soldan bir kişi seçin.</span></div>
                <div class="msj-akis" id="msjAkis"></div>
                <form class="msj-form" id="msjForm" style="display:none">
                    <textarea name="icerik" class="form-control" rows="1" required placeholder="Mesajınız…"></textarea>
                    <button class="btn btn-primary px-3"><i class="bi bi-send-fill"></i></button>
                </form>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        const MY_ID = <?= aktif_id() ?>;
        let aktifDiger = null;

        function htmlEsc(s) {
            return $('<div>').text(s == null ? '' : s).html();
        }

        function konusmalariYukle() {
            $.get('<?= APP_URL ?>/ajax/mesaj.php', { eylem: 'konusmalar' })
                .done(function (r) {
                    if (r.status !== 'success') return;
                    const $list = $('#konusmaList').empty();
                    if (!r.data.length) {
                        $list.html('<div class="bos-durum"><i class="bi bi-chat-square"></i><p class="mt-2 small mb-0">Henüz mesajınız yok.</p></div>');
                        return;
                    }
                    r.data.forEach(function (k) {
                        const harf = (k.ad || '?').substring(0, 1).toUpperCase();
                        const $row = $(
                            '<div class="msj-item" data-id="' + k.diger_id + '">' +
                            '<div class="avt">' + htmlEsc(harf) + '</div>' +
                            '<div class="flex-grow-1 overflow-hidden">' +
                            '<div class="d-flex justify-content-between">' +
                            '<div class="fw-semibold">' + htmlEsc(k.ad + ' ' + (k.soyad || '')) + '</div>' +
                            (k.okunmamis > 0 ? '<span class="badge bg-danger rounded-pill">' + k.okunmamis + '</span>' : '') +
                            '</div>' +
                            '<div class="son">' + htmlEsc(k.son_mesaj || '') + '</div>' +
                            '</div>' +
                            '</div>'
                        );
                        if (k.diger_id == aktifDiger) $row.addClass('aktif');
                        $list.append($row);
                    });
                });
        }

        function konusmayiYukle(digerId, adSoyad) {
            aktifDiger = digerId;
            $('.msj-item').removeClass('aktif').filter('[data-id="' + digerId + '"]').addClass('aktif');
            $('#msjBant').text(adSoyad);
            $('#msjForm').show();
            $.get('<?= APP_URL ?>/ajax/mesaj.php', { eylem: 'konusma', diger_id: digerId })
                .done(function (r) {
                    const $a = $('#msjAkis').empty();
                    if (r.status !== 'success') return;
                    r.data.forEach(function (m) {
                        const ben = m.gonderen_id == MY_ID;
                        const $b = $(
                            '<div class="balon ' + (ben ? 'ben' : 'karsi') + '">' +
                            htmlEsc(m.icerik).replace(/\n/g, '<br>') +
                            '<div class="balon-tarih">' + htmlEsc(m.tarih.substring(11, 16)) + '</div>' +
                            '</div>'
                        );
                        if (m.ilan_baslik) {
                            $b.prepend('<div class="small fw-semibold opacity-75 mb-1"><i class="bi bi-tag"></i> ' + htmlEsc(m.ilan_baslik) + '</div>');
                        }
                        $a.append($b);
                    });
                    $a.scrollTop($a[0].scrollHeight);
                });
        }

        $(document).on('click', '.msj-item', function () {
            const id = $(this).data('id');
            const ad = $(this).find('.fw-semibold').text();
            konusmayiYukle(id, ad);
        });

        $('#msjForm').on('submit', function (e) {
            e.preventDefault();
            if (!aktifDiger) return;
            const icerik = $(this).find('textarea').val().trim();
            if (!icerik) return;
            $.post('<?= APP_URL ?>/ajax/mesaj.php', {
                eylem: 'gonder', alici_id: aktifDiger, icerik,
                _token: $('meta[name=csrf-token]').attr('content')
            }).done(function (r) {
                if (r.status === 'success') {
                    $('#msjForm textarea').val('');
                    konusmayiYukle(aktifDiger, $('#msjBant').text());
                    konusmalariYukle();
                } else { toast(r.message, 'error'); }
            });
        });

        konusmalariYukle();
        setInterval(konusmalariYukle, 15000);
    </script>
</body>

</html>