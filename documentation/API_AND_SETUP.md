# KrishiBondhu AI — API & Project Structure Reference

## Folder Structure
- `KrishiBondhu AI/` — Responsive frontend (`index.html`, `style.css`, `script.js`)
- `api/index.php` + `.htaccess` — REST `/api/*` router
- `backend/config/` — `config.example.php`, `db.php` (and gitignored `config.php`)
- `backend/includes/` — `helpers.php`, `gemini.php`, `history.php`
- `backend/auth/` — `register.php`, `login.php`, `logout.php`
- `backend/profile/` — `profile.php`
- `backend/disease/` — `upload.php`, `detect.php`, `result.php`
- `backend/assistant/` — `chat.php`, `history.php`
- `backend/fertilizer/` — `calculate.php`
- `backend/weather/` — `weather.php`
- `backend/admin/` — `users.php`, `update_user.php`, `logs.php`
- `database/schema.sql` — 3NF MySQL schema & seed data
- `postman/CSE4104-7B-T04_APICollection.json` — Postman collection
- `documentation/CSE4104-7B-T04_BackendProgress.html` — Backend Progress Report (printable to PDF)

## API Endpoints
| Method | Endpoint | Direct PHP Script | Auth |
|---|---|---|---|
| POST | `/api/register` | `backend/auth/register.php` | Public |
| POST | `/api/login` | `backend/auth/login.php` | Public |
| POST | `/api/logout` | `backend/auth/logout.php` | Session |
| GET / PUT | `/api/profile` | `backend/profile/profile.php` | Farmer/Admin |
| POST | `/api/crop/upload` | `backend/disease/upload.php` | Farmer/Admin |
| POST | `/api/disease/detect` | `backend/disease/detect.php` | Farmer/Admin |
| GET | `/api/disease/result?id=` | `backend/disease/result.php` | Farmer/Admin |
| POST | `/api/chat` | `backend/assistant/chat.php` | Farmer/Admin |
| GET | `/api/chat/history` | `backend/assistant/history.php` | Farmer/Admin |
| GET / POST | `/api/fertilizer/calculate` | `backend/fertilizer/calculate.php` | GET Public / POST Auth |
| GET | `/api/weather?location=` | `backend/weather/weather.php` | Farmer/Admin |
| GET | `/api/history` | `backend/includes/history.php` | Farmer/Admin |
| GET | `/api/admin/users` | `backend/admin/users.php` | Admin Only |
| POST | `/api/admin/users/update` | `backend/admin/update_user.php` | Admin Only |
| GET | `/api/admin/logs` | `backend/admin/logs.php` | Admin Only |
