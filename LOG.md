# ShareCNG Development Log

### 2026-30-11 — Project Initialization & Database Schema

**What I did:**
- Created the project repository and folder structure (`api/`, `assets/`, `config/`, `includes/`, `sql/`, `src/`).
- Designed the initial MySQL database schema (`schema.sql`).
- Created four core tables: `users`, `routes`, `rides`, and `passengers`.
- Added constraints: foreign keys with `ON DELETE CASCADE`, a `UNIQUE` composite key on `passengers` (to stop double-booking), and an `ENUM` for ride status.
- Added seed data (`seed.sql`) with 12 routes to test pagination later.

**Why:**
- Set up a clean MVC-style folder structure so the frontend and backend logic stay separated.
- The database design is critical because the whole app relies on the 5-seat capacity limit and relational integrity.