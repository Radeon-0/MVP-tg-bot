CREATE TABLE IF NOT EXISTS order_rooms (
                                           id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

                                           order_id BIGINT UNSIGNED NOT NULL,

                                           room_name VARCHAR(255) NOT NULL,

    calculation_type ENUM(
                             'quick',
                             'detailed'
                         ) NOT NULL,

    room_length DECIMAL(10, 3) DEFAULT NULL,
    room_width DECIMAL(10, 3) DEFAULT NULL,
    room_height DECIMAL(10, 3) DEFAULT NULL,

    wall_area DECIMAL(12, 2) NOT NULL,

    windows_area DECIMAL(12, 2) NOT NULL DEFAULT 0,
    doors_area DECIMAL(12, 2) NOT NULL DEFAULT 0,

    working_area DECIMAL(12, 2) NOT NULL,

    price_per_meter DECIMAL(10, 2) NOT NULL,

    additional_price DECIMAL(12, 2) NOT NULL DEFAULT 0,

    total_price DECIMAL(12, 2) NOT NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
    REFERENCES orders(id)
    ON DELETE CASCADE,

    INDEX idx_rooms_order (order_id),

    CHECK (windows_area >= 0),
    CHECK (doors_area >= 0),
    CHECK (working_area >= 0),
    CHECK (price_per_meter >= 0),
    CHECK (additional_price >= 0),
    CHECK (windows_area + doors_area <= wall_area)

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;