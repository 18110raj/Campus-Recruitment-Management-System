-- Campus Recruitment Management System
-- MySQL / MariaDB
-- Import this file in phpMyAdmin after creating/selecting your hosting database.

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS students (
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  dob DATE NOT NULL,
  branch VARCHAR(20) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  cpi DECIMAL(4,2) NOT NULL,
  `12p` DECIMAL(5,2) NOT NULL,
  `10p` DECIMAL(5,2) NOT NULL,
  pwd VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  degree VARCHAR(20) NOT NULL,
  extra VARCHAR(50) NOT NULL DEFAULT ' ',
  PRIMARY KEY (email),
  KEY idx_students_name (name),
  KEY idx_students_degree_branch (degree, branch),
  CONSTRAINT chk_students_cpi CHECK (cpi >= 0 AND cpi <= 10),
  CONSTRAINT chk_students_12p CHECK (`12p` >= 0 AND `12p` <= 100),
  CONSTRAINT chk_students_10p CHECK (`10p` >= 0 AND `10p` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS companys (
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  pwd VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  location VARCHAR(150) NOT NULL,
  ceo VARCHAR(150) NOT NULL,
  cto VARCHAR(150) NOT NULL,
  hr VARCHAR(150) NOT NULL,
  worth DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  found VARCHAR(50) NOT NULL,
  founder VARCHAR(150) NOT NULL,
  extra VARCHAR(50) NOT NULL DEFAULT ' ',
  PRIMARY KEY (email),
  UNIQUE KEY uq_company_name (name),
  KEY idx_company_name (name),
  CONSTRAINT chk_company_worth CHECK (worth >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vacancy (
  job_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_name VARCHAR(150) NOT NULL,
  job_title VARCHAR(120) NOT NULL,
  salary DECIMAL(10,2) NOT NULL,
  location VARCHAR(120) NOT NULL,
  deadline DATE NOT NULL,
  bond TINYINT UNSIGNED NOT NULL DEFAULT 0,
  age_e SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  degree_e VARCHAR(20) NOT NULL,
  cpi_e DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  year_e SMALLINT UNSIGNED NOT NULL DEFAULT 2000,
  `12p_e` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `10p_e` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (job_id),
  KEY idx_vacancy_company (company_name),
  KEY idx_vacancy_deadline (deadline),
  CONSTRAINT chk_vacancy_salary CHECK (salary > 0),
  CONSTRAINT chk_vacancy_bond CHECK (bond BETWEEN 0 AND 20),
  CONSTRAINT chk_vacancy_cpi CHECK (cpi_e >= 0 AND cpi_e <= 10),
  CONSTRAINT chk_vacancy_12p CHECK (`12p_e` >= 0 AND `12p_e` <= 100),
  CONSTRAINT chk_vacancy_10p CHECK (`10p_e` >= 0 AND `10p_e` <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS applications (
  app_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  job_id INT UNSIGNED NOT NULL,
  s_mail VARCHAR(190) NOT NULL,
  c_mail VARCHAR(190) NOT NULL,
  status TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (app_id),
  UNIQUE KEY uq_application_job_student (job_id, s_mail),
  KEY idx_app_student (s_mail),
  KEY idx_app_company (c_mail),
  KEY idx_app_status (status),
  CONSTRAINT fk_app_job FOREIGN KEY (job_id) REFERENCES vacancy(job_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT chk_application_status CHECK (status IN (-1, 0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional sample admin is NOT stored here. Admin authentication is configured in config/admin.php.
