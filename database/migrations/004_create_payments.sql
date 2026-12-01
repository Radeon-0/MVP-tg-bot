CREATE TABLE IF NOT EXISTS payments (
                                        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                                        order_id BIGINT UNSIGNED NOT NULL,

                                        amount DECIMAL(12, 2) NOT NULL,

    payment_type ENUM(
                         'cash',
                         'transfer',
                         'other'
                     ) NOT NULL DEFAULT 'other',

    notes VARCHAR(500) DEFAULT NULL,

    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
    REFERENCES orders(id)
    ON DELETE RESTRICT,

    INDEX idx_payments_order (order_id),
    INDEX idx_payments_date (paid_at),

    CHECK (amount > 0)

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;