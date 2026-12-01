CREATE TABLE IF NOT EXISTS user_sessions (
                                             user_id BIGINT UNSIGNED PRIMARY KEY,

                                             current_step VARCHAR(100) NOT NULL,

    payload JSON NOT NULL,

    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
    REFERENCES users(id)
    ON DELETE CASCADE

    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;