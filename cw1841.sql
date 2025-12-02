/*
SQLyog Ultimate v10.00 Beta1
MySQL - 5.5.5-10.4.32-MariaDB : Database - student_qa_system
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`student_qa_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `student_qa_system`;

/*Table structure for table `answers` */

DROP TABLE IF EXISTS `answers`;

CREATE TABLE `answers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `question_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_accepted` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `answers_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `answers_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `answers` */

insert  into `answers`(`id`,`question_id`,`user_id`,`content`,`created_at`,`is_accepted`) values (1,1,4,'You can solve this by using foreach loop','2025-12-01 22:23:27',1);

/*Table structure for table `contact_messages` */

DROP TABLE IF EXISTS `contact_messages`;

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `contact_messages` */

insert  into `contact_messages`(`id`,`name`,`email`,`subject`,`message`,`created_at`,`is_read`) values (1,'John','john@test.com','Help','Test message','2025-12-01 22:41:16',0);

/*Table structure for table `modules` */

DROP TABLE IF EXISTS `modules`;

CREATE TABLE `modules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `module_code` varchar(20) NOT NULL,
  `module_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `module_code` (`module_code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `modules` */

insert  into `modules`(`id`,`module_code`,`module_name`,`description`,`created_at`) values (1,'COMP1841','Web Programming 1','Introduction to web programming with PHP and MySQL','2025-12-01 21:40:09'),(2,'COMP1851','Web Programming 2','Advanced web development techniques','2025-12-01 21:40:09'),(3,'COMP1234','Database Systems','Database design and implementation','2025-12-01 21:40:09'),(4,'COMP1678','Mobile App Development','Creating mobile applications for iOS and Android','2025-12-01 21:40:09');

/*Table structure for table `questions` */

DROP TABLE IF EXISTS `questions`;

CREATE TABLE `questions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_resolved` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `module_id` (`module_id`),
  CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questions_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `questions` */

insert  into `questions`(`id`,`title`,`content`,`image_path`,`user_id`,`module_id`,`created_at`,`updated_at`,`is_resolved`) values (1,'How to use PDO in PHP?','I am trying to connect to MySQL using PDO but keep getting errors. Can someone help?',NULL,1,1,'2025-12-01 21:40:16','2025-12-01 22:24:56',1),(2,'Best practices for database design','What are some best practices when designing a relational database?',NULL,2,3,'2025-12-01 21:40:16','2025-12-01 21:40:16',0),(3,'PHP form validation','How to properly validate form data in PHP before inserting into database?',NULL,1,1,'2025-12-01 21:40:16','2025-12-01 21:40:16',0),(4,'CSS framework recommendations','Which CSS framework is better for beginners - Bootstrap or Tailwind?',NULL,2,2,'2025-12-01 21:40:16','2025-12-01 21:40:16',0);

/*Table structure for table `users` */

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `avatar_path` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`first_name`,`last_name`,`username`,`email`,`password`,`role`,`created_at`,`is_active`,`avatar_path`,`bio`,`updated_at`,`reset_token`,`reset_token_expiry`) values (1,'John','Doe','john_doe','john@student.com','123456','student','2025-12-01 21:40:01',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL),(2,'Jane','Smith','jane_smith','jane@student.com','123456','student','2025-12-01 21:40:01',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL),(3,'admin','user','admin_user','admin@university.com','admin1234','admin','2025-12-01 21:40:01',1,NULL,'','2025-12-01 23:00:26',NULL,NULL),(4,'student','1','student1','student1@gmail.com','1vqmc5VD','student','2025-12-01 21:51:12',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL),(5,'le','thinh','le thinh','lethinh09022005@gmail.com','123456','student','2025-12-01 22:34:17',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL),(6,'Le','Thinh','thinhlekameyoko','thinhle09022005@gmail.com','NBvWX@b7','student','2025-12-01 22:36:32',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL),(8,'John ','Wick','john Wick','johnwick@gmail.com','123456','student','2025-12-01 22:45:06',1,NULL,NULL,'2025-12-01 22:58:07',NULL,NULL);

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
