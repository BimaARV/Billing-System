# 💳 BNB - Billing Notify Bima

Sistem billing/invoice lengkap dengan notifikasi Email & WhatsApp (WAHA).

Sistem ini bisa kalian kembangkan sesuai kebutuhan kalian.

## 🚀 Quick Start

```bash
git clone <repo>
cd billing-php-docker
cp .env.example .env
# Edit .env sesuai kebutuhan
docker-compose up -d
```

**Akses:**

- 🌐 User/Public: http://localhost:8080
- 🔐 Admin Panel: http://localhost:8080/admin/login.php _(admin / password)_
- 📱 WAHA Dashboard: http://localhost:3000
- 🗄️ phpMyAdmin: http://localhost:8081

---

## 📱 Setup WhatsApp (WAHA)

**WAHA** adalah self-hosted WhatsApp API yang berjalan di Docker.

### Cara Setup:

1. Pastikan container WAHA berjalan: `docker-compose up -d waha`
2. Buka Admin Panel → menu **📱 WhatsApp**
3. Klik **▶️ Start Session**
4. Klik **📷 Tampilkan QR**
5. Scan QR dari HP:  
   `WhatsApp → ⋮ → Linked Devices → Link a Device`
6. Status berubah ke **WORKING** ✅

### Catatan WAHA:

- HP harus tetap menyala dan online
- QR code kadaluarsa dalam 60 detik
- Gunakan nomor WhatsApp yang **tidak** terhubung di perangkat lain

---

## 📧 Setup Email (Gmail SMTP)

1. Aktifkan 2FA di Google Account
2. Buat App Password: [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords)
3. Isi `.env`:

```env
EMAIL_HOST=smtp.gmail.com
EMAIL_PORT=587
EMAIL_USERNAME=your@gmail.com
EMAIL_PASSWORD=xxxx-xxxx-xxxx-xxxx
EMAIL_FROM=BNB Billing <your@gmail.com>   #Jangan hapus tanda "<>"
```

---

## ⚙️ Konfigurasi .env

```env
# Database
DB_NAME=billing_db
DB_USER=billing_user
DB_PASS=billing_password
DB_ROOT_PASS=root_password

# App
APP_NAME=BNB - Billing Notify Bima
APP_URL=http://localhost:8080

# Email
EMAIL_HOST=smtp.gmail.com
EMAIL_PORT=587
EMAIL_USERNAME=your@gmail.com
EMAIL_PASSWORD=your-app-password
EMAIL_FROM=BNB Billing <your@gmail.com>

# WhatsApp (WAHA - sudah include di Docker)
WAHA_API_URL=http://waha:3000
WAHA_API_KEY=ganti-dengan-api-key-acak-anda
WAHA_SESSION=default
WAHA_DASHBOARD_USERNAME=admin
WAHA_DASHBOARD_PASSWORD=ganti-dengan-password-kuat

# Upload
UPLOAD_MAX_SIZE=5242880

# Session
SESSION_LIFETIME=7200
SESSION_NAME=BNB_SESSION

# Info Rekening Bank (untuk invoice & notifikasi)
BANK_BNI_NUMBER=1234567890
BANK_BNI_NAME=BNB Billing Notify Bima
BANK_JAGO_NUMBER=101020203030
BANK_JAGO_NAME=BNB Billing Notify Bima
```

---

## 🔧 Commands

```bash
# Start semua
docker-compose up -d

# Rebuild setelah update
docker-compose down -v && docker-compose build --no-cache && docker-compose up -d

# Logs
docker-compose logs -f web
docker-compose logs -f waha

# Backup database
docker exec billing_db mysqldump -u root -proot_password billing_db > backup.sql
```

---

## ✨ Fitur

