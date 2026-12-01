-- Chạy SQL này trong phpMyAdmin sau khi chọn cơ sở dữ liệu của cửa hàng sách.
-- Đây là các bảng chatbot MỚI; lệnh này không sửa các bảng products/users/orders.

CREATE TABLE IF NOT EXISTS ai_book_interactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_key CHAR(64) NOT NULL,
    user_id INT UNSIGNED NULL,
    product_id INT UNSIGNED NOT NULL,
    event_type ENUM('view','click','cart','purchase','favorite','search') NOT NULL DEFAULT 'view',
    query_text VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_interactions_visitor_time (visitor_key, created_at),
    KEY idx_ai_interactions_user_time (user_id, created_at),
    KEY idx_ai_interactions_product (product_id),
    KEY idx_ai_interactions_event_time (event_type, created_at),
    CONSTRAINT fk_ai_interactions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_ai_interactions_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_book_chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_key CHAR(64) NOT NULL,
    user_id INT UNSIGNED NULL,
    role ENUM('user','assistant') NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ai_chat_visitor_time (visitor_key, created_at),
    KEY idx_ai_chat_user_time (user_id, created_at),
    CONSTRAINT fk_ai_chat_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
