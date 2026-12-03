# Mango Monitoring

Starter project PHP Native + MySQL untuk monitoring sensor dan klasifikasi mangga.

## 1. Instalasi lokal
1. Ekstrak folder `mango-monitoring` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat database `mango_monitoring`, lalu jalankan SQL schema yang sudah disepakati.
4. Periksa kredensial di `config/database.php`.
5. Buka `http://localhost/mango-monitoring/login.php`.

Akun pengembangan: `admin` / `admin123`.

## 2. Konfigurasi penting
- Sesuaikan `BASE_URL` pada `config/app.php` jika nama folder berubah.
- Ganti `SENSOR_API_TOKEN` pada `api/sensor-ingest.php` dengan token acak yang sama dengan Node-RED.
- Node-RED perlu mengirim JSON dengan bentuk:
  `{"device_id":"ESP32-MANGO-01","sample_id":"MGG-001","mq2_1":1250,"mq2_2":null,"mq135":1420}`
- Pastikan kode perangkat sudah terdaftar di tabel `devices` dan kode sampel ada di `mango_samples`.

## 3. Python YOLO service
Masukkan `best.pt` ke `python-service/weights/`.
Dari folder `python-service`, buat virtual environment dan install:
`pip install -r requirements.txt`
Jalankan:
`python app.py`

Service tersedia di `http://127.0.0.1:5001/health`.
Endpoint `/predict` menerima multipart field bernama `image`.

## 4. Catatan
- Login saat ini hanya akun hardcoded untuk pengembangan. Belum cocok untuk produksi.
- Endpoint API sensor memakai Bearer token. Ganti token contoh sebelum digunakan.
- `prediction-run.php` dan integrasi PHP ke Python masih berupa placeholder.
- Model fusion belum bisa menghasilkan prediksi sebelum dataset citra-sensor yang sinkron dikumpulkan dan model dilatih.
- Upload membatasi file gambar maksimal 5 MB dan memeriksa MIME type.
- Untuk deployment, lindungi folder konfigurasi, uploads, dan python-service; gunakan HTTPS, autentikasi yang layak, serta secret yang tidak disimpan di repository.
