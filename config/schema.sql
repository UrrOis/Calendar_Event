-- run this SQL in your MySQL client to create necessary tables

CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` tinyint NOT NULL DEFAULT 0 COMMENT '0=user,1=operator,2=admin',
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1=active,0=inactive',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT 1 COMMENT '1=aktif,0=nonaktif',
  `capacity` int DEFAULT 0,
  `event_date` date NOT NULL,
  `start_time` time NULL,
  `end_time` time NULL,
  `location` varchar(255) DEFAULT NULL,
  `description` text,
  `additional_info` text,
  `image` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
