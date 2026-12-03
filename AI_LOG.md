# AI Usage & Development Log — ShareCNG

## Feature Built Completely Without AI (Live Modification Target)
* **Feature Name:** Ride Route Filtering & Pagination (`index.php` & `src/Ride.php`)
* **Description:** I will write the PDO prepared statements (`SELECT ... WHERE route_id = ? LIMIT ? OFFSET ?`) myself to filter rides by route and paginate results (e.g., 10 items per page) without AI assistance, so I can easily modify it live during evaluation.

---

## AI-Assisted Feature Log

### 1. Project Idea Selection & Folder Scaffolding
* **Prompt:** Asked for project ideas solving real day-to-day problems in Bangladesh and how to set up a Git repository for ShareCNG.
* **AI Output:** Suggested ShareCNG (`users`, `routes`, `rides`, `passengers`, 5-seat limit), a folder layout (`api/`, `assets/`, `config/`, `docs/`, `includes/`, `sql/`, `src/`), and starter files.
* **What I Changed & Why:** Kept the core folder structure and added a `seed.sql` file with 12 routes to test pagination later, while keeping `config/database.php` ignored in `.gitignore`.

### 2. Database Schema (`sql/schema.sql`) & `src/Database.php`
* **Prompt:** Needed `schema.sql` and a PDO `Database` connection class to set up the database and connect PHP to MySQL.
* **AI Output:** Provided `CREATE TABLE` statements for `users`, `routes`, `rides`, and `passengers` (including a unique constraint on `(ride_id, user_id)` and `ON DELETE CASCADE`) plus a singleton `Database::getConnection()` class using PDO.
* **What I Changed & Why:** Adapted the schema alongside my `seed.sql` route data and separated `config/database.php` credentials from `src/Database.php` so local DB settings stay out of Git.

### 3. Importing `schema.sql` via phpMyAdmin
* **Prompt:** Asked how to import `schema.sql` using phpMyAdmin (and MySQL Workbench).
* **AI Output:** Gave step-by-step instructions to import `schema.sql` via phpMyAdmin's Import tab and verify the four tables and sample routes.
* **What I Changed & Why:** Followed the phpMyAdmin import flow directly against my local MySQL server to create `sharecng_db` cleanly.