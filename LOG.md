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

### 2026-12-01 — Database Import, Config Setup & OOP Database Class

**What I did:**
- Imported `sql/schema.sql` into MySQL via phpMyAdmin to create `sharecng_db` and its four core tables (`users`, `routes`, `rides`, `passengers`).
- Configured local database credentials in `config/database.php` (kept ignored via `.gitignore`).
- Implemented the `Database` singleton PDO connection class in `src/Database.php` with exception mode and prepared statement settings.

**Why:**
- Establishes a working database and a single reusable PDO connection point before building authentication and ride-booking logic.

---

### 2026-12-02 — Shared Layout Templates & Navigation

**What I did:**
- Built shared responsive Bootstrap layout templates in `includes/header.php` and `includes/footer.php` with dynamic session-aware navigation links.

**Why:**
- Centralizing the layout ensures a consistent UI across all pages and makes it easier to add dynamic navbar links (like "Login" or "Profile") based on user session state.

---

### 2026-12-04 — Profile Page & 404 Error Page

**What I did:**
- Created `profile.php` (protected by session check) to view and update user name and phone number, and added `404.php` for missing pages.

**Why:**
- Gives users a dedicated place to manage their personal information and ensures a user-friendly experience when they hit a broken link.

---

### 2026-12-05 — Flexible Login & Dedicated Password Management

**What I did:**
- Updated `User::login()` and `login.php` so students can sign in with either their email address or Student ID, and added a starter `index.php` page.
- Added a dedicated `change_password.php` page supporting both logged-in password changes (verifying current password) and logged-out password resets (verifying Email/Student ID + phone number), linking to it from `profile.php` and `login.php`.

**Why:**
- Provides a better user experience by allowing students to use their familiar Student ID to log in, and separates sensitive password changes from general profile edits.

---

### 2026-12-08 — Manual Ride Board, Route Filtering & Pagination

**What I did:**
- Implemented `countFilteredRides()` and `getFilteredRides()` in `src/Ride.php` myself (without AI) using PDO prepared statements, `JOIN`s across `rides`, `routes`, `users`, and `passengers`, and integer-bound `LIMIT` and `OFFSET` parameters.
- Built the main ride board in `index.php` with a route filter dropdown (`Filter by Route` + `Reset` link), paginated ride table preserving query parameters across pages, seat counters (`booked / 5`), status badges, and client-side `fetch()` integration.

**Why:**
- Writing the route filtering and pagination SQL/PHP logic manually ensures complete familiarity for live code modifications during evaluation.

---

### 2026-12-09 — AJAX Seat Booking, Ride Management & My Rides Dashboard

**What I did:**
- Created `api/join_ride.php` to validate sessions/JSON payloads, invoke `Ride::joinRide()`, and return JSON responses for live seat booking without page reloads.
- Added `leaveRide()`, `cancelRide()`, and `getUserRides()` to `src/Ride.php` using transactions (`FOR UPDATE` row locking) so leaving a `Full` ride automatically reopens it to `Open` when a seat becomes available, and creators can cancel their own rides.
- Built `my_rides.php` displaying separate tables for **Rides I Joined** (with a **Leave** action) and **Rides I Posted** (with a **Cancel Ride** action).
- Added the **My Rides** link to `includes/header.php` for logged-in users and verified leaving and canceling rides end-to-end.

**Why:**
- Completes the full ride booking lifecycle, allowing students to manage their upcoming commutes and free up seats or cancel rides when plans change, while AJAX separates asynchronous booking from page rendering.

---

### 2026-12-10 — Advanced Features, Google Sign-In, Driver Portal & UI Overhaul

