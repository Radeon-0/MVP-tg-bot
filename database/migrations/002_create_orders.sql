CREATE TABLE IF NOT EXISTS orders (
                                      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                                      user_id BIGINT UNSIGNED NOT NULL,

                                      object_name VARCHAR(255) NOT NULL,
    client_name VARCHAR(255) DEFAULT NULL,
    client_phone VARCHAR(50) DEFAULT NULL,

    total_area DECIMAL(12, 2) NOT NULL DEFAULT 0,
    total_price DECIMAL(12, 2) NOT NULL DEFAULT 0,

    status ENUM(
                   'pending',
                   'in_progress',
                   'completed',
                   'cancelled'
               ) NOT NULL DEFAULT 'pending',

    notes TEXT DEFAULT NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    completed_at DATETIME DEFAULT NULL,

    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE RESTRICT,

    INDEX idx_orders_user_status (user_id, status),
    INDEX idx_orders_completed (user_id, completed_at)

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;