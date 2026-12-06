CREATE DATABASE IF NOT EXISTS krishibondhu_ai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE krishibondhu_ai;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('farmer','admin') NOT NULL DEFAULT 'farmer',
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE farmer_profiles (
  profile_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  phone VARCHAR(20),
  district VARCHAR(60),
  upazila VARCHAR(60),
  land_area_decimal DECIMAL(10,2),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE crops (
  crop_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_name VARCHAR(80) NOT NULL UNIQUE,
  crop_name_bn VARCHAR(80)
) ENGINE=InnoDB;

CREATE TABLE crop_diseases (
  disease_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_id INT NOT NULL,
  disease_name VARCHAR(120) NOT NULL,
  description TEXT,
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
) ENGINE=InnoDB;

CREATE TABLE crop_images (
  image_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  file_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(50),
  file_size INT,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE disease_screening_reports (
  result_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  image_id INT NOT NULL,
  disease_id INT NULL,
  possible_issue VARCHAR(200),
  ai_explanation TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (image_id) REFERENCES crop_images(image_id) ON DELETE CASCADE,
  FOREIGN KEY (disease_id) REFERENCES crop_diseases(disease_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE bengali_chat_sessions (
  chat_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  user_message TEXT NOT NULL,
  ai_reply TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE fertilizer_guidelines (
  guideline_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_id INT NOT NULL,
  urea_kg_per_decimal DECIMAL(8,3),
  tsp_kg_per_decimal DECIMAL(8,3),
  mop_kg_per_decimal DECIMAL(8,3),
  source_title VARCHAR(255),
  source_url VARCHAR(255),
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
) ENGINE=InnoDB;

CREATE TABLE fertilizer_calculations (
  calc_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  crop_id INT NOT NULL,
  land_area_decimal DECIMAL(10,2) NOT NULL,
  urea_kg DECIMAL(10,2),
  tsp_kg DECIMAL(10,2),
  mop_kg DECIMAL(10,2),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (crop_id) REFERENCES crops(crop_id)
) ENGINE=InnoDB;

CREATE TABLE weather_alerts (
  alert_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  location VARCHAR(100) NOT NULL,
  temperature_c DECIMAL(5,2),
  humidity_pct INT,
  advisory TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admin_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  action VARCHAR(200) NOT NULL,
  target_user_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES users(user_id)
) ENGINE=InnoDB;