# SwasthyaCare

Doctor appointment and live OPD queue website for a clinic in Butwal, Nepal.

> **College project (CET138 Full Stack Web Development, ISMT College Butwal). Not a real clinic.**

---

## Features
- **Public pages**:
  - Home page (`index.php`) with symptom helper chips, department links, and a 3D sample OPD token slip.
  - Find a doctor (`doctors.php`) with name search and department filter.
  - Book an appointment (`register_form.php`, `register.php`) with HTML + PHP validation, duplicate-slot prevention, and a printable OPD token slip.
  - Live queue (`queue.php`, `get_queue.php`) where patients check today's queue by phone number (auto-updates every 10 seconds with `fetch()`, returning token numbers and counts only).
- **Admin area** (protected by PHP sessions via `auth_check.php`):
  - Login & logout (`admin_login.php`, `login.php`, `logout.php`) using `password_verify()` and `session_regenerate_id(true)`.
  - Dashboard (`admin_menu.php`) with status counts, department bar chart, today's *Now serving* panels with **Mark as seen** (`call_next.php`), and latest appointments.
  - Full appointment CRUD: list (`view_appointments_edit_delete.php`), add (`add_appointment.php`), edit (`edit_appointment.php`, `edit_appointment_form.php`), and POST-only delete with confirmation (`delete.php`).
  - Search (`search_form.php`, `search_result.php`) by patient name or phone number.
- **Responsive design & custom JavaScript**:
  - Bootstrap 5 + custom CSS (`css/style.css`), mobile-friendly down to 375px width, print CSS for the OPD token slip.
  - Plain JavaScript (`js/script.js` for live checks, `fetch()` doctors, symptom helper, delete confirmation, and live queue polling; `js/motion.js` for 3D and motion effects respecting `prefers-reduced-motion`).

---

## Technology Used
- HTML5, CSS3, Bootstrap 5 (CDN)
- Plain JavaScript (`fetch()`, `IntersectionObserver`, `setInterval`)
- PHP with PDO prepared statements
- MySQL (via phpMyAdmin) and XAMPP

---

## How to Run on XAMPP
1. Install and open **XAMPP Control Panel**.
2. Click **Start** next to **Apache** and **MySQL** until both turn green.
3. Copy or clone this project folder into `C:\xampp\htdocs\swasthyacare` (so `index.php` sits directly inside `C:\xampp\htdocs\swasthyacare`).
4. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
5. Click **Import** → **Choose File** → select `swasthyacare.sql` → click **Import** (or **Go**).
   - This creates the `swasthyacare` database, 4 tables (`departments`, `doctors`, `appointments`, `admins`), 6 departments, 6 doctors, 14 sample appointments (most on `CURDATE()`), and the admin account.
   - *(Tip: on presentation morning, re-import `swasthyacare.sql` so the live queue has fresh data for today.)*
6. Open the website at: `http://localhost/swasthyacare`

---

## Admin Login
- **Login URL**: `http://localhost/swasthyacare/admin_login.php`
- **Username**: `admin`
- **Password**: `Swasthya@123`

*(Stored in MySQL as a bcrypt hash, never plain text.)*