**What I did:**
- **Per-User Dark Mode:** Added a `dark_mode` boolean column to `users`, implemented `User::updateDarkMode()` and `toggle_theme.php`, bound Bootstrap 5.3's `data-bs-theme` attribute in `includes/header.php`, and replaced hardcoded `bg-white` / `table-light` classes with theme-adaptive `bg-body` and `bg-body-tertiary` utilities across all pages.
- **CSV Ride History Export:** Created `export_rides.php` using `fputcsv()` to download a formatted `.csv` report of all rides posted or joined by the logged-in student, linked from `my_rides.php`.
- **CSRF Token Protection:** Built `src/Csrf.php` (`random_bytes(32)` session tokens + `hash_equals()` verification), added hidden `csrf_token` fields to `create_ride.php`, `my_rides.php`, `profile.php`, and `change_password.php`, and added `<meta name="csrf-token">` + `X-CSRF-Token` header verification to `index.php` and `api/join_ride.php`.
- **Design System & Tokens (`assets/css/style.css`):** Created a shared stylesheet mapping a Material 3 Pine (`#003B1B` / `#96D5A3`) and Teal (`#006A61` / `#6BD8CB`) color palette to Bootstrap 5.3 CSS variables across `[data-bs-theme="light"]` and `[data-bs-theme="dark"]`, using a `1120px` max-width container, `14px` card radii, `10px` control radii, and `9999px` pill badges.
- **Typography, Icons & Navigation Shell (`includes/header.php`, `includes/footer.php`):** Loaded `Bricolage Grotesque`, `Manrope`, `JetBrains Mono` (with `tabular-nums`), and `Material Symbols Outlined`, added a sticky top header with brand mark (`ShareCNG · MU Sylhet`), navigation pills, theme toggle icon button, logged-in student initials badge, and a non-blocking toast notification helper (`showCngToast()`).
- **Ride Board, Post a Ride & My Rides Overhaul (`index.php`, `create_ride.php`, `my_rides.php`):** Replaced plain HTML tables with responsive 12-column ride cards featuring per-seat fare split callouts, 5-dot visual seat indicators, clickable route filter chips (`?route_id=`), live in-place AJAX seat booking updates, a 2-column **Post a CNG Ride** layout with a live **Fare Split Preview** sidebar, and structured **My Rides** sections (`Rides I Joined` and `Rides I Posted`).
- **Header Redirect Ordering (`create_ride.php`):** Moved `session_start()`, CSRF validation, and `Ride::createRide()` redirect handling above `includes/header.php` so `header('Location: index.php')` executes before HTML output begins.
- Updated `login.php`, `signup.php`, `profile.php`, and `change_password.php` to use the Material 3 Pine & Teal design system (`cng-card`, `cng-input`, `btn-cng-primary`, `btn-cng-secondary`, `cng-inset-box`, and `Material Symbols Outlined` icons).
- Stored `$_SESSION['student_id']` on login and profile load so the top-bar student badge displays `First Name · Student ID` across all authenticated pages.
- Ensured all session initialization, CSRF validation, and `header('Location: ...')` redirects run before including `includes/header.php`.
- **Google Identity Services Sign-In (`google_callback.php`, `src/User.php`, `login.php`, `signup.php`, `profile.php`):** Added OAuth ID token verification (`User::loginWithGoogle()`), automatic email linking for existing accounts, nullable `student_id`/`phone`/`password_hash` with `google_id` in `users`, and one-time `student_id` completion on `profile.php`.
- **Canceled Ride Filtering & Manual Flush (`src/Ride.php`, `my_rides.php`):** Excluded `Canceled` rides from `Ride::countFilteredRides()` and `Ride::getFilteredRides()` on the public Ride Board (`index.php`), and added `Ride::flushCanceledRides()` with a CSRF-protected **Clear Canceled** button in `my_rides.php`.
- **Landing Homepage (`home.php`):** Built a responsive landing page matching the Material 3 Pine & Teal design system with a split hero (interactive route finder + 2×2 Sylhet campus CNG photo collage), 3-column feature cards, 2-column "How ShareCNG Works" cards, a live preview of the top 3 upcoming open rides with in-place AJAX seat booking, and a 4-column campus footer.
- **Navigation & Post-Login Redirects (`includes/header.php`, `login.php`, `google_callback.php`, `.htaccess`):** Added a **Home** link to desktop and mobile navigation, pointed the top-left `ShareCNG · MU Sylhet` brand mark to `home.php`, and updated `login.php` and `google_callback.php` so successful logins land on `home.php`.
- **Local Visual Assets (`assets/img/`):** Added local hero and workflow images (`hero-1.jpg`–`hero-4.jpg`, `how-1.jpg`, `how-2.jpg`) for fast, offline-safe rendering in XAMPP.
- **Database Schema (`sql/schema.sql`):** Added the `drivers` table (`name`, `phone`, `email`, `password_hash`, `vehicle_number`, `license_number`, `stand_area`, `is_available`) and a nullable `driver_id` foreign key on `rides` (`ON DELETE SET NULL`).
- **Driver Model & Portal (`src/Driver.php`, `driver_auth.php`, `driver_dashboard.php`, `driver_password.php`):** Built an isolated CNG driver registration, login, vehicle/license profile management, and password change/reset flow using `$_SESSION['driver_id']`, along with a live dispatch feed showing active student rides, passenger counts, fares, lead student contacts, and a one-click **Accept Trip** action.
- **Navigation & Homepage Driver Strip (`includes/header.php`, `login.php`, `home.php`):** Added **Driver Portal** links in the top navbar, mobile drawer, student login card, and footer, plus a **Registered Campus CNG Drivers** section on `home.php` displaying on-duty drivers, vehicle plate numbers, stands, and direct phone links.

**Why:**
- Persists theme preferences across sessions, allows students to export commute records for expense tracking, and prevents Cross-Site Request Forgery on both form submissions and AJAX seat-booking requests.
- Replaces generic table layouts with a cohesive, accessible transit interface tailored for Metropolitan University students in both light and dark modes while preserving all PHP/PDO/CSRF/AJAX functionality.
- Brings 100% visual and interactive consistency across every public and authenticated page of ShareCNG in both light and dark modes.
- Allows Metropolitan University students to sign in with Google in one click while still capturing their Student ID and phone number for ride coordination, and keeps the public Ride Board focused on active rides without losing personal history until cleared.
- Gives visitors and returning students an informative, welcoming entry point showcasing campus routes, fare splits, and live upcoming rides before jumping into the full Ride Board.
- Connects Metropolitan University student ride-sharing groups directly with registered Sylhet CNG drivers while keeping student and driver authentication sessions cleanly separated.

---

### 2026-12-11 — PS3 / PSP XMB-Style Animated Wave Background & Production Cleanup

**What I did:**
- **Global XMB Wave Canvas (`includes/header.php`, `assets/css/style.css`, `includes/footer.php`):** Added a fixed, pointer-transparent `<canvas id="xmb-wave-bg">` behind the shared layout (`z-index: 0`) rendering layered Pine (`#14532D` / `#96D5A3`) and Teal (`#0D9488` / `#6BD8CB`) ribbons and harmonic strings that adapt to light/dark mode (`data-bs-theme`) and respect `prefers-reduced-motion`.
- **Production Auth Cleanup (`login.php`, `signup.php`):** Guarded the Google Sign-In button behind a local config/environment check so live deployments without Google OAuth secrets display clean Student ID/email authentication without unused OAuth buttons.

**Why:**
- Gives every page in ShareCNG a cohesive, lightweight animated backdrop aligned with the Pine & Teal Material 3 palette while keeping the live Render deployment self-contained.