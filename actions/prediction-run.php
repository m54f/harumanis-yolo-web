<?php
// Endpoint ini disiapkan sebagai titik integrasi. Proses inferensi berjalan di Python,
// bukan dijalankan langsung oleh request PHP. Implementasikan pemanggilan service
// setelah python-service/app.py aktif dan endpoint-nya diamankan.
require_once __DIR__ . '/../config/app.php';
require_login();
http_response_code(501);
echo 'Integrasi inferensi Python belum dikonfigurasi.';
