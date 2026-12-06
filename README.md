# KrishiBondhu AI
AI-powered agricultural assistance platform for farmers in Bangladesh.

## Team Information
- **Team Name:** CSE4104-7B-T04 (Section 7B)
- **Course:** Software Development III (CSE 4104)
- **Members:**
  1. Mahajabin Sultana Joty — 11230321245 (Team Leader)
  2. Quazi Sadia Afrin — 11230321255
  3. Afifa Rahman Tuktuke — 11230321270

## Implemented Features
- **Farmer & Admin Authentication:** Registration, Login, Separate Admin Login route, Logout, PHP Session security (`password_hash`, prepared statements).
- **Farmer Dashboard & Profile:** Activity stats, quick actions, profile update (`district`, `upazila`, `land_area_bigha`).
- **Crop Disease Screening:** Validated leaf image upload (JPG/PNG/WEBP, max 5 MB, server-side MIME check) + Google Gemini Vision preliminary screening in Bangla with mandatory caution banner.
- **Bengali AI Farming Assistant:** Contextual Bangla Q&A via server-side Gemini API + optional Web Speech API (`bn-BD`) voice-to-text input.
- **Fertilizer Calculation Support:** Crop-specific Urea, TSP, and MOP dosage calculation in Bigha/Decimal/Acre based on database reference guidelines.
- **Weather Advisory:** Live weather & 5-day forecast via Open-Meteo API with localized Bangla farming advisories.
- **Activity History & Admin Panel:** Unified user activity history plus admin user management, fertilizer guideline updates, and activity logs.

## Technology Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript, Web Speech API
- **Backend:** PHP (REST JSON endpoints + `.htaccess` `/api/*` routing)
- **Database:** MySQL (3NF schema in `database/schema.sql`)
- **External Services:** Google Gemini API (server-side), Open-Meteo Weather API
- **API Testing:** Postman (`postman/CSE4104-7B-T04_APICollection.json`)

## Setup Instructions (XAMPP / Localhost)
1. Copy or place the `KrishibondhuAI` folder inside `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `database/schema.sql`.
4. Copy `backend/config/config.example.php` to `backend/config/config.php` (if not already present) and add your `gemini_api_key`.
5. Open `http://localhost/KrishibondhuAI/KrishiBondhu%20AI/` in your browser.

### Demo Accounts (from `schema.sql`)
- **Farmer:** `karim8@gmail.com` / `password`
- **Admin:** `admin@krishibondhu.ai` / `password`

> **Disclaimer:** KrishiBondhu AI provides preliminary agricultural guidance only and is not a substitute for qualified agricultural officers or laboratory diagnosis.
