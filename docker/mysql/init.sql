-- Database sudah dibuat otomatis oleh MYSQL_DATABASE env variable
-- Pastikan charset benar
ALTER DATABASE billing_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Users table
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  phone VARCHAR(20) NOT NULL,
  address TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invoices table
CREATE TABLE IF NOT EXISTS invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(50) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  description TEXT,
  due_date DATE NOT NULL,
  status ENUM('paid', 'unpaid') DEFAULT 'unpaid',
  payment_proof VARCHAR(255) DEFAULT NULL,
  payment_status ENUM('pending', 'approved', 'rejected') DEFAULT NULL,
  paid_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_invoice_number (invoice_number),
  INDEX idx_status (status),
  INDEX idx_payment_status (payment_status),
  INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  type ENUM('email', 'whatsapp') NOT NULL,
  status ENUM('sent', 'failed') NOT NULL,
  message TEXT,
  error_message TEXT DEFAULT NULL,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  INDEX idx_invoice_id (invoice_id),
  INDEX idx_type (type),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  last_login TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcements table
CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('info', 'warning', 'urgent', 'promo') DEFAULT 'info',
  target ENUM('all', 'specific', 'unpaid', 'overdue') DEFAULT 'all',
  target_user_ids TEXT,
  send_via ENUM('email', 'whatsapp', 'both') DEFAULT 'both',
  status ENUM('draft', 'scheduled', 'sent') DEFAULT 'draft',
  scheduled_at TIMESTAMP NULL,
  sent_at TIMESTAMP NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_type (type),
  INDEX idx_target (target)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Broadcast logs table
CREATE TABLE IF NOT EXISTS broadcast_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  announcement_id INT NOT NULL,
  user_id INT NOT NULL,
  type ENUM('email', 'whatsapp') NOT NULL,
  status ENUM('sent', 'failed', 'pending') NOT NULL,
  error_message TEXT,
  sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_announcement_id (announcement_id),
  INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notification preferences table
CREATE TABLE IF NOT EXISTS notification_preferences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  email_enabled BOOLEAN DEFAULT TRUE,
  whatsapp_enabled BOOLEAN DEFAULT TRUE,
  announcement_enabled BOOLEAN DEFAULT TRUE,
  invoice_reminder_enabled BOOLEAN DEFAULT TRUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Third party contacts table
CREATE TABLE IF NOT EXISTS third_party_contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255),
  phone VARCHAR(20),
  company VARCHAR(255),
  type ENUM('supplier', 'vendor', 'partner', 'other') DEFAULT 'other',
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_name (name),
  INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payment notifications table
CREATE TABLE IF NOT EXISTS payment_notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  third_party_id INT NOT NULL,
  invoice_number VARCHAR(100),
  amount DECIMAL(15,2) NOT NULL,
  payment_date DATE NOT NULL,
  payment_method VARCHAR(50),
  reference_number VARCHAR(100),
  custom_message TEXT,
  send_via ENUM('email', 'whatsapp') NOT NULL,
  status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
  sent_at TIMESTAMP NULL,
  error_message TEXT,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (third_party_id) REFERENCES third_party_contacts(id) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_third_party_id (third_party_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notification templates table
CREATE TABLE IF NOT EXISTS notification_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  subject VARCHAR(255),
  message TEXT NOT NULL,
  type ENUM('payment', 'general', 'broadcast') DEFAULT 'payment',
  is_default BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin users: default login admin / BNBadmin2026
-- Password akan di-hash otomatis saat pertama kali diakses
INSERT IGNORE INTO admin_users (username, password, created_at) VALUES 
('admin', '$2y$10$8K1p/a0dclxYTB06pXremu9vJFHwN9Z2gHNJy1bQMJ5lRfxVmpDhu', NOW());
-- Note: password di atas adalah hash bcrypt dari 'BNBadmin2026'

-- Default templates
INSERT IGNORE INTO notification_templates (name, description, subject, message, type, is_default) VALUES
('Default Broadcast', 'Template pengingat pembayaran',
'Reminder: Invoice Jatuh Tempo',
'Halo {name},

Ini adalah pengingat bahwa invoice {invoice_number} sebesar {amount} akan jatuh tempo pada {due_date}.

Mohon segera lakukan pembayaran untuk menghindari denda keterlambatan.

Terima kasih,
{company_name}',
'broadcast', TRUE);

INSERT IGNORE INTO notification_templates (name, description, subject, message, type, is_default) VALUES
('Default Payment Notification', 'Template notifikasi pembayaran ke pihak ketiga',
'Konfirmasi Pembayaran',
'[PESAN OTOMATIS - TIDAK PERLU DIBALAS]

Yth. {recipient_name},

Kami informasikan bahwa pembayaran telah dilakukan:

Invoice/Ref: {invoice_number}
Jumlah: {amount}
Tanggal Bayar: {payment_date}
Metode: {payment_method}
No. Referensi: {reference_number}

{custom_message}

Terima kasih.

---
Pesan ini dikirim otomatis oleh sistem {company_name}.',
'payment', TRUE);

-- Sample data
INSERT IGNORE INTO users (name, email, phone, address) VALUES
('Budi Santoso', 'budi@example.com', '081234567890', 'Jl. Merdeka No. 1, Jakarta'),
('Siti Rahayu', 'siti@example.com', '082345678901', 'Jl. Sudirman No. 5, Bandung'),
('Ahmad Fauzi', 'ahmad@example.com', '083456789012', 'Jl. Diponegoro No. 10, Surabaya');

INSERT IGNORE INTO invoices (invoice_number, user_id, name, email, phone, amount, description, due_date, status) VALUES
('INV-202501-0001', 1, 'Budi Santoso', 'budi@example.com', '081234567890', 1500000, 'Biaya Langganan Internet - Januari 2025', '2025-01-31', 'unpaid'),
('INV-202501-0002', 2, 'Siti Rahayu', 'siti@example.com', '082345678901', 750000, 'Biaya Maintenance Server', '2025-01-25', 'unpaid'),
('INV-202501-0003', 3, 'Ahmad Fauzi', 'ahmad@example.com', '083456789012', 2000000, 'Jasa Konsultasi IT', '2025-02-15', 'paid');

-- Expenses table (untuk laporan laba/rugi)
CREATE TABLE IF NOT EXISTS expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  amount DECIMAL(15,2) NOT NULL,
  category ENUM('operasional','gaji','sewa','utilitas','pemasaran','lainnya') DEFAULT 'lainnya',
  description TEXT,
  expense_date DATE NOT NULL,
  created_by INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_date (expense_date),
  INDEX idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
