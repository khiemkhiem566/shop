-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 08, 2026 lúc 02:44 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `shop_db`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `status`) VALUES
(1, 'Điện thoại - Máy tính bảng', 'dien-thoai-may-tinh-bang', 'active'),
(2, 'Thời trang nam', 'thoi-trang-nam', 'active'),
(3, 'Thời trang nữ', 'thoi-trang-nu', 'active'),
(4, 'Giày dép', 'giay-dep', 'active'),
(5, 'Đồ gia dụng', 'do-gia-dung', 'active');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `contacts`
--

CREATE TABLE `contacts` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','resolved') NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('percent','fixed') NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `min_order` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(12,2) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `usage_limit` int(11) NOT NULL DEFAULT 0,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `value`, `min_order`, `max_discount`, `start_date`, `end_date`, `usage_limit`, `used_count`, `status`, `created_at`) VALUES
(1, 'SALE10', 'percent', 10.00, 200000.00, 50000.00, '2026-01-01', '2026-12-31', 0, 0, 'active', '2026-12-08 08:39:18'),
(2, 'GIAM50K', 'fixed', 50000.00, 300000.00, NULL, '2026-01-01', '2026-12-31', 100, 0, 'active', '2026-12-08 08:39:18'),
(3, 'HETHAN2025', 'percent', 20.00, 0.00, NULL, '2025-01-01', '2025-12-31', 0, 0, 'active', '2026-12-08 08:39:18'),
(4, 'HETLUOT', 'fixed', 20000.00, 0.00, NULL, '2026-01-01', '2026-12-31', 5, 5, 'active', '2026-12-08 08:39:18');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `code` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `receiver_name` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` varchar(255) NOT NULL,
  `shipping_method` enum('standard','express') NOT NULL DEFAULT 'standard',
  `shipping_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `coupon_id` int(11) DEFAULT NULL,
  `payment_method` varchar(20) NOT NULL DEFAULT 'cod',
  `payment_status` enum('UNPAID','PAID','REFUNDED') NOT NULL DEFAULT 'UNPAID',
  `shipping_carrier` varchar(100) DEFAULT NULL,
  `tracking_code` varchar(100) DEFAULT NULL,
  `status` enum('PENDING','CONFIRMED','SHIPPING','DELIVERED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `order_status_logs`
--

CREATE TABLE `order_status_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(20) NOT NULL,
  `new_status` varchar(20) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `method` varchar(20) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_ref` varchar(100) NOT NULL,
  `status` enum('success','failed') NOT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `name` varchar(200) NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,0) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `sold_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `category_id`, `sku`, `name`, `brand`, `description`, `price`, `stock`, `is_featured`, `status`, `sold_count`, `created_at`) VALUES
(1, 1, 'SP0001', 'Điện thoại Smart X10', 'SmartTech', 'Màn hình 6.5 inch, pin 5000mAh, camera 50MP.', 4990000, 50, 1, 'active', 0, '2026-12-08 08:37:38'),
(2, 1, 'SP0002', 'Điện thoại Smart X10 Pro', 'SmartTech', 'Bản nâng cấp RAM 8GB, bộ nhớ 256GB.', 7990000, 30, 1, 'active', 0, '2026-12-08 08:37:38'),
(3, 1, 'SP0003', 'Máy tính bảng TabOne 10', 'TabCo', 'Màn hình 10.1 inch Full HD, hỗ trợ bút cảm ứng.', 3590000, 25, 0, 'active', 0, '2026-12-08 08:37:38'),
(4, 1, 'SP0004', 'Điện thoại Mini S', 'SmartTech', 'Thiết kế nhỏ gọn, phù hợp học sinh sinh viên.', 2290000, 60, 0, 'active', 0, '2026-12-08 08:37:38'),
(5, 1, 'SP0005', 'Máy tính bảng TabOne Lite', 'TabCo', 'Phiên bản phổ thông, giá tốt, phù hợp giải trí.', 2890000, 40, 0, 'active', 0, '2026-12-08 08:37:38'),
(6, 2, 'SP0006', 'Áo sơ mi nam dài tay', 'FashionMen', 'Chất liệu cotton thoáng mát, form slimfit.', 259000, 100, 1, 'active', 0, '2026-12-08 08:37:38'),
(7, 2, 'SP0007', 'Quần tây nam công sở', 'FashionMen', 'Vải kaki co giãn nhẹ, không nhăn.', 329000, 80, 0, 'active', 0, '2026-12-08 08:37:38'),
(8, 2, 'SP0008', 'Áo thun nam cổ tròn', 'FashionMen', 'Cotton 100%, nhiều màu lựa chọn.', 159000, 150, 1, 'active', 0, '2026-12-08 08:37:38'),
(9, 2, 'SP0009', 'Áo khoác nam chống nước', 'FashionMen', 'Chống thấm nước nhẹ, phù hợp đi xe máy.', 459000, 45, 0, 'active', 0, '2026-12-08 08:37:38'),
(10, 3, 'SP0010', 'Váy liền thân nữ', 'FashionWomen', 'Thiết kế trẻ trung, phù hợp đi làm và dạo phố.', 389000, 70, 1, 'active', 0, '2026-12-08 08:37:38'),
(11, 3, 'SP0011', 'Áo kiểu nữ tay phồng', 'FashionWomen', 'Chất liệu lụa mềm mại, form rộng rãi.', 279000, 90, 0, 'active', 0, '2026-12-08 08:37:38'),
(12, 3, 'SP0012', 'Chân váy xếp ly', 'FashionWomen', 'Phong cách công sở thanh lịch.', 249000, 65, 0, 'active', 0, '2026-12-08 08:37:38'),
(13, 3, 'SP0013', 'Áo len nữ cổ lọ', 'FashionWomen', 'Giữ ấm tốt, chất len mềm không xù lông.', 319000, 55, 0, 'active', 0, '2026-12-08 08:37:38'),
(14, 4, 'SP0014', 'Giày sneaker thể thao nam', 'SportFeet', 'Đế cao su chống trượt, đệm êm chân.', 589000, 60, 1, 'active', 0, '2026-12-08 08:37:38'),
(15, 4, 'SP0015', 'Giày cao gót nữ 7cm', 'StyleWalk', 'Thiết kế mũi nhọn thanh lịch, đế êm.', 399000, 40, 0, 'active', 0, '2026-12-08 08:37:38'),
(16, 4, 'SP0016', 'Dép sandal nam quai ngang', 'SportFeet', 'Phù hợp đi biển, đi học, đi làm.', 199000, 85, 0, 'active', 0, '2026-12-08 08:37:38'),
(17, 4, 'SP0017', 'Giày thể thao nữ dệt lưới', 'StyleWalk', 'Thoáng khí, trọng lượng nhẹ.', 479000, 50, 0, 'active', 0, '2026-12-08 08:37:38'),
(18, 5, 'SP0018', 'Nồi cơm điện 1.8L', 'HomeLife', 'Lòng nồi chống dính, nấu nhanh tiết kiệm điện.', 629000, 35, 1, 'active', 0, '2026-12-08 08:37:38'),
(19, 5, 'SP0019', 'Máy xay sinh tố đa năng', 'HomeLife', 'Công suất 500W, cối xay inox 304.', 459000, 45, 0, 'active', 0, '2026-12-08 08:37:38'),
(20, 5, 'SP0020', 'Bộ nồi inox 5 món', 'HomeLife', 'Đáy từ 3 lớp, dùng được cho mọi loại bếp.', 890000, 20, 0, 'active', 0, '2026-12-08 08:37:38');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `alt_text` varchar(255) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `file_name`, `original_name`, `alt_text`, `is_primary`, `sort_order`, `created_at`) VALUES
(1, 1, 'smart-x10.jpg', 'smart-x10.jpg', 'Điện thoại Smart X10', 1, 0, '2026-12-08 08:37:38'),
(2, 2, 'smart-x10-pro.jpg', 'smart-x10-pro.jpg', 'Điện thoại Smart X10 Pro', 1, 0, '2026-12-08 08:37:38'),
(3, 3, 'tablet-tabone-10.jpg', 'tablet-tabone-10.jpg', 'Máy tính bảng TabOne 10', 1, 0, '2026-12-08 08:37:38'),
(4, 4, 'mini-s.jpg', 'mini-s.jpg', 'Điện thoại Mini S', 1, 0, '2026-12-08 08:37:38'),
(5, 5, 'tablet-tabone-lite.jpg', 'tablet-tabone-lite.jpg', 'Máy tính bảng TabOne Lite', 1, 0, '2026-12-08 08:40:26'),
(6, 6, 'ao-so-mi-nam.jpg', 'ao-so-mi-nam.jpg', 'Áo sơ mi nam dài tay', 1, 0, '2026-12-08 08:40:26'),
(7, 7, 'quan-tay-nam.jpg', 'quan-tay-nam.jpg', 'Quần tây nam công sở', 1, 0, '2026-12-08 08:40:26'),
(8, 8, 'ao-thun-nam.jpg', 'ao-thun-nam.jpg', 'Áo thun nam cổ tròn', 1, 0, '2026-12-08 08:40:26'),
(9, 9, 'ao-khoac-nam.jpg', 'ao-khoac-nam.jpg', 'Áo khoác nam chống nước', 1, 0, '2026-12-08 08:40:26'),
(10, 10, 'vay-lien-than.jpg', 'vay-lien-than.jpg', 'Váy liền thân nữ', 1, 0, '2026-12-08 08:40:26'),
(11, 11, 'ao-kieu-nu.jpg', 'ao-kieu-nu.jpg', 'Áo kiểu nữ tay phồng', 1, 0, '2026-12-08 08:40:26'),
(12, 12, 'chan-vay-xep-ly.jpg', 'chan-vay-xep-ly.jpg', 'Chân váy xếp ly', 1, 0, '2026-12-08 08:40:26'),
(13, 13, 'ao-len-nu.jpg', 'ao-len-nu.jpg', 'Áo len nữ cổ lọ', 1, 0, '2026-12-08 08:40:26'),
(14, 14, 'giay-sneaker.jpg', 'giay-sneaker.jpg', 'Giày sneaker thể thao nam', 1, 0, '2026-12-08 08:40:26'),
(15, 15, 'giay-cao-got.jpg', 'giay-cao-got.jpg', 'Giày cao gót nữ 7cm', 1, 0, '2026-12-08 08:40:26'),
(16, 16, 'dep-sandal.jpg', 'dep-sandal.jpg', 'Dép sandal nam quai ngang', 1, 0, '2026-12-08 08:40:26'),
(17, 17, 'giay-the-thao-nu.jpg', 'giay-the-thao-nu.jpg', 'Giày thể thao nữ dệt lưới', 1, 0, '2026-12-08 08:40:26'),
(18, 18, 'noi-com-dien.jpg', 'noi-com-dien.jpg', 'Nồi cơm điện 1.8L', 1, 0, '2026-12-08 08:40:26'),
(19, 19, 'may-xay-sinh-to.jpg', 'may-xay-sinh-to.jpg', 'Máy xay sinh tố đa năng', 1, 0, '2026-12-08 08:40:26'),
(20, 20, 'bo-noi-inox.jpg', 'bo-noi-inox.jpg', 'Bộ nồi inox 5 món', 1, 0, '2026-12-08 08:40:26');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `role` enum('admin','staff','customer') NOT NULL DEFAULT 'customer',
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `address`, `role`, `status`, `created_at`) VALUES
(1, 'Quản trị viên', 'admin@shop.local', '$2y$10$3bcAYXYYxv7TuWI9KH3zOOSDGTT8Q7P/ptvLmboC/WyXdJRWkVYku', NULL, NULL, 'admin', 'active', '2026-12-08 08:37:38'),
(2, 'Nhân viên bán hàng', 'staff@shop.local', '$2y$10$Q2u2cILb1athiBr5Nz9njOJSvQwfjB333zsvP4omlakUD9rCTpBO2', NULL, NULL, 'staff', 'active', '2026-12-08 08:37:38');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Chỉ mục cho bảng `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_coupons_status_dates` (`status`,`start_date`,`end_date`),
  ADD KEY `idx_coupons_usage` (`usage_limit`,`used_count`);

--
-- Chỉ mục cho bảng `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_orders_coupon` (`coupon_id`),
  ADD KEY `idx_orders_user_created` (`user_id`,`created_at`),
  ADD KEY `idx_orders_status_created` (`status`,`created_at`);

--
-- Chỉ mục cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`);

--
-- Chỉ mục cho bảng `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_status_logs_user` (`changed_by`),
  ADD KEY `idx_order_status_logs_order` (`order_id`,`created_at`);

--
-- Chỉ mục cho bảng `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_ref` (`transaction_ref`),
  ADD KEY `idx_payments_order` (`order_id`);

--
-- Chỉ mục cho bảng `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_products_category` (`category_id`),
  ADD KEY `idx_products_name` (`name`),
  ADD KEY `idx_products_brand` (`brand`),
  ADD KEY `idx_products_price` (`price`),
  ADD KEY `idx_products_sold_count` (`sold_count`);

--
-- Chỉ mục cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_sort` (`product_id`,`sort_order`);

--
-- Chỉ mục cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_reviews_product_created` (`product_id`,`created_at`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT cho bảng `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `order_status_logs`
--
ALTER TABLE `order_status_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT cho bảng `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`),
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Các ràng buộc cho bảng `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Các ràng buộc cho bảng `order_status_logs`
--
ALTER TABLE `order_status_logs`
  ADD CONSTRAINT `fk_order_status_logs_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `fk_order_status_logs_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);

--
-- Các ràng buộc cho bảng `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Các ràng buộc cho bảng `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Các ràng buộc cho bảng `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
