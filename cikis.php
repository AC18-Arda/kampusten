<?php
require_once __DIR__ . '/inc/functions.php';
require_once __DIR__ . '/inc/auth.php';
//oturum kapatılır
oturum_kapat();
flash_yaz('info', 'Çıkış yaptınız.');
yonlendir(APP_URL . '/');
