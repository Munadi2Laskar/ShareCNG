# ShareCNG Development Log

### 2026-11-30 — Project Initialization & Database Schema

**What I did:**
- Created the project repository and folder structure (`api/`, `assets/`, `config/`, `includes/`, `sql/`, `src/`).
- Designed the initial MySQL database schema (`schema.sql`).
- Created four core tables: `users`, `routes`, `rides`, and `passengers`.
- Added constraints: foreign keys with `ON DELETE CASCADE`, a `UNIQUE` composite key on `passengers` (to stop double-booking), and an `ENUM` for ride status.
- Added seed data (`seed.sql`) with 12 routes to test pagination later.

**Why:**
- Set up a clean folder structure so the frontend and backend logic stay separated.
- The database design is critical because the whole app relies on the 5-seat capacity limit and relational integrity.

---

### 2026-12-03 — Database Import, Config Setup & OOP Database Class

**What I did:**
- Imported `sql/schema.sql` into MySQL via phpMyAdmin to create `sharecng_db` and its four core tables (`users`, `routes`, `rides`, `passengers`).
- Configured local database credentials in `config/database.php` (kept ignored via `.gitignore`).
- Implemented the `Database` singleton PDO connection class in `src/Database.php` with exception mode and prepared statement settings.

**Why:**
- Establishes a working database and a single reusable PDO connection point before building authentication and ride-booking logic.

---

### 2026-12-03 — User Authentication & Shared Layout

**What I did:**
- Moved the project directory into `C:\xampp\htdocs\ShareCNG` to run and test locally via XAMPP Apache.
- Built shared responsive Bootstrap layout templates in `includes/header.php` and `includes/footer.php` with dynamic session-aware navigation links.
- Implemented the `User` OOP class (`src/User.php`) using PDO prepared statements, duplicate email/student ID checks, `password_hash()`, and `password_verify()`.
- Created `signup.php`, `login.php`, and `logout.php` with both client-side JavaScript form validation and server-side validation, then verified user registration and hashed passwords in phpMyAdmin.

**Why:**
- Secure authentication and session management are required before letting logged-in students create rides, join CNG pools, or edit their profiles.

---