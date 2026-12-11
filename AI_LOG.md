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

### 4. User Authentication (`src/User.php`, `signup.php`, `login.php`, `logout.php`) & Shared Layout
* **Prompt:** Asked for the `User` PHP OOP authentication class, shared Bootstrap layout (`header.php`/`footer.php`), `signup.php`, `login.php`, and `logout.php`, plus guidance on testing them locally with XAMPP.
* **AI Output:** Generated PDO prepared statement queries for registration/login with `password_hash()` and `password_verify()`, client-side JS empty-field checks, and session-aware navbar links.
* **What I Changed & Why:** Placed `signup.php`, `login.php`, and `logout.php` in the project root inside `htdocs/ShareCNG` and verified locally via `http://localhost/ShareCNG/signup.php` and phpMyAdmin. (UI styling will be refined in a later pass once core functionality is complete.)

### 5. Profile Page, 404 Page, Email/Student ID Login & Dedicated Password Page
- **Prompt:** Asked for `profile.php`, `404.php`, login using Student ID alongside email, a starter `index.php`, and a separate Change Password / Forgot Password page.
- **AI Output:** Added `getUserById()`, `updateProfile()`, `changePassword()`, and `resetPasswordByVerification()` in `src/User.php`, updated `login.php` to accept email or Student ID, and created `profile.php`, `404.php`, and `change_password.php`.
- **What I Changed & Why:** Kept `profile.php` focused on profile details with a **Change Password** button pointing to `change_password.php`, and added a **Forgot Password?** link on `login.php` so password changes/resets happen on a separate page rather than side by side on the profile screen.

### 6. Ride Model & Ride Creation Page (`src/Ride.php`, `create_ride.php`)
- **Prompt:** Asked for `src/Ride.php` (ride creation and transactional 5-seat joining logic) and `create_ride.php`, then debugged a PHP tag syntax error in `includes/header.php` and matched column names to `sql/schema.sql`.
- **AI Output:** Generated `Ride::getAllRoutes()`, `Ride::createRide()`, and `Ride::joinRide()` using PDO transactions and `SELECT ... FOR UPDATE`, plus `create_ride.php` with JS and PHP validation.
- **What I Changed & Why:** Aligned the `routes` query and dropdown labels with the exact schema columns (`pickup_point`, `dropoff_point`, `estimated_fare`) and left `getFilteredRides()` and `countFilteredRides()` unimplemented so I can write the route filtering and pagination queries manually without AI.

### 7. AJAX Seat-Joining Endpoint (`api/join_ride.php`) & Ride Board Integration (`index.php`)
- **Prompt:** Asked for `api/join_ride.php` and a schema blueprint for `index.php`, then reviewed `index.php` after manually implementing `countFilteredRides()`, `getFilteredRides()`, route filtering, and pagination.
- **AI Output:** Generated the JSON endpoint `api/join_ride.php` (handling `POST` JSON input, session checks, HTTP status codes, and `Ride::joinRide()`) and flagged duplicate `header.php` includes and the `api/join_ride.php` / `create_ride.php` paths in `index.php`.
- **What I Changed & Why:** Wrote `countFilteredRides()`, `getFilteredRides()`, and the `index.php` route filter + pagination logic completely myself without AI, updated the filter label/reset button on `index.php`, and wired the `fetch()` request to `api/join_ride.php`.

### 8. My Rides Dashboard, Leave Ride & Cancel Ride (`src/Ride.php`, `my_rides.php`)
- **Prompt:** Asked for ride management actions (leaving a joined ride, canceling a posted ride) and a personal rides dashboard (`my_rides.php`).
- **AI Output:** Generated transactional `leaveRide()` (with automatic `Full` → `Open` status restoration), `cancelRide()`, and `getUserRides()` methods in `src/Ride.php`, plus `my_rides.php` and a navbar link in `includes/header.php`.
- **What I Changed & Why:** Integrated the new methods into `src/Ride.php` alongside my existing `Ride` class methods and tested leaving and canceling rides locally via XAMPP.

### 9. Three Advanced Features: Per-User Dark Mode, CSV Ride Export & CSRF Protection
- **Prompt:** Asked to implement three advanced features: database-persisted Dark Mode, CSV ride history export, and CSRF token protection across forms and AJAX endpoints, plus fix dark-mode contrast issues on cards and table headers.
- **AI Output:** Generated `toggle_theme.php`, `User::updateDarkMode()`, `export_rides.php`, `src/Csrf.php`, `data-bs-theme` integration in `includes/header.php`, and CSRF token checks across `create_ride.php`, `my_rides.php`, `profile.php`, `change_password.php`, `index.php`, and `api/join_ride.php`.
- **What I Changed & Why:** Replaced hardcoded `bg-white` and `table-light` Bootstrap classes with `bg-body` and `bg-body-tertiary` so dark mode renders with proper contrast, fixed duplicate/misplaced HTML markup in `includes/header.php`, `create_ride.php`, and `my_rides.php`, and verified token rejection on tampered form submissions.

