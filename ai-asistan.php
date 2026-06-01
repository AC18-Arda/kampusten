<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Asistan · Kampüsten</title>
    <?php require __DIR__ . '/inc/header_imports.php'; ?>
</head>

<body>
    <?php require __DIR__ . '/inc/header.php'; ?>

    <main class="container my-4">
        <div class="chat-wrap">
            <div class="chat-header">
                <div class="msg-row bot mb-0">
                    <div class="av"><i class="bi bi-stars"></i></div>
                </div>
                <div>
                    <div class="fw-semibold">Kampüsten Asistanı</div>
                    <div class="small text-muted">Ders kitabı, ilan yazımı, fiyat tahmini ve daha fazlası.</div>
                </div>
            </div>

            <div class="chat-akis" id="chatAkis">
                <div class="msg-row bot">
                    <div class="av"><i class="bi bi-stars"></i></div>
                    <div class="bub">
                        Selam! Sana nasıl yardımcı olabilirim? Aşağıdaki başlıklardan birini sorabilirsin
                        ya da kendi sorunu yaz:
                        <div class="mt-2 d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary ornek">İkinci el laptop için
                                fiyat aralığı ne olmalı?</button>
                            <button type="button" class="btn btn-sm btn-outline-primary ornek">Veri yapıları için hangi
                                kitabı önerirsin?</button>
                            <button type="button" class="btn btn-sm btn-outline-primary ornek">Hesap makinesi ilanım
                                için açıklama yaz</button>
                        </div>
                    </div>
                </div>
            </div>

            <form class="chat-form" id="chatForm">
                <textarea name="soru" placeholder="Sorunu yaz… (Enter göndermek için)" rows="1" required></textarea>
                <button class="btn btn-primary px-3"><i class="bi bi-send-fill"></i></button>
            </form>
        </div>
    </main>

    <?php require __DIR__ . '/inc/footer.php'; ?>
    <?php require __DIR__ . '/inc/footer_scripts.php'; ?>
    <script>
        const CSRF = $('meta[name=csrf-token]').attr('content');
        const $akis = $('#chatAkis');
        const gecmis = [];

        function eklemeMesaj(rol, icerik, yazi = true) {
            const ben = (rol === 'user');
            const $row = $(
                '<div class="msg-row ' + (ben ? 'user' : 'bot') + '">' +
                (ben ? '' : '<div class="av"><i class="bi bi-stars"></i></div>') +
                '<div class="bub"></div>' +
                (ben ? '<div class="av">B</div>' : '') +
                '</div>'
            );
            if (yazi) {
                $row.find('.bub').text(icerik);
            } else {
                $row.find('.bub').html(icerik);
            }
            $akis.append($row);
            $akis.scrollTop($akis[0].scrollHeight);
        }

        function dusunuyor() {
            const $r = $(
                '<div class="msg-row bot" id="yazTip">' +
                '<div class="av"><i class="bi bi-stars"></i></div>' +
                '<div class="bub yaziyor"><span></span><span></span><span></span></div>' +
                '</div>'
            );
            $akis.append($r);
            $akis.scrollTop($akis[0].scrollHeight);
        }

        $('#chatForm').on('submit', function (e) {
            e.preventDefault();
            const $ta = $(this).find('textarea');
            const soru = $ta.val().trim();
            if (!soru) return;
            $ta.val('').focus();

            eklemeMesaj('user', soru);
            gecmis.push({ rol: 'user', icerik: soru });
            dusunuyor();

            $.post('<?= APP_URL ?>/ajax/ai.php', {
                eylem: 'sohbet',
                soru: soru,
                gecmis: JSON.stringify(gecmis.slice(-10)),
                _token: CSRF
            }).done(function (r) {
                $('#yazTip').remove();
                if (r.status === 'success') {
                    const cevap = (r.data && r.data.cevap) || '...';
                    eklemeMesaj('assistant', cevap);
                    gecmis.push({ rol: 'assistant', icerik: cevap });
                } else {
                    eklemeMesaj('assistant', r.message || 'Bir hata oluştu. Lütfen tekrar deneyiniz.');
                }
            }).fail(function (xhr) {
                $('#yazTip').remove();
                eklemeMesaj('assistant', (xhr.responseJSON && xhr.responseJSON.message) || 'Sunucuya ulaşılamadı.');
            });
        });

        // Enter ile gönderiyoruz, Shift+Enter ile yeni satır ekliyoruz.
        $('#chatForm textarea').on('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                $('#chatForm').submit();
            }
        }).on('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 140) + 'px';
        });

        $(document).on('click', '.ornek', function () {
            $('#chatForm textarea').val($(this).text());
            $('#chatForm').submit();
        });
    </script>
</body>

</html>