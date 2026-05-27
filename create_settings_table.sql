-- Create settings table for Travel & Tour Management System
-- Run this SQL to create the settings table

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO settings (setting_key, setting_value) VALUES
    ('company_name', 'Travel & Tour Co.'),
    ('company_email', 'info@traveltour.com'),
    ('company_phone', '+1234567890'),
    ('company_address', '123 Main Street, City, Country'),
    ('tax_rate', '15'),
    ('tax_enabled', '1'),
    ('currency', 'Rs'),
    ('payment_terms', 'Due upon receipt'),
    ('smtp_host', 'smtp.mailtrap.io'),
    ('smtp_port', '587'),
    ('smtp_username', ''),
    ('smtp_password', ''),
    ('email_enabled', '1'),
    ('min_participants', '1'),
    ('max_participants', '50'),
    ('advance_booking_days', '7'),
    ('cancellation_hours', '24')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
