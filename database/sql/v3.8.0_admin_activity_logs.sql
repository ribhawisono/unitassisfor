CREATE TABLE IF NOT EXISTS admin_activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    actor_name VARCHAR(255) NOT NULL,
    actor_role VARCHAR(255) NOT NULL DEFAULT 'Admin',
    action VARCHAR(255) NOT NULL,
    module VARCHAR(255) NOT NULL,
    subject_type VARCHAR(255) NULL,
    subject_id BIGINT UNSIGNED NULL,
    subject_label VARCHAR(255) NOT NULL,
    changes JSON NULL,
    ip_address VARCHAR(45) NULL,
    device_info VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX admin_activity_logs_created_at_index (created_at),
    CONSTRAINT admin_activity_logs_user_id_foreign FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
