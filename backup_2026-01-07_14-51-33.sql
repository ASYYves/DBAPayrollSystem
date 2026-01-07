

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int DEFAULT NULL,
  `log_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Present','Absent','Leave') DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;



DROP TABLE IF EXISTS `departments`;
CREATE TABLE `departments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `dept_name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_name` (`dept_name`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `departments` VALUES('1', 'HR');
INSERT INTO `departments` VALUES('2', 'IT');
INSERT INTO `departments` VALUES('3', 'Sales');


DROP TABLE IF EXISTS `employees`;
CREATE TABLE `employees` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `department` varchar(50) DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `employees` VALUES('1', 'Juan Tamad', 'IT', '1000.00', '2026-01-07 22:51:11');
INSERT INTO `employees` VALUES('2', 'Pedro Hil', 'HR', '2000.00', '2026-01-07 22:51:11');
INSERT INTO `employees` VALUES('3', 'Tangol', 'Sales', '5000.00', '2026-01-07 22:51:11');


DROP TABLE IF EXISTS `payroll`;
CREATE TABLE `payroll` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int DEFAULT NULL,
  `days_worked` int DEFAULT NULL,
  `hours_worked` float DEFAULT '0',
  `days_absent` int DEFAULT '0',
  `deductions` decimal(10,2) DEFAULT NULL,
  `net_pay` decimal(10,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `payroll_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;



DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `users` VALUES('1', 'admin', '$2y$10$gzSqomoZj2UdCyIx4Sl6N.gEVM7h/ez65J9NrIhKHnBLYKtnkaseq', 'admin');
INSERT INTO `users` VALUES('2', 'user', '$2y$10$bj0j/I3hpuWzrswGlcAJVeoIEifrVZk6L0zg7p/jrajgdqbATPISy', 'user');


DROP TABLE IF EXISTS `view_monthly_report`;
CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `view_monthly_report` AS select date_format(`payroll`.`payroll_date`,'%M %Y') AS `month_year`,date_format(`payroll`.`payroll_date`,'%Y-%m') AS `sort_date`,sum(`payroll`.`net_pay`) AS `total_payout`,count(`payroll`.`id`) AS `total_transactions` from `payroll` group by date_format(`payroll`.`payroll_date`,'%Y-%m');

