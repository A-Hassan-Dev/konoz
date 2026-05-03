-- Konoz United - All in one DB setup
-- Run this file once in MySQL to create schema + seed data.

CREATE DATABASE IF NOT EXISTS konoz_hotels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE konoz_hotels;

-- Schema
CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    stars DECIMAL(3,1) NOT NULL DEFAULT 5.0,
    meals VARCHAR(60) NOT NULL DEFAULT 'FB',
    logo_path VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE hotels MODIFY stars DECIMAL(3,1) NOT NULL DEFAULT 5.0;

-- Compatibility: if importing into an OLD database schema that lacked logo_path
SET @k_db := DATABASE();

SET @k_sql :=
  (SELECT CASE
      WHEN COUNT(*) = 0 THEN
        CONCAT(
          'ALTER TABLE `',
          REPLACE(@k_db,'`','``'),
          '`.`hotels` ADD COLUMN logo_path VARCHAR(255) NULL DEFAULT NULL'
        )
      ELSE
        'SELECT 1'
   END AS x
    FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @k_db
     AND TABLE_NAME = 'hotels'
     AND COLUMN_NAME = 'logo_path');

PREPARE k_stmt FROM @k_sql;
EXECUTE k_stmt;
DEALLOCATE PREPARE k_stmt;

CREATE TABLE IF NOT EXISTS periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hotel_id INT NOT NULL,
    from_gregorian DATE NOT NULL,
    to_gregorian DATE NOT NULL,
    from_hijri VARCHAR(40) NOT NULL,
    to_hijri VARCHAR(40) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_period_hotel FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    dbl DECIMAL(10,2) NOT NULL DEFAULT 0,
    trpl DECIMAL(10,2) NOT NULL DEFAULT 0,
    quad DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_price_period FOREIGN KEY (period_id) REFERENCES periods(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name VARCHAR(180) NOT NULL,
    account_name VARCHAR(255) NOT NULL,
    account_number VARCHAR(80) NOT NULL,
    iban VARCHAR(80) NOT NULL,
    swift_code VARCHAR(40) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    name VARCHAR(180) NOT NULL,
    role VARCHAR(180) NOT NULL,
    phone VARCHAR(80) NOT NULL,
    email VARCHAR(180) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_member_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
);

-- Seed data
INSERT INTO hotels (name, stars, meals, logo_path) VALUES
('Movenpick Makkah', 5.0, 'FB', 'assets/img/hotels/movenpick.png'),
('Pullman Zamzam', 5.0, 'FB', 'assets/img/hotels/pullman-zamzam.png'),
('Olayan Ajyad', 5.0, 'FB', 'assets/img/hotels/olyan-hotels.png'),
('Prestige Ajyad', 4.5, 'FB', 'assets/img/hotels/prestige-ajyad.png'),
('Maysan Al Mashaer', 5.0, 'FB', 'assets/img/hotels/maysan.png'),
('Azka Al Safa', 5.0, 'FB', 'assets/img/hotels/azka-al-safa.png'),
('Al Massa Grand', 4.0, 'FB', 'assets/img/hotels/almassa.png'),
('Al Massa Dar Al Fayzeen', 4.0, 'FB', 'assets/img/hotels/ramada.png'),
('Snood Ajyad', 3.0, 'FB', 'assets/img/hotels/snood.png'),
('Sawaed Al Khair', 3.0, 'FB', NULL),
('Maysan Al Maqam', 4.0, 'FB', 'assets/img/hotels/maysan.png'),
('Nada Ajyad', 3.0, 'FB', NULL),
('Talal Ajyad', 3.0, 'FB', NULL),
('Badr Al Masah', 3.0, 'FB', NULL),
('Nawazi Towers', 4.0, 'FB', NULL),
('Snood Al Rayyan', 3.0, 'FB', 'assets/img/hotels/snood.png'),
('Al Barakah Mawddah', 3.0, 'FB', 'assets/img/hotels/mawaddah.png'),
('Maather Al Jiwaar', 3.0, 'FB', 'assets/img/hotels/maather.png'),
('Durrat Al Madinah', 3.5, 'FB', NULL),
('Al Madinah Azhar Salsabil', 3.5, 'FB', NULL);

