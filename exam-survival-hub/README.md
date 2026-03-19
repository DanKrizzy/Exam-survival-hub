# 📚 Exam Survival Hub

A full-stack web application for students preparing for exams at the last minute.

## Tech Stack
- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB 10+

---

## 🚀 Setup Instructions

### 1. Requirements
- PHP 7.4 or higher (with PDO and PDO_MySQL extensions)
- MySQL 5.7+ or MariaDB 10+
- Apache or Nginx web server (XAMPP / WAMP / LAMP all work)

### 2. Database Setup
```sql
-- Log into MySQL and run:
source /path/to/exam-survival-hub/database.sql
```
Or paste the contents of `database.sql` into phpMyAdmin.

### 3. Configure Database
Edit `config.php` and update:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'exam_survival_hub');
```

### 4. Set Site URL
In `config.php`, update:
```php
define('SITE_URL', 'http://localhost/exam-survival-hub');
```

### 5. Permissions
Make sure the `uploads/` directory is writable:
```bash
chmod 755 uploads/
```

### 6. Done!
Open `http://localhost/exam-survival-hub/login.php` in your browser.

---

## 🔑 Default Admin Account
- **Username**: `admin`
- **Password**: `admin123`

⚠️ **Change the admin password immediately after setup!**

---

## ✨ Features

### Core Features
| Feature | Description |
|---|---|
| 🔐 Authentication | Register, login, logout with session management |
| 📁 Upload Resources | Share PDFs, docs, notes with course/topic tags |
| ⚡ Last-Minute Notes | Short text summaries, searchable by course |
| ❓ Predicted Questions | Post & upvote likely exam questions |
| ⭐ Rating System | "Did this help you pass?" upvote system |
| 🔥 Hot Right Now | Trending resources by views + downloads |
| 🔍 Search & Filter | By course, topic, keyword, sort order |
| ⬇ Download | Download files for offline access |
| ⚙ Admin Panel | Manage users, resources, questions, courses |

### ⚡ Pass in 1 Hour Mode
Click the **"⚡ Pass in 1 Hour"** button in the header to activate.
- Shows only resources, notes, and questions flagged as high-priority
- When uploading, check "Include in Pass in 1 Hour" to flag content
- Filter by course for focused last-minute cramming

---

## 📁 File Structure
```
exam-survival-hub/
├── config.php          # DB config + helper functions
├── index.php           # Main app (requires login)
├── login.php           # Login & register page
├── auth.php            # Auth handler (login/register/logout)
├── api.php             # REST API (all data operations)
├── admin.php           # Admin panel
├── database.sql        # Database schema + seed data
├── css/
│   └── app.css         # All styles
├── js/
│   └── app.js          # Frontend logic
└── uploads/            # Uploaded files (auto-created)
```

---

## 🔒 Security Notes
- Passwords hashed with PHP `password_hash()` (bcrypt)
- All DB queries use PDO prepared statements (SQL injection safe)
- File uploads validated by extension + size
- Session-based auth with role checks
- HTML output escaped with `htmlspecialchars()`

---

## 📝 API Reference

All requests go to `api.php?action=<action>`

| Action | Method | Description |
|---|---|---|
| `get_courses` | GET | List all courses |
| `get_topics` | GET | Topics for a course |
| `get_resources` | GET | List resources with filters |
| `upload_resource` | POST | Upload a new resource |
| `rate_resource` | POST | Rate a resource |
| `download_resource` | GET | Download a file |
| `get_notes` | GET | List last-minute notes |
| `post_note` | POST | Create a note |
| `get_questions` | GET | List predicted questions |
| `post_question` | POST | Post a question |
| `upvote_question` | POST | Toggle upvote |
| `get_stats` | GET | Site statistics |