| Fitur                 | Keterangan                           |
| --------------------- | ------------------------------------ |
| Invoice Management    | CRUD invoice, auto-generate nomor    |
| Konfirmasi Pembayaran | Upload bukti, verifikasi admin       |
| Notifikasi Email      | PHPMailer SMTP (Gmail, dll)          |
| Notifikasi WhatsApp   | WAHA self-hosted                     |
| Broadcast Pengumuman  | Kirim ke semua/filter pelanggan      |
| Third Party Notif     | Kirim ke supplier/vendor             |
| Laporan Keuangan      | Pendapatan, piutang, collection rate |
| Backup & Export       | SQL dump + CSV export                |

---

## 🔒 Keamanan

- Ganti password admin default sebelum production!
- Admin: `admin` / `password`

### Jika tidak bisa login dengan default password reset default password dengan cara:

```bash
docker exec billing_web php -r "
try {
    \$db = new PDO('mysql:host=db;dbname=billing_db', 'billing_user', 'billing_password', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    \$hash = password_hash('admin123', PASSWORD_BCRYPT);
    \$stmt = \$db->prepare('UPDATE admin_users SET password = ? WHERE username = ?');
    \$stmt->execute([\$hash, 'admin']);
    echo 'Rows updated: ' . \$stmt->rowCount() . PHP_EOL;
    echo 'Password berhasil direset ke: admin123' . PHP_EOL;
} catch(Exception \$e) {
    echo 'ERROR: ' . \$e->getMessage() . PHP_EOL;
}
"
```

#### Lalu login ulang dengan password baru

---

## 🌐 Pointing Domain

### 1. Ubah file `.env`

```env
APP_URL=https://billing.namadomain.com
```

### 2. File `docker-compose.yml`

Jika tidak menggunakan Reverse Proxy / Nginx Proxy Manager ubah port binding Apache agar bisa diakses dari luar:

```bash
web:
  ports:
    - "80:80"    # ganti dari "8080:80"
    - "443:443"  # tambahkan jika pakai HTTPS
```

### Setup Di VPS Server

#### Setelah itu arahkan domain ke IP server, lalu pilih salah satu cara:

- **Opsi A** Tanpa reverse proxy (paling simpel)

```bash
# Arahkan A record domain ke IP VPS
# billing.namadomain.com → 123.456.789.0

# Jalankan
docker-compose up -d
```

- **Opsi B** Pakai Nginx sebagai reverse proxy (direkomendasikan)
  Buat file `/etc/nginx/sites-available/billing`:

```nginx
server {
    server_name billing.namadomain.com;

    location / {
        proxy_pass http://localhost:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

```bash
ln -s /etc/nginx/sites-available/billing /etc/nginx/sites-enabled/
nginx -t && systemctl reload nginx
```

Tambah HTTPS gratis (Let's Encrypt):

```bash
apt install certbot python3-certbot-nginx
certbot --nginx -d billing.namadomain.com
```

Certbot otomatis update config Nginx untuk HTTPS.

- **Opsi C** Pakai Nginx Proxy Manager

1. Tambahkan domain untuk generate `SSL Certificate`
2. Tambahkan `A Record` di provider Domain
3. Di bagian `Hosts` tambahkan `Domain`, `IP` serta `Port`

- Contoh:

```bash
Domain Names: billing.namadomain.com   #Isi nama domain
Scheme: http
Forward Hostname / IP: 13.456.789.0   #Isi IP Public VPS Server
Forward Port: 8080   #Isi Port Website
```

#### Cek untuk detail dokumentasi [Setup Nginx Proxy Manager](https://medium.com/@asbedb/what-i-learned-deploying-nginx-proxy-manager-f47271d230d6)

---

## Setelah Domain Aktif

### Update `.env`:

```env
APP_URL=https://billing.namadomain.com
EMAIL_FROM=BNB Billing <namaemail@gmail.com>   # Jangan hapus tanda `<>`
WAHA_API_URL=http://waha:3000   # tetap internal, tidak perlu diubah (optional)
```

### Restart:

```bash
docker-compose restart web
```

#### Yang paling penting hanya `APP_URL` di `.env` dan **DNS A record** di domain provider Anda.
