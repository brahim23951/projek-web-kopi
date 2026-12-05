-- =========================================================
-- Migrasi untuk fitur baru Dare Coffee:
-- 1. Kurangi stok otomatis saat checkout
-- 2. Kirim & simpan bukti pembayaran
-- 3. Laporan harian / mingguan / bulanan / tahunan (export Excel)
--
-- Cara pakai: import file ini lewat phpMyAdmin (tab Import)
-- pada database `dare_coffee`, setelah database utama sudah ada.
-- =========================================================

ALTER TABLE `pesanan`
  ADD COLUMN `bukti_pembayaran` VARCHAR(255) NULL DEFAULT NULL AFTER `status`,
  ADD COLUMN `metode_bayar` ENUM('QRIS','WhatsApp') NULL DEFAULT NULL AFTER `bukti_pembayaran`;
