-- CareerBridge MySQL schema. Import in phpMyAdmin (or: mysql -u root < database.sql)
CREATE DATABASE IF NOT EXISTS careerbridge_ml CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE careerbridge_ml;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('student','recruiter') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS student_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  full_name VARCHAR(120), phone VARCHAR(40), location VARCHAR(120),
  education TEXT, skills TEXT, experience TEXT, resume VARCHAR(255), profile_info TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS companies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recruiter_id INT UNSIGNED NOT NULL UNIQUE,
  company_name VARCHAR(160) NOT NULL, logo VARCHAR(255), industry VARCHAR(120),
  location VARCHAR(160), website VARCHAR(255), email VARCHAR(190), phone VARCHAR(40),
  description TEXT, founded_year SMALLINT UNSIGNED, company_size VARCHAR(60),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- jobs AND internships (kind column), as in the existing site
CREATE TABLE IF NOT EXISTS jobs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT UNSIGNED NULL,
  recruiter_id INT UNSIGNED NOT NULL,
  kind ENUM('job','internship') NOT NULL DEFAULT 'job',
  title VARCHAR(190) NOT NULL, company_name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL, location VARCHAR(160) NOT NULL,
  job_type VARCHAR(60), work_mode VARCHAR(40), category VARCHAR(100),
  skills TEXT, experience VARCHAR(60), qualifications TEXT,
  min_salary VARCHAR(20), max_salary VARCHAR(20), salary_undisclosed TINYINT(1) DEFAULT 0,
  duration VARCHAR(60), vacancies VARCHAR(10), deadline DATE,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
  FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- job_id / recruiter_id are NULL for the built-in demo cards (visible to every recruiter)
CREATE TABLE IF NOT EXISTS applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NULL,
  recruiter_id INT UNSIGNED NULL,
  kind ENUM('job','internship') NOT NULL,
  title VARCHAR(190) NOT NULL, company VARCHAR(160) NOT NULL, location VARCHAR(160),
  phone VARCHAR(40), education TEXT, skills TEXT, experience TEXT,
  cover_letter TEXT, expected_salary VARCHAR(40), resume VARCHAR(255),
  status ENUM('Pending','Under Review','Shortlisted','Rejected','Interview') NOT NULL DEFAULT 'Pending',
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY one_per_job (user_id, title, company),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL,
  FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  recruiter_id INT UNSIGNED NOT NULL,
  application_id INT UNSIGNED NULL,
  candidate_name VARCHAR(120) NOT NULL, candidate_email VARCHAR(190) NOT NULL,
  job_title VARCHAR(190) NOT NULL,
  type ENUM('Online','In-Person') NOT NULL,
  interview_date DATE NOT NULL, interview_time TIME NOT NULL, duration SMALLINT DEFAULT 30,
  interviewer VARCHAR(120), meeting_link VARCHAR(255), location VARCHAR(255), notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (recruiter_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120), email VARCHAR(190), subject VARCHAR(190), message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
