-- wisteria database schema
-- created for xampp mysql

set sql_mode = "no_auto_value_on_zero";
start transaction;
set time_zone = "+00:00";

-- database: wisteria_db

-- table: users
create table `users` (
  `id` int(11) unsigned not null auto_increment,
  `name` varchar(100) not null,
  `email` varchar(150) not null,
  `password_hash` varchar(255) not null,
  `role` enum('customer','admin') default 'customer',
  `created_at` timestamp default current_timestamp,
  primary key (`id`),
  unique key `email` (`email`),
  key `role` (`role`)
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed users (password for all test users: "password123")
insert into `users` (`id`, `name`, `email`, `password_hash`, `role`) values
(1, 'admin user', 'admin@wisteria.dev', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'test customer', 'customer@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

-- table: user_preferences
create table `user_preferences` (
  `user_id` int(11) unsigned not null,
  `theme` varchar(50) default 'dark',
  `saved_sizes_top` varchar(20) default null,
  `saved_sizes_bottom` varchar(20) default null,
  `saved_sizes_footwear` varchar(20) default null,
  `updated_at` timestamp default current_timestamp on update current_timestamp,
  primary key (`user_id`),
  constraint `fk_preferences_user` foreign key (`user_id`) references `users` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- table: categories (hierarchical: parent categories and subcategories)
create table `categories` (
  `id` int(11) unsigned not null auto_increment,
  `parent_id` int(11) unsigned default null,
  `name` varchar(100) not null,
  `slug` varchar(100) not null,
  `sort_order` int(11) default 0,
  primary key (`id`),
  unique key `slug` (`slug`),
  key `parent_id` (`parent_id`),
  constraint `fk_category_parent` foreign key (`parent_id`) references `categories` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed categories: men and women as parent, subcategories underneath
insert into `categories` (`id`, `parent_id`, `name`, `slug`, `sort_order`) values
-- main categories
(1, null, 'men', 'men', 1),
(2, null, 'women', 'women', 2),
-- men subcategories
(3, 1, 'tops', 'men-tops', 1),
(4, 1, 'bottoms', 'men-bottoms', 2),
(5, 1, 'outerwear', 'men-outerwear', 3),
(6, 1, 'accessories', 'men-accessories', 4),
(7, 1, 'footwear', 'men-footwear', 5),
-- women subcategories
(8, 2, 'tops', 'women-tops', 1),
(9, 2, 'bottoms', 'women-bottoms', 2),
(10, 2, 'outerwear', 'women-outerwear', 3),
(11, 2, 'accessories', 'women-accessories', 4),
(12, 2, 'footwear', 'women-footwear', 5);

-- table: products
create table `products` (
  `id` int(11) unsigned not null auto_increment,
  `title` varchar(200) not null,
  `slug` varchar(200) not null,
  `description` text,
  `price` decimal(10,2) not null,
  `category_id` int(11) unsigned not null,
  `style` varchar(50) default null,
  `color` varchar(50) default null,
  `limited_drop` tinyint(1) default 0,
  `popularity_score` int(11) default 0,
  `created_at` timestamp default current_timestamp,
  primary key (`id`),
  unique key `slug` (`slug`),
  key `category_id` (`category_id`),
  key `style` (`style`),
  key `limited_drop` (`limited_drop`),
  key `created_at` (`created_at`),
  key `popularity_score` (`popularity_score`),
  constraint `fk_product_category` foreign key (`category_id`) references `categories` (`id`)
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed products (20 products across categories)
insert into `products` (`id`, `title`, `slug`, `description`, `price`, `category_id`, `style`, `color`, `limited_drop`, `popularity_score`) values
-- men tops
(1, 'void mesh longsleeve', 'void-mesh-longsleeve', 'semi-transparent mesh with reinforced seams. breathable yet structured.', 68.00, 3, 'goth', 'black', 0, 92),
(2, 'shattered graphic tee', 'shattered-graphic-tee', 'oversized fit with abstract glitch art print. heavy cotton.', 42.00, 3, 'grunge', 'charcoal', 0, 78),
(3, 'neon circuit hoodie', 'neon-circuit-hoodie', 'pullover hoodie with circuit-inspired embroidery and neon accents.', 89.00, 3, 'street alt', 'black', 1, 105),
-- men bottoms
(4, 'cargo shadow pants', 'cargo-shadow-pants', 'tactical-inspired cargo pants with chain details and multiple pockets.', 95.00, 4, 'punk', 'grey', 0, 88),
(5, 'distressed denim tears', 'distressed-denim-tears', 'heavily distressed jeans with asymmetric rips and raw hem.', 78.00, 4, 'grunge', 'dark blue', 0, 65),
-- men outerwear
(6, 'phantom trench coat', 'phantom-trench-coat', 'long flowing trench with buckle details and removable hood.', 185.00, 5, 'goth', 'black', 1, 120),
-- men accessories
(7, 'chain link choker', 'chain-link-choker', 'stainless steel chain choker with adjustable clasp. unisex.', 28.00, 6, 'punk', 'silver', 0, 95),
(8, 'eclipse ring set', 'eclipse-ring-set', 'set of 5 minimalist rings with moon phase engravings.', 35.00, 6, 'goth', 'silver', 0, 72),
-- men footwear
(9, 'platform combat boots', 'platform-combat-boots', 'chunky platform boots with buckle straps and lug sole.', 145.00, 7, 'goth', 'black', 0, 110),
-- women tops
(10, 'lace shadow crop top', 'lace-shadow-crop-top', 'delicate lace crop with corset-style lacing at front.', 52.00, 8, 'goth', 'black', 0, 85),
(11, 'y2k butterfly tee', 'y2k-butterfly-tee', 'baby tee with holographic butterfly print and fitted cut.', 38.00, 8, 'y2k', 'pink', 1, 98),
(12, 'mesh panel tank', 'mesh-panel-tank', 'athletic-inspired tank with sheer mesh side panels.', 44.00, 8, 'street alt', 'black', 0, 63),
-- women bottoms
(13, 'plaid chain skirt', 'plaid-chain-skirt', 'mini skirt with removable chain belt and safety pin details.', 65.00, 9, 'punk', 'red', 0, 89),
(14, 'velvet flare pants', 'velvet-flare-pants', 'high-waisted velvet pants with dramatic flare. vintage-inspired.', 82.00, 9, 'y2k', 'purple', 0, 74),
-- women outerwear
(15, 'cropped moto jacket', 'cropped-moto-jacket', 'vegan leather moto jacket with oversized lapels and metal zippers.', 158.00, 10, 'punk', 'black', 0, 102),
(16, 'oversized shearling coat', 'oversized-shearling-coat', 'faux shearling coat with dropped shoulders and deep pockets.', 198.00, 10, 'grunge', 'cream', 1, 77),
-- women accessories
(17, 'spike statement necklace', 'spike-statement-necklace', 'bold layered necklace with geometric spike pendants.', 48.00, 11, 'punk', 'silver', 0, 68),
(18, 'gothic cameo brooch', 'gothic-cameo-brooch', 'vintage-style cameo brooch with intricate filigree frame.', 32.00, 11, 'goth', 'antique gold', 0, 54),
-- women footwear
(19, 'mary jane platforms', 'mary-jane-platforms', 'chunky platform mary janes with adjustable strap and round toe.', 125.00, 12, 'y2k', 'black', 0, 115),
(20, 'holographic high tops', 'holographic-high-tops', 'canvas high-top sneakers with iridescent holographic finish.', 88.00, 12, 'street alt', 'silver', 1, 92);

-- table: product_images (exactly 2 per product)
create table `product_images` (
  `id` int(11) unsigned not null auto_increment,
  `product_id` int(11) unsigned not null,
  `image_path` varchar(255) not null,
  `sort_order` int(11) default 0,
  primary key (`id`),
  key `product_id` (`product_id`),
  constraint `fk_image_product` foreign key (`product_id`) references `products` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed product images (2 per product)
insert into `product_images` (`product_id`, `image_path`, `sort_order`) values
(1, 'assets/images/products/void-mesh-longsleeve-1.jpg', 1),
(1, 'assets/images/products/void-mesh-longsleeve-2.jpg', 2),
(2, 'assets/images/products/shattered-graphic-tee-1.jpg', 1),
(2, 'assets/images/products/shattered-graphic-tee-2.jpg', 2),
(3, 'assets/images/products/neon-circuit-hoodie-1.jpg', 1),
(3, 'assets/images/products/neon-circuit-hoodie-2.jpg', 2),
(4, 'assets/images/products/cargo-shadow-pants-1.jpg', 1),
(4, 'assets/images/products/cargo-shadow-pants-2.jpg', 2),
(5, 'assets/images/products/distressed-denim-tears-1.jpg', 1),
(5, 'assets/images/products/distressed-denim-tears-2.jpg', 2),
(6, 'assets/images/products/phantom-trench-coat-1.jpg', 1),
(6, 'assets/images/products/phantom-trench-coat-2.jpg', 2),
(7, 'assets/images/products/chain-link-choker-1.jpg', 1),
(7, 'assets/images/products/chain-link-choker-2.jpg', 2),
(8, 'assets/images/products/eclipse-ring-set-1.jpg', 1),
(8, 'assets/images/products/eclipse-ring-set-2.jpg', 2),
(9, 'assets/images/products/platform-combat-boots-1.jpg', 1),
(9, 'assets/images/products/platform-combat-boots-2.jpg', 2),
(10, 'assets/images/products/lace-shadow-crop-top-1.jpg', 1),
(10, 'assets/images/products/lace-shadow-crop-top-2.jpg', 2),
(11, 'assets/images/products/y2k-butterfly-tee-1.jpg', 1),
(11, 'assets/images/products/y2k-butterfly-tee-2.jpg', 2),
(12, 'assets/images/products/mesh-panel-tank-1.jpg', 1),
(12, 'assets/images/products/mesh-panel-tank-2.jpg', 2),
(13, 'assets/images/products/plaid-chain-skirt-1.jpg', 1),
(13, 'assets/images/products/plaid-chain-skirt-2.jpg', 2),
(14, 'assets/images/products/velvet-flare-pants-1.jpg', 1),
(14, 'assets/images/products/velvet-flare-pants-2.jpg', 2),
(15, 'assets/images/products/cropped-moto-jacket-1.jpg', 1),
(15, 'assets/images/products/cropped-moto-jacket-2.jpg', 2),
(16, 'assets/images/products/oversized-shearling-coat-1.jpg', 1),
(16, 'assets/images/products/oversized-shearling-coat-2.jpg', 2),
(17, 'assets/images/products/spike-statement-necklace-1.jpg', 1),
(17, 'assets/images/products/spike-statement-necklace-2.jpg', 2),
(18, 'assets/images/products/gothic-cameo-brooch-1.jpg', 1),
(18, 'assets/images/products/gothic-cameo-brooch-2.jpg', 2),
(19, 'assets/images/products/mary-jane-platforms-1.jpg', 1),
(19, 'assets/images/products/mary-jane-platforms-2.jpg', 2),
(20, 'assets/images/products/holographic-high-tops-1.jpg', 1),
(20, 'assets/images/products/holographic-high-tops-2.jpg', 2);

-- table: product_sizes
create table `product_sizes` (
  `id` int(11) unsigned not null auto_increment,
  `product_id` int(11) unsigned not null,
  `size` varchar(10) not null,
  `in_stock_qty` int(11) default 0,
  primary key (`id`),
  key `product_id` (`product_id`),
  constraint `fk_size_product` foreign key (`product_id`) references `products` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed sizes (alpha for tops/outerwear, numeric for bottoms/footwear)
-- tops: xs, s, m, l, xl, xxl
insert into `product_sizes` (`product_id`, `size`, `in_stock_qty`) values
(1, 'xs', 12), (1, 's', 18), (1, 'm', 25), (1, 'l', 20), (1, 'xl', 15), (1, 'xxl', 8),
(2, 'xs', 8), (2, 's', 15), (2, 'm', 22), (2, 'l', 18), (2, 'xl', 10), (2, 'xxl', 5),
(3, 's', 5), (3, 'm', 8), (3, 'l', 3), (3, 'xl', 2), (3, 'xxl', 0),
(10, 'xs', 14), (10, 's', 20), (10, 'm', 18), (10, 'l', 12), (10, 'xl', 6),
(11, 'xs', 3), (11, 's', 5), (11, 'm', 2), (11, 'l', 1), (11, 'xl', 0),
(12, 'xs', 10), (12, 's', 16), (12, 'm', 20), (12, 'l', 14), (12, 'xl', 8);

-- bottoms: numeric waist sizes 28, 30, 32, 34, 36
insert into `product_sizes` (`product_id`, `size`, `in_stock_qty`) values
(4, '28', 10), (4, '30', 18), (4, '32', 22), (4, '34', 15), (4, '36', 8),
(5, '28', 6), (5, '30', 12), (5, '32', 16), (5, '34', 10), (5, '36', 5),
(13, '28', 15), (13, '30', 20), (13, '32', 18), (13, '34', 10),
(14, '28', 8), (14, '30', 14), (14, '32', 16), (14, '34', 12), (14, '36', 6);

-- outerwear: xs, s, m, l, xl, xxl
insert into `product_sizes` (`product_id`, `size`, `in_stock_qty`) values
(6, 's', 4), (6, 'm', 6), (6, 'l', 3), (6, 'xl', 2), (6, 'xxl', 1),
(15, 'xs', 12), (15, 's', 18), (15, 'm', 20), (15, 'l', 14), (15, 'xl', 8),
(16, 's', 2), (16, 'm', 4), (16, 'l', 3), (16, 'xl', 1), (16, 'xxl', 0);

-- accessories: one size
insert into `product_sizes` (`product_id`, `size`, `in_stock_qty`) values
(7, 'one size', 50),
(8, 'one size', 35),
(17, 'one size', 28),
(18, 'one size', 20);

-- footwear: numeric shoe sizes 6, 7, 8, 9, 10, 11, 12
insert into `product_sizes` (`product_id`, `size`, `in_stock_qty`) values
(9, '6', 8), (9, '7', 12), (9, '8', 18), (9, '9', 22), (9, '10', 20), (9, '11', 14), (9, '12', 10),
(19, '6', 18), (19, '7', 22), (19, '8', 25), (19, '9', 20), (19, '10', 15), (19, '11', 8),
(20, '6', 4), (20, '7', 6), (20, '8', 8), (20, '9', 5), (20, '10', 3), (20, '11', 2), (20, '12', 1);

-- table: carts (for logged-in users)
create table `carts` (
  `id` int(11) unsigned not null auto_increment,
  `user_id` int(11) unsigned not null,
  `product_id` int(11) unsigned not null,
  `size` varchar(10) not null,
  `qty` int(11) default 1,
  `added_at` timestamp default current_timestamp,
  primary key (`id`),
  key `user_id` (`user_id`),
  key `product_id` (`product_id`),
  constraint `fk_cart_user` foreign key (`user_id`) references `users` (`id`) on delete cascade,
  constraint `fk_cart_product` foreign key (`product_id`) references `products` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- table: wishlists
create table `wishlists` (
  `user_id` int(11) unsigned not null,
  `product_id` int(11) unsigned not null,
  `created_at` timestamp default current_timestamp,
  primary key (`user_id`, `product_id`),
  key `product_id` (`product_id`),
  constraint `fk_wishlist_user` foreign key (`user_id`) references `users` (`id`) on delete cascade,
  constraint `fk_wishlist_product` foreign key (`product_id`) references `products` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- table: orders
create table `orders` (
  `id` int(11) unsigned not null auto_increment,
  `user_id` int(11) unsigned default null,
  `total` decimal(10,2) not null,
  `shipping_name` varchar(150) not null,
  `shipping_email` varchar(150) not null,
  `shipping_address` varchar(255) not null,
  `shipping_city` varchar(100) not null,
  `shipping_state` varchar(100) not null,
  `shipping_zip` varchar(20) not null,
  `shipping_country` varchar(100) not null,
  `status` enum('pending','processing','shipped','delivered','cancelled') default 'pending',
  `created_at` timestamp default current_timestamp,
  primary key (`id`),
  key `user_id` (`user_id`),
  key `status` (`status`),
  constraint `fk_order_user` foreign key (`user_id`) references `users` (`id`) on delete set null
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- table: order_items
create table `order_items` (
  `id` int(11) unsigned not null auto_increment,
  `order_id` int(11) unsigned not null,
  `product_id` int(11) unsigned not null,
  `product_title` varchar(200) not null,
  `size` varchar(10) not null,
  `qty` int(11) not null,
  `unit_price` decimal(10,2) not null,
  primary key (`id`),
  key `order_id` (`order_id`),
  key `product_id` (`product_id`),
  constraint `fk_orderitem_order` foreign key (`order_id`) references `orders` (`id`) on delete cascade,
  constraint `fk_orderitem_product` foreign key (`product_id`) references `products` (`id`) on delete cascade
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- table: reviews
create table `reviews` (
  `id` int(11) unsigned not null auto_increment,
  `product_id` int(11) unsigned not null,
  `user_id` int(11) unsigned default null,
  `rating` tinyint(1) not null,
  `review_text` text,
  `reviewer_name` varchar(100) not null,
  `created_at` timestamp default current_timestamp,
  primary key (`id`),
  key `product_id` (`product_id`),
  key `user_id` (`user_id`),
  constraint `fk_review_product` foreign key (`product_id`) references `products` (`id`) on delete cascade,
  constraint `fk_review_user` foreign key (`user_id`) references `users` (`id`) on delete set null
) engine=innodb default charset=utf8mb4 collate=utf8mb4_unicode_ci;

-- seed reviews (3-5 per product for variety)
insert into `reviews` (`product_id`, `user_id`, `rating`, `review_text`, `reviewer_name`) values
(1, 2, 5, 'the mesh is so soft and the fit is perfect. been wearing it nonstop.', 'alex k.'),
(1, null, 4, 'love the aesthetic but runs slightly large. size down if you want fitted.', 'jordan'),
(1, null, 5, 'obsessed with this piece. pairs with everything.', 'riley m.'),
(2, null, 5, 'print is even better in person. heavy quality cotton.', 'sam'),
(2, 2, 4, 'great oversized fit, washed well. one thread came loose but easy fix.', 'test customer'),
(3, null, 5, 'the embroidery detail is insane. worth every penny.', 'morgan'),
(3, null, 5, 'sold out everywhere. so glad i grabbed this drop.', 'casey'),
(3, null, 4, 'love it but wish it came in more colors.', 'taylor b.'),
(4, null, 5, 'best cargo pants i own. chains dont feel cheap at all.', 'avery'),
(4, null, 5, 'so many compliments. fit is spot on.', 'dakota'),
(6, null, 5, 'dramatic and elegant. feels like a statement piece.', 'emerson'),
(6, null, 5, 'the hood is detachable which is perfect. quality is top tier.', 'reese'),
(10, 2, 4, 'cute crop but lacing takes forever. still love it though.', 'test customer'),
(10, null, 5, 'so flattering and delicate. instant favorite.', 'charlie'),
(11, null, 5, 'baby tee perfection. holographic print is chef kiss.', 'sage'),
(11, null, 5, 'grabbed this before it sold out. no regrets.', 'phoenix'),
(13, null, 4, 'chain is removable which i appreciate. skirt fits great.', 'rowan'),
(13, null, 5, 'punk vibes done right. safety pins stay secure.', 'quinn'),
(19, null, 5, 'chunky platforms without the pain. these are so comfy.', 'skylar'),
(19, null, 5, 'obsessed. they go with everything.', 'river'),
(20, null, 4, 'holographic finish is stunning. runs half size small.', 'ash');

commit;