INSERT INTO periods (hotel_id, from_gregorian, to_gregorian, from_hijri, to_hijri) VALUES
(1, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(2, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(3, '2026-06-16', '2026-08-01', '1 Muharram 1448', '18 Safar 1448'),
(3, '2026-08-01', '2026-10-05', '18 Safar 1448', '5 Rabie II 1448'),
(4, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(5, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(6, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(7, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(8, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(9, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(10, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(11, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(12, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(13, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(14, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(15, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(16, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(17, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(18, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(19, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448'),
(20, '2026-06-16', '2026-07-19', '1 Muharram 1448', '5 Safar 1448');

INSERT INTO prices (period_id, dbl, trpl, quad) VALUES
(1, 950, 1150, 1350),
(2, 950, 1150, 1350),
(3, 575, 675, 775),
(4, 670, 770, 870),
(5, 580, 680, 780),
(6, 520, 610, 700),
(7, 580, 670, 760),
(8, 450, 500, 550),
(9, 420, 470, 520),
(10, 450, 495, 540),
(11, 420, 465, 510),
(12, 450, 500, 550),
(13, 350, 395, 440),
(14, 310, 355, 400),
(15, 270, 315, 360),
(16, 190, 235, 280),
(17, 170, 210, 250),
(18, 380, 420, 460),
(19, 250, 290, 330),
(20, 0, 0, 530),
(21, 360, 405, 460);

INSERT INTO bank_accounts (bank_name, account_name, account_number, iban, swift_code, sort_order) VALUES
('SAUDI NATIONAL BANK (SNB)', 'COMPANY KNOWS METHADE TRAVEL AND TOURISM', '00400001365708', 'SA2710000000400001365708', 'NCBKSAJE', 1),
('BANK AL BILAD', 'KNOWS METHADE FOR TRAVEL AND TOURISM', '674141923930009', 'SA4115000674141923930009', 'ALBISARI', 2);

INSERT INTO teams (name, sort_order) VALUES
('Management Team', 1),
('Sales Team', 2),
('Reservation Team', 3),
('Operation Team', 4),
('Accounting', 5),
('Indonesia Team', 6);

INSERT INTO team_members (team_id, name, role, phone, email, sort_order) VALUES
(1, 'MOHAMMED AL OTAIBI', 'GENERAL MANAGER', '00966533600030', 'info@konozunited.com', 1),
(1, 'TAREK AL HUDUBEY', 'EXECUTIVE DIRECTOR', '00966566641065', 'tarek.alhudeby@konozunited.com', 2),
(1, 'MOHAMMED SHABAT', 'ADMINISTRATIVE DIRECTOR', '00966548199948', 'mohammed.shabat@konozunited.com', 3),
(2, 'MOHAMMED SOLIMAN', 'SALES', '00966547402853', 'sales@konozunited.com', 1),
(2, 'ABD AL WAHAB AL SAIED', 'SALES', '00966542728017', 'sales@konozunited.com', 2),
(3, 'MAHMOUD ABU FADL', 'RESERVATION MANAGER', '00966549809936', 'reservation@konozunited.com', 1),
(3, 'SHADI AHMED', 'RESERVATION SUPERVISOR', '00966563484369', 'shadi.ahmed@konozunited.com', 2),
(3, 'AHMED AL KNANI', 'RESERVATION', '00966563484362', 'ahmed.knani@konozunited.com', 3),
(3, 'AHMED THARWAT', 'RESERVATION', '00966549100410', 'reservation@konozunited.com', 4),
(3, 'RAMY SHAWKY', 'RESERVATION', '00966549274401', 'ramy.shwky@konozunited.net', 5),
(3, 'HUSSAIN AHMED', 'RESERVATION', '00966545171440', 'reservation@konozunited.com', 6),
(4, 'HOSSAM EL SAYED', 'OPERATION MANAGER MADINAH', '00966545169440', 'operation@konozunited.com', 1),
(4, 'HESHAM AL ATTAR', 'OPERATION', '00966563326810', 'operation@konozunited.com', 2),
(4, 'MOHAMMED AL SHAHAT', 'OPERATION', '00966549644065', 'operation@konozunited.com', 3),
(4, 'AHMED SOLIMAN', 'OPERATION', '00966563484158', 'operation@konozunited.com', 4),
(5, 'YOSSEF GAMAL', 'ACCOUNTANT', '00966563484361', 'N/A', 1),
(5, 'OMAR MEKKI', 'ACCOUNTANT', '00966549314403', 'N/A', 2),
(6, 'MOHAMMED ABD AL RAHIM', 'INDONESIA BRANCH MANAGER', '00966566535014', 'sales@konozunited.com', 1),
(6, 'ABD ALLAH ADEL', 'SALES', '00966563484158', 'sales@konozunited.com', 2),
(6, 'BELIA INTAN NURAINI', 'STAFF SALES EXECUTIVE', '0811-1006-7353', 'N/A', 3),
(6, 'NURHANA KUSTIA', 'STAFF SALES EXECUTIVE', '0811-1183-6951', 'N/A', 4),
(6, 'JENA', 'STAFF SALES EXECUTIVE', '0811-1183-6951', 'N/A', 5),
(6, 'DESI LIA RAMADHANI', 'RESERVATION', '0811-1006-7352', 'N/A', 6),
(6, 'WIDIA SETIANI', 'RESERVATION', '0811-1180-7328', 'N/A', 7),
(6, 'LAILATURROHMAH', 'ACCOUNTING', '0811-1180-7327', 'N/A', 8);

