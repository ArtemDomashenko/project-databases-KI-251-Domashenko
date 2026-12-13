CREATE TABLE `Category` (
  `category_id` integer PRIMARY KEY AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(200)
);

CREATE TABLE `Client` (
  `client_id` integer PRIMARY KEY AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL
);

CREATE TABLE `AutoPart` (
  `part_id` integer PRIMARY KEY AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `manufacturer` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock_quantity` integer NOT NULL,
  `description` varchar(200),
  `category_id` integer NOT NULL
);

CREATE TABLE `Orders` (
  `order_id` integer PRIMARY KEY AUTO_INCREMENT,
  `client_id` integer NOT NULL,
  `order_date` date NOT NULL,
  `status` varchar(20) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL
);

CREATE TABLE `OrderItem` (
  `order_item_id` integer PRIMARY KEY AUTO_INCREMENT,
  `order_id` integer NOT NULL,
  `part_id` integer NOT NULL,
  `quantity` integer NOT NULL,
  `price` decimal(10,2) NOT NULL
);

ALTER TABLE `AutoPart` ADD FOREIGN KEY (`category_id`) REFERENCES `Category` (`category_id`);

ALTER TABLE `Orders` ADD FOREIGN KEY (`client_id`) REFERENCES `Client` (`client_id`);

ALTER TABLE `OrderItem` ADD FOREIGN KEY (`order_id`) REFERENCES `Orders` (`order_id`);

ALTER TABLE `OrderItem` ADD FOREIGN KEY (`part_id`) REFERENCES `AutoPart` (`part_id`);
