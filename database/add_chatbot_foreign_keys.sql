-- Run only if the chatbot tables already exist, after add_foreign_keys.sql.
-- Check for orphaned references using check_foreign_keys.sql first.
-- The original chatbot columns used BIGINT; users.id and products.id are INT UNSIGNED.
ALTER TABLE `ai_book_interactions`
  MODIFY `user_id` INT UNSIGNED NULL,
  MODIFY `product_id` INT UNSIGNED NOT NULL,
  ADD CONSTRAINT `fk_ai_interactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ai_interactions_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

ALTER TABLE `ai_book_chat_messages`
  MODIFY `user_id` INT UNSIGNED NULL,
  ADD CONSTRAINT `fk_ai_chat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
