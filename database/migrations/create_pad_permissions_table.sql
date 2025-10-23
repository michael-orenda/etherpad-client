-- Migration: create_pad_permissions_table
-- Description: Stores per-user permissions for Etherpad pads
-- Compatible with MySQL 5.7+, MariaDB, and PostgreSQL (minor syntax adjustments may be needed)

CREATE TABLE IF NOT EXISTS pad_permissions (
    pad_id VARCHAR(100) NOT NULL,
    user_id INT NOT NULL,
    can_edit TINYINT(1) DEFAULT 0,
    can_view TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pad_id, user_id),
    INDEX idx_user_id (user_id),
    INDEX idx_pad_id (pad_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
