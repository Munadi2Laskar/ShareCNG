# ShareCNG - CNG Ride-Sharing & Dispatch Platform

**Live Demo:** [https://sharecng.onrender.com](https://sharecng.onrender.com)

**ShareCNG** is a full-stack campus ride-sharing and CNG dispatch web application built for **Metropolitan University (MU), Bateshwar, Sylhet**. It enables verified students to post or claim one of **5 seats** on scheduled CNG auto-rickshaw trips—splitting standard ৳100–৳180 solo fares down to **৳20–৳36 per seat**—while connecting student groups with registered local CNG drivers through an isolated Driver Portal.

---
<table>
  <tr>
    <td><img src="https://github.com/user-attachments/assets/ae633783-ff07-45f3-90f7-0958c8e32ebc" width="650"></td>
    <td><img src="https://github.com/user-attachments/assets/fdaf3999-2cb4-4418-a591-75962070ed34" width="650"></td>
  </tr>
</table>

## Key Features

### Student Rider Experience
* **5-Way Campus Fare Splitting (`home.php`, `index.php`, `create_ride.php`):** Preset Sylhet ↔ MU Campus routes (Ambarkhana, Zindabazar, Shibgonj, Subidbazar, Subhanighat) with automatic per-seat fare calculation.
* **Live Ride Board & AJAX Booking (`index.php`, `api/join_ride.php`, `api/leave_ride.php`):** Filter rides by route, view real-time 5-dot seat occupancy indicators, and join or leave rides asynchronously without page reloads.
* **Atomic 5-Seat Concurrency Locking (`src/Ride.php`):** Uses InnoDB transactions and row-level locking (`SELECT ... FOR UPDATE`) to prevent race-condition double-booking on the final seat, automatically flipping ride status between `Open` and `Full` and transferring host ownership if a creator leaves.
* **My Rides Dashboard & CSV Export (`my_rides.php`):** Displays co-rider details, assigned CNG driver info, and one-click CSV download of ride history.
* **Student Account & Identity-Verified Reset (`signup.php`, `login.php`, `profile.php`, `change_password.php`):** Register/sign in via MU Student ID or email, update profile details, and reset forgotten passwords using Email + Student ID verification.

### CNG Driver Portal & Dispatch
* **Isolated Driver Authentication (`driver_auth.php`, `driver_password.php`):** Separate session namespace (`$_SESSION['driver_id']`) supporting login via email, phone number, or CNG vehicle registration plate.
* **Live Student Ride Dispatch (`driver_dashboard.php`, `src/Driver.php`):** Displays live campus demand metrics and unclaimed student ride requests with route, departure time, passenger count, total trip fare, lead student contact, and one-click **Accept Trip** assignment.
* **On-Duty Driver Directory (`home.php`):** Surfaces active, on-duty Sylhet CNG drivers on the homepage with vehicle plates, stand locations, and direct phone links.

### UI, Security & Cloud Architecture
* **Material 3 "Pine & Teal" UI + XMB Wave Background (`assets/css/style.css`, `includes/footer.php`):** Responsive Bootstrap 5.3 layout with persistent Light/Dark mode (`toggle_theme.php`) and a hardware-accelerated HTML5 Canvas PS3/PSP XMB-style animated wave backdrop.
* **Security Hardening (`src/Csrf.php`, `src/Database.php`):** Parameterized PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), cryptographic CSRF tokens verified via `hash_equals()`, `password_hash()` / `password_verify()`, and `htmlspecialchars()` output escaping.
* **Dockerized Cloud Deployment (`Dockerfile`):** Runs on `php:8.2-apache` on Render connected over SSL to a managed Aiven MySQL 8.4 database.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8.2 (OOP Models, PDO, Session Isolation) |
| **Database** | MySQL 8.4 / MariaDB (`utf8mb4`, InnoDB) |
| **Frontend** | HTML5, CSS3 (Custom Properties), Bootstrap 5.3, Vanilla JS (`Fetch API`), HTML5 Canvas |
| **Hosting & DB** | Docker on Render + Aiven Managed Cloud MySQL |

---

## Project Structure

```text
ShareCNG/
├── index.php                  # Filterable Ride Board & pagination
├── home.php                   # Landing page, quick route search, upcoming rides & driver strip
├── login.php / signup.php     # Student authentication
├── profile.php                # Student profile & theme preferences
├── change_password.php        # Student password change & reset
├── create_ride.php            # Post a new campus ride (auto-claims Seat #1)
├── my_rides.php               # Joined/hosted rides, co-rider contacts & CSV export
├── toggle_theme.php           # Light/Dark mode toggle
├── driver_auth.php            # CNG Driver registration & login
├── driver_dashboard.php       # Driver live dispatch feed, trip acceptance & vehicle profile
├── driver_password.php        # Driver password change & reset
├── api/
│   ├── join_ride.php          # JSON endpoint for atomic seat booking
│   └── leave_ride.php         # JSON endpoint for seat release / host transfer
├── includes/
│   ├── header.php             # Shared layout header, CSRF meta, XMB canvas & navbar
│   └── footer.php             # Toast notifications, Bootstrap JS & XMB wave animation script
├── src/
│   ├── Database.php           # Singleton PDO connection (ENV vars + local XAMPP fallback)
│   ├── Csrf.php               # CSRF token generator & timing-safe validator
│   ├── User.php               # Student model
│   ├── Ride.php               # Transactional ride booking & filtering model
│   └── Driver.php             # CNG driver & dispatch model
├── assets/
│   ├── css/style.css          # Pine & Teal design system & dark mode tokens
│   └── img/                   # Campus & CNG visual assets
├── sql/
│   └── schema.sql             # Database DDL & seed campus routes
├── Dockerfile                 # php:8.2-apache container configuration
└── .htaccess                  # Sets DirectoryIndex home.php index.php
