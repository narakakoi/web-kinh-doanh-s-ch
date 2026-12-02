-- Run this in phpMyAdmin with the existing website database selected.
-- Every orphan_count must be 0 before running add_foreign_keys.sql.
-- Fix mismatches against the actual customer/order data; do not disable FOREIGN_KEY_CHECKS.
SELECT 'cart.user_id' AS relationship, COUNT(*) AS orphan_count FROM cart c LEFT JOIN users u ON u.id = c.user_id WHERE u.id IS NULL
UNION ALL SELECT 'cart.pid', COUNT(*) FROM cart c LEFT JOIN products p ON p.id = c.pid WHERE p.id IS NULL
UNION ALL SELECT 'wishlist.user_id', COUNT(*) FROM wishlist w LEFT JOIN users u ON u.id = w.user_id WHERE u.id IS NULL
UNION ALL SELECT 'wishlist.pid', COUNT(*) FROM wishlist w LEFT JOIN products p ON p.id = w.pid WHERE p.id IS NULL
UNION ALL SELECT 'orders.user_id', COUNT(*) FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE u.id IS NULL
UNION ALL SELECT 'message.user_id', COUNT(*) FROM message m LEFT JOIN users u ON u.id = m.user_id WHERE m.user_id IS NOT NULL AND u.id IS NULL;

-- If the chatbot tables are installed, check these relationships too.
SELECT 'ai_book_interactions.user_id' AS relationship, COUNT(*) AS orphan_count FROM ai_book_interactions i LEFT JOIN users u ON u.id = i.user_id WHERE i.user_id IS NOT NULL AND u.id IS NULL
UNION ALL SELECT 'ai_book_interactions.product_id', COUNT(*) FROM ai_book_interactions i LEFT JOIN products p ON p.id = i.product_id WHERE p.id IS NULL
UNION ALL SELECT 'ai_book_chat_messages.user_id', COUNT(*) FROM ai_book_chat_messages m LEFT JOIN users u ON u.id = m.user_id WHERE m.user_id IS NOT NULL AND u.id IS NULL;