### 10. UI/UX Overhaul: Material 3 Pine & Teal Design System & Card-Based Views
- **Prompt:** Provided a frontend implementation spec and three Google Stitch HTML mockups (`sharecng_ride_board.html`, `sharecng_post_a_ride.html`, `sharecng_my_rides.html`) to migrate ShareCNG from plain Bootstrap tables to a custom card-based design system with light/dark mode tokens.
- **AI Output:** Generated `assets/css/style.css` with Bootstrap 5.3 CSS variable overrides, updated `includes/header.php` and `includes/footer.php` with Google Fonts, Material Symbols Outlined, sticky navigation shell, and toast notifications, and refactored `index.php`, `create_ride.php`, and `my_rides.php` into 12-column card layouts with 5-dot seat indicators, route filter chips, and a live fare-split preview.
- **What I Changed & Why:** Resolved a `headers already sent` warning in `create_ride.php` by moving `session_start()`, CSRF validation, and `header('Location: index.php')` above `require_once 'includes/header.php'`, and verified live AJAX seat booking and dark/light theme switching across all updated views.

### 11. Auth & Account Pages Restyled to Match Stitch Design System
- **Prompt:** Asked to overhaul all remaining UI pages (`login.php`, `signup.php`, `profile.php`, `change_password.php`) so the entire application shares the same Material 3 Pine & Teal design system.
- **AI Output:** Refactored `login.php`, `signup.php`, `profile.php`, and `change_password.php` with `cng-card`, `cng-input`, `cng-inset-box`, Material Symbols Outlined icons, `$_SESSION['student_id']` badge support, and pre-header redirect ordering.
- **What I Changed & Why:** Verified login, registration, profile updates, password reset/change, and light/dark mode contrast across all four screens.

### 12. Google Identity Services Sign-In & Canceled Ride Cleanup
- **Prompt:** Asked to add Google Sign-In (linking existing accounts by email and allowing first-time Google users to complete their Student ID on `profile.php`) and to automatically hide canceled rides from the public Ride Board with a manual flush button in `my_rides.php`.
- **AI Output:** Implemented `google_callback.php`, `User::loginWithGoogle()`, one-time `student_id` completion in `User::updateProfile()` and `profile.php`, `WHERE status != 'Canceled'` filtering in `Ride::countFilteredRides()`/`Ride::getFilteredRides()`, and `Ride::flushCanceledRides()` wired to a **Clear Canceled** form in `my_rides.php`.
- **What I Changed & Why:** Verified both new and returning Google Sign-In flows, ensured `config/google.php` stays excluded from version control, and tested hiding and flushing canceled rides.

### 13. Landing Homepage (`home.php`), Local Assets & Post-Login Redirects
- **Prompt:** Created a homepage outline and Stitch mockup (`sharecng_home(1).html`) inspired by Uber's split hero and feature cards using ShareCNG's Pine & Teal tokens, then asked to integrate it into the PHP/Bootstrap app with local images and post-login redirects to `home.php`.
- **AI Output:** Converted the mockup into `home.php` wired to `Ride::getAllRoutes()`, `Ride::getFilteredRides()`, and `api/join_ride.php`, updated `includes/header.php` with the `Home` link, and updated `login.php` and `google_callback.php` to redirect to `home.php`.
- **What I Changed & Why:** Populated `assets/img/` with my own local campus and CNG photos (`hero-1.jpg`–`hero-4.jpg`, `how-1.jpg`, `how-2.jpg`) and verified login, Google Sign-In, route search, and live seat joining from `home.php`.

### 14. CNG Driver Portal, Dispatch Dashboard & Homepage Driver Directory
- **Prompt:** Requested a lightweight CNG driver registration, login, vehicle profile, and password reset portal (`driver_auth.php`, `driver_dashboard.php`, `driver_password.php`), a live student ride request dispatch feed with trip acceptance, and an on-duty driver directory strip on `home.php`.
- **AI Output:** Created the `drivers` schema and `rides.driver_id` column, implemented `src/Driver.php`, `driver_auth.php`, `driver_dashboard.php`, and `driver_password.php`, wired Driver Portal navigation links across `includes/header.php` and `login.php`, and added the **Registered Campus CNG Drivers** section to `home.php`.
- **What I Changed & Why:** Verified end-to-end flow by posting a student ride, accepting the trip from the driver dashboard, testing driver password reset/change, and checking the live driver cards on `home.php`.

### 15. XMB-Style Animated Wave Background & Live Deployment Polish
- **Prompt:** Requested integrating the PS3/PSP XMB-style wavy ribbon and string `<canvas>` animation from the design mockup across all ShareCNG pages without bringing over Tailwind or extra mockup markup, and disabling Google OAuth in the live deployment.
- **AI Output:** Added `<canvas id="xmb-wave-bg">` to `includes/header.php`, layered `<header>` and `<main>` above it in `assets/css/style.css`, and adapted the HTML5 Canvas script in `includes/footer.php` to read Bootstrap's `data-bs-theme` attribute and honor `prefers-reduced-motion`.
- **What I Changed & Why:** Verified smooth wave animation in both light and dark themes across student and driver pages, updated `LOG.md` and `AI_LOG.md`, and pushed to GitHub to trigger automatic deployment on Render.

