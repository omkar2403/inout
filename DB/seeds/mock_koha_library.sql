-- Mock Koha Library database for local manual testing of In Out Management System
CREATE DATABASE IF NOT EXISTS `koha_library`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `koha_library`;

CREATE TABLE IF NOT EXISTS `branches` (
  `branchcode` VARCHAR(10) NOT NULL PRIMARY KEY,
  `branchname` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `categories` (
  `categorycode` VARCHAR(10) NOT NULL PRIMARY KEY,
  `description` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `borrowers` (
  `borrowernumber` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `cardnumber` VARCHAR(32) NOT NULL UNIQUE,
  `title` VARCHAR(30) DEFAULT '',
  `firstname` VARCHAR(100) NOT NULL,
  `surname` VARCHAR(100) NOT NULL,
  `sex` VARCHAR(1) DEFAULT '',
  `categorycode` VARCHAR(10) DEFAULT '',
  `branchcode` VARCHAR(10) DEFAULT '',
  `sort1` VARCHAR(80) DEFAULT '',
  `sort2` VARCHAR(80) DEFAULT '',
  `mobile` VARCHAR(50) DEFAULT '',
  `email` VARCHAR(120) DEFAULT '',
  `dateexpiry` DATE NOT NULL,
  `debarred` DATE DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `patronimage` (
  `borrowernumber` INT NOT NULL PRIMARY KEY,
  `mimetype` VARCHAR(15) NOT NULL DEFAULT 'image/jpeg',
  `imagefile` MEDIUMBLOB NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `branches` (`branchcode`, `branchname`) VALUES
  ('MAIN', 'Main Campus Library'),
  ('ENG',  'Engineering Block'),
  ('SCI',  'Science Reading Room');

INSERT IGNORE INTO `categories` (`categorycode`, `description`) VALUES
  ('UG',  'Undergraduate Student'),
  ('PG',  'Postgraduate Student'),
  ('FAC', 'Faculty'),
  ('RES', 'Research Scholar');

INSERT IGNORE INTO `borrowers`
  (`borrowernumber`, `cardnumber`, `title`, `firstname`, `surname`, `sex`, `categorycode`, `branchcode`, `sort1`, `sort2`, `mobile`, `email`, `dateexpiry`, `debarred`)
VALUES
  (1, 'USN001', 'Mr',  'Aarav',   'Sharma',   'M', 'UG',  'MAIN', 'CS',   'Sem 4', '9876543210', 'aarav.sharma@example.edu',   DATE_ADD(CURDATE(), INTERVAL 365 DAY), NULL),
  (2, 'USN002', 'Ms',  'Priya',   'Nair',     'F', 'UG',  'MAIN', 'EC',   'Sem 6', '9876543211', 'priya.nair@example.edu',     DATE_ADD(CURDATE(), INTERVAL 365 DAY), NULL),
  (3, 'USN003', 'Mr',  'Liam',    'O''Brien', 'M', 'PG',  'ENG',  'ME',   'Sem 2', '9876543212', 'liam.obrien@example.edu',    DATE_ADD(CURDATE(), INTERVAL 365 DAY), NULL),
  (4, 'USN004', 'Dr',  'Meera',   'Iyer',     'F', 'FAC', 'SCI',  'PHY',  'Staff', '9876543213', 'meera.iyer@example.edu',     DATE_ADD(CURDATE(), INTERVAL 730 DAY), NULL),
  (5, 'USN005', 'Ms',  'Ananya',  'Verma',    'F', 'RES', 'MAIN', 'BIO',  'PhD',   '9876543214', 'ananya.verma@example.edu',   DATE_ADD(CURDATE(), INTERVAL 5 DAY),   NULL),
  (6, 'USN006', 'Mr',  'Rohan',   'Patel',    'M', 'UG',  'ENG',  'CS',   'Sem 2', '9876543215', 'rohan.patel@example.edu',    DATE_ADD(CURDATE(), INTERVAL 200 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY)),
  (7, 'USN007', 'Ms',  'Kavya',   'Menon',    'F', 'PG',  'SCI',  'CHEM', 'Sem 4', '9876543216', 'kavya.menon@example.edu',    DATE_SUB(CURDATE(), INTERVAL 30 DAY),  NULL),
  (8, 'USN008', 'Mr',  'Vikram',  'Desai',    'M', 'UG',  'MAIN', 'CE',   'Sem 8', '9876543217', 'vikram.desai@example.edu',   DATE_ADD(CURDATE(), INTERVAL 180 DAY), NULL),
  (9, 'USN009', 'Ms',  'Neha',    'Kulkarni', 'F', 'UG',  'MAIN', 'CS',   'Sem 4', '9876543218', 'neha.kulkarni@example.edu',  DATE_ADD(CURDATE(), INTERVAL 365 DAY), NULL),
  (10,'USN010', 'Mr',  'Arjun',   'Reddy',    'M', 'FAC', 'ENG',  'EE',   'Staff', '9876543219', 'arjun.reddy@example.edu',    DATE_ADD(CURDATE(), INTERVAL 730 DAY), NULL);
