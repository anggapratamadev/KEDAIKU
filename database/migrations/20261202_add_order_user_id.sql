-- Run once on existing databases whose pesanan_header table predates user ownership.
-- Existing orders are kept with user_id = NULL because their owner cannot be inferred safely.
ALTER TABLE `pesanan_header`
  ADD COLUMN `user_id` int(11) DEFAULT NULL AFTER `id`,
  ADD KEY `pesanan_header_user_id_idx` (`user_id`);
