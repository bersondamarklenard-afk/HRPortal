-- Announcements table
CREATE TABLE IF NOT EXISTS announcements (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    title            VARCHAR(255) NOT NULL,
    content          TEXT NOT NULL,
    image_path       VARCHAR(255) NULL DEFAULT NULL,
    attachment_path  VARCHAR(255) NULL DEFAULT NULL,
    attachment_name  VARCHAR(255) NULL DEFAULT NULL,
    is_published     TINYINT(1) NOT NULL DEFAULT 0,
    published_at     DATETIME NULL DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_announcements_published (is_published, published_at),
    INDEX idx_announcements_user_id (user_id),

    CONSTRAINT fk_announcements_user_id
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
