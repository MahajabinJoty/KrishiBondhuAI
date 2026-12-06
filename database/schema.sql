-- KrishiBondhu AI - 3NF MySQL Database Schema
-- Team: CSE4104-7B-T04 | Course: CSE 4104

CREATE DATABASE IF NOT EXISTS krishibondhu_ai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE krishibondhu_ai;

-- 1. Users (Farmers and Admins)
CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  phone_number VARCHAR(15) UNIQUE DEFAULT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('farmer', 'admin') NOT NULL DEFAULT 'farmer',
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Farmer Profiles (1-to-1 with users)
CREATE TABLE IF NOT EXISTS farmer_profiles (
  profile_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNIQUE NOT NULL,
  district VARCHAR(50) NOT NULL DEFAULT 'Dhaka',
  upazila VARCHAR(50) NOT NULL DEFAULT '',
  land_area_bigha DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  primary_crop VARCHAR(100) DEFAULT '',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profile_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Supported Crops
CREATE TABLE IF NOT EXISTS crops (
  crop_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_name_bn VARCHAR(100) NOT NULL,
  crop_name_en VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  season VARCHAR(50) NOT NULL,
  optimal_temp VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

-- 4. Crop Diseases Reference
CREATE TABLE IF NOT EXISTS crop_diseases (
  disease_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_id INT NOT NULL,
  disease_name_bn VARCHAR(100) NOT NULL,
  symptoms_bn TEXT NOT NULL,
  prevention_tips TEXT NOT NULL,
  organic_remedy TEXT NOT NULL,
  CONSTRAINT fk_disease_crop FOREIGN KEY (crop_id)
    REFERENCES crops(crop_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Disease Screening Reports
CREATE TABLE IF NOT EXISTS disease_screening_reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  crop_id INT DEFAULT NULL,
  disease_id INT DEFAULT NULL,
  leaf_image_path VARCHAR(255) NOT NULL,
  ai_diagnosis_bn TEXT DEFAULT NULL,
  confidence_score DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  status ENUM('uploaded', 'analyzed', 'failed') NOT NULL DEFAULT 'uploaded',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_report_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_report_crop FOREIGN KEY (crop_id)
    REFERENCES crops(crop_id) ON DELETE SET NULL,
  CONSTRAINT fk_report_disease FOREIGN KEY (disease_id)
    REFERENCES crop_diseases(disease_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 6. Bengali AI Chat Sessions
CREATE TABLE IF NOT EXISTS bengali_chat_sessions (
  session_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  query_text_bn TEXT NOT NULL,
  ai_response_bn TEXT NOT NULL,
  input_type ENUM('text', 'voice') NOT NULL DEFAULT 'text',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_chat_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Fertilizer Guidelines (per bigha = 33 decimals)
CREATE TABLE IF NOT EXISTS fertilizer_guidelines (
  guideline_id INT AUTO_INCREMENT PRIMARY KEY,
  crop_id INT NOT NULL,
  urea_rate_bigha DECIMAL(6,2) NOT NULL,
  tsp_rate_bigha DECIMAL(6,2) NOT NULL,
  mop_rate_bigha DECIMAL(6,2) NOT NULL,
  application_stage TEXT NOT NULL,
  CONSTRAINT fk_guideline_crop FOREIGN KEY (crop_id)
    REFERENCES crops(crop_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Fertilizer Calculations History
CREATE TABLE IF NOT EXISTS fertilizer_calculations (
  calc_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  crop_id INT NOT NULL,
  land_area_bigha DECIMAL(6,2) NOT NULL,
  urea_kg DECIMAL(7,2) NOT NULL,
  tsp_kg DECIMAL(7,2) NOT NULL,
  mop_kg DECIMAL(7,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_calc_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE CASCADE,
  CONSTRAINT fk_calc_crop FOREIGN KEY (crop_id)
    REFERENCES crops(crop_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Weather Alerts
CREATE TABLE IF NOT EXISTS weather_alerts (
  alert_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  district_name VARCHAR(50) NOT NULL,
  temperature_c DECIMAL(4,1) NOT NULL,
  weather_condition VARCHAR(50) NOT NULL,
  advisory_message_bn TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_weather_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. Admin Activity Logs
CREATE TABLE IF NOT EXISTS admin_logs (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  action VARCHAR(100) NOT NULL,
  details TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id)
    REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================================
-- Seed Data (Demo Accounts, Common Bangladesh Crops & Guides)
-- Demo Password for both accounts: password
-- =========================================================

INSERT INTO users (user_id, full_name, phone_number, email, password_hash, role, status) VALUES
(1, 'Abdul Karim', '01712345678', 'karim8@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 'active'),
(2, 'Krishi Admin', '01800000000', 'admin@krishibondhu.ai', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

INSERT INTO farmer_profiles (user_id, district, upazila, land_area_bigha, primary_crop) VALUES
(1, 'Dhaka', 'Savar', 2.50, 'Rice (Boro)');

INSERT INTO crops (crop_id, crop_name_bn, crop_name_en, category, season, optimal_temp) VALUES
(1, 'ধান (বোরো/আমন)', 'Rice', 'Cereal', 'Boro / Aman', '20-35°C'),
(2, 'আলু', 'Potato', 'Tuber', 'Rabi', '15-25°C'),
(3, 'টমেটো', 'Tomato', 'Vegetable', 'Rabi / Summer', '18-28°C'),
(4, 'গম', 'Wheat', 'Cereal', 'Rabi', '15-25°C'),
(5, 'পাট', 'Jute', 'Fiber', 'Kharif-1', '24-35°C'),
(6, 'বেগুন', 'Brinjal', 'Vegetable', 'Year-round', '20-30°C');

INSERT INTO crop_diseases (crop_id, disease_name_bn, symptoms_bn, prevention_tips, organic_remedy) VALUES
(1, 'ধানের ব্লাস্ট রোগ (Rice Blast)',
 'পাতায় মাকু আকৃতির ধূসর-সাদা দাগ দেখা যায় এবং চারপাশে বাদামী কিনারা থাকে।',
 'সুষম সার ব্যবহার করুন, অতিরিক্ত ইউরিয়া এড়িয়ে চলুন এবং জমিতে পানি নিষ্কাশন ঠিক রাখুন।',
 'আক্রান্ত পাতা সংগ্রহ করে নষ্ট করুন এবং প্রয়োজনে কৃষি কর্মকর্তার পরামর্শে ট্রাইসাইক্লাজল গ্রুপের অনুমোদিত ব্যবস্থা নিন।'),
(1, 'বাদামী দাগ রোগ (Brown Spot)',
 'পাতায় ছোট ডিম্বাকৃতির বাদামী দাগ পড়ে এবং পাতা শুকিয়ে যেতে পারে।',
 'সুস্থ বীজ ব্যবহার করুন এবং মাটির পটাশ ও জৈব সার নিশ্চিত করুন।',
 'জৈব কম্পোস্ট ও নিম তেল (৫ মিলি/লিটার পানি) প্রাথমিক পর্যায়ে স্প্রে করা যেতে পারে।'),
(2, 'আলুর নাবি ধসা (Late Blight)',
 'পাতার কিনারায় পানি ভেজা কালচে দাগ এবং নিচের দিকে সাদা ছত্রাকের আস্তরণ দেখা যায়।',
 'রোগমুক্ত বীজ আলু ব্যবহার করুন এবং ঘন কুয়াশায় নিয়মিত মাঠ পর্যবেক্ষণ করুন।',
 'আক্রান্ত গাছ সরিয়ে ফেলুন এবং দ্রুত স্থানীয় কৃষি কর্মকর্তার পরামর্শ নিন।'),
(3, 'টমেটোর আগাম ধসা (Early Blight)',
 'নিচের বয়স্ক পাতায় গাঢ় বাদামী রঙের গোল রিংয়ের মতো দাগ হয়।',
 'ফসল পর্যায় অনুসরণ করুন এবং পাতা ভেজা অবস্থায় গাছ নাড়াচাড়া কম করুন।',
 'আক্রান্ত পাতা ছাঁটাই করে নিম পাতার নির্যাস ব্যবহার করা যেতে পারে।'),
(4, 'গমের পাতার মরিচা রোগ (Leaf Rust)',
 'পাতার উপরের দিকে ছোট কমলা-বাদামী গুঁড়ার মতো ফোস্কা দেখা যায়।',
 'প্রতিরোধী জাত (যেমন বারি গম) চাষ করুন এবং সময়মতো বপন করুন।',
 'আক্রান্ত অংশ আলাদা করুন এবং কৃষি সম্প্রসারণ অফিসারের সাথে যোগাযোগ করুন।'),
(6, 'বেগুনের ডগা ও ফল ছিদ্রকারী পোকা / পাতার দাগ',
 'কচি ডগা নেতিয়ে পড়ে বা পাতায় বাদামী দাগ দেখা যায়।',
 'আক্রান্ত ডগা কেটে মাটিতে পুঁতে ফেলুন এবং ফেরোমন ফাঁদ ব্যবহার করুন।',
 'নিম তেল ও সাবান পানির মিশ্রণ (সপ্তাহে ১ বার) স্প্রে করতে পারেন।');

-- Reference rates per Bigha (approx. 33 decimals, BARC reference demo values)
INSERT INTO fertilizer_guidelines (crop_id, urea_rate_bigha, tsp_rate_bigha, mop_rate_bigha, application_stage) VALUES
(1, 30.00, 12.00, 14.00, 'জমি তৈরিতে সম্পূর্ণ টিএসপি ও এমওপি এবং ইউরিয়া ৩ কিস্তিতে (রোপণের ১৫, ৩০ ও ৪৫ দিন পর) দিন।'),
(2, 32.00, 20.00, 26.00, 'বপনের সময় অর্ধেক ইউরিয়া ও সম্পূর্ণ টিএসপি/এমওপি দিন; বাকি ইউরিয়া ৩৫ দিন পর মাটি তোলার সময় দিন।'),
(3, 28.00, 18.00, 20.00, 'রোপণের সময় টিএসপি ও অর্ধেক এমওপি দিন; ইউরিয়া ও বাকি এমওপি ২-৩ কিস্তিতে উপরি প্রয়োগ করুন।'),
(4, 24.00, 16.00, 12.00, 'শেষ চাষে সম্পূর্ণ টিএসপি, এমওপি ও দুই-তৃতীয়াংশ ইউরিয়া দিন; বাকি ইউরিয়া প্রথম সেচের পর দিন।'),
(5, 18.00, 6.00, 8.00, 'বপনের সময় অর্ধেক ইউরিয়া ও সম্পূর্ণ টিএসপি/এমওপি দিন; বাকি ইউরিয়া ৪০-৪৫ দিন পর নিড়ানির পর দিন।'),
(6, 26.00, 15.00, 18.00, 'চারা রোপণের সময় টিএসপি ও অর্ধেক এমওপি দিন; ইউরিয়া ৩ কিস্তিতে প্রয়োগ করুন।');

INSERT INTO weather_alerts (user_id, district_name, temperature_c, weather_condition, advisory_message_bn) VALUES
(1, 'Dhaka', 32.0, 'Mostly Sunny', 'আবহাওয়া শুষ্ক ও রোদ্রোজ্জ্বল। সকাল বা বিকেলে সেচ দেওয়া ভালো; স্প্রে করার আগে বাতাসের গতি দেখে নিন।');
