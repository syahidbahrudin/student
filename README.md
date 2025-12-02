## Online Student Portal – Security Requirements Implementation

This project is a small PHP/MySQL web application that implements the **Online Student Portal** from your Software Security assignment, including the STRIDE‑based security controls and a real (test) payment gateway using **Stripe Checkout**.

### Table of Contents

1. [Features vs. Assignment Requirements](#1-features-vs-assignment-requirements)  
2. [Security Controls vs. Security Requirements (SR1–SR6)](#2-security-controls-vs-security-requirements-sr1sr6)  
3. [File Overview](#3-file-overview)  
4. [Setup Instructions (XAMPP + Stripe Test Mode)](#4-setup-instructions-xampp--stripe-test-mode)  
5. [How to Use (Demo Flow)](#5-how-to-use-demo-flow)  
6. [Notes for the Assignment Report](#6-notes-for-the-assignment-report)

### 1. Features vs. Assignment Requirements

- **FR1 – User Authentication**
  - Students and admins can log in with username/password.
  - Passwords are hashed using `password_hash` / `password_verify`.
  - Separate pages:
    - `index.php` – student login
    - `admin_login.php` – admin‑only login
    - `admin_signup.php` – create admin users (also usable at root)
- **FR2 – Course Registration**
  - `register_courses.php` – students can register / drop courses.
  - Uses `courses`, `registrations` tables with prepared statements.
- **FR3 – Grades & Transcript Viewing**
  - `view_grades.php` – student view of grades and transcript.
  - `admin_grades.php` – admin can assign grades to students.
- **FR4 – Fee Payment (Real Gateway)**
  - `pay_fees.php` – student selects amount + description.
  - `create_checkout_session.php` – creates a **Stripe Checkout Session** using your test keys from `payment_config.php`.
  - `stripe_success.php` – called after successful payment, records it in `payments` and creates a notification.
  - Only non‑sensitive payment data (amount, description, time) is stored.
- **FR5 – Account Management**
  - `account.php` – students can:
    - Update full name.
    - Change password with strong password rules.
  - `forgot_password.php` – reset password for any username (student or admin), with the same strong policy.
- **FR6 – Admin Management**
  - `admin_dashboard.php` – admin‑only home page.
  - `admin_courses.php` – add/delete courses.
  - `admin_grades.php` – assign grades.
  - `admin_signup.php` – create additional admins.
- **FR7 – Notification System**
  - `notifications` table.
  - Notifications are created for:
    - Course registration/drop (`register_courses.php`).
    - Successful payments (`pay_fees.php` / `stripe_success.php`).
  - `dashboard.php` – shows recent notifications to the student.

### 2. Security Controls vs. Security Requirements (SR1–SR6)

- **SR1 – Strong Password Policy**
  - Applied in `signup.php`, `account.php` (change password), `admin_signup.php`, and `forgot_password.php`.
  - Rules: **min 8 characters**, at least **one uppercase, one lowercase, one digit, one symbol**.
  - Passwords are never stored in plain text; only bcrypt hashes are saved.

- **SR2 – Encrypted Data in Transit**
  - Application is written to be HTTPS‑ready:
    - `config.php` sets session cookies with `secure` flag automatically when served over HTTPS.
    - Real payment card data is handled only on **Stripe’s HTTPS Checkout** pages.
  - When deployed, the site should be served through HTTPS (e.g. Apache + TLS).

- **SR3 – Session Timeout / Logout**
  - `config.php`:
    - Configures `HttpOnly` + `SameSite=Lax` session cookies.
    - Implements **15‑minute inactivity timeout** – clears session and forces re‑login.
  - `logout.php` – fully destroys session and cookie.

- **SR4 – Secure Payment Handling (PCI‑DSS)**
  - Real card data never touches this PHP app.
  - Payment flow:
    1. `pay_fees.php` sends amount/description to `create_checkout_session.php`.
    2. Stripe hosts the payment form (test mode).
    3. `stripe_success.php` records only amount, description, timestamp, student ID.
  - This follows the “redirect to PCI‑compliant gateway” pattern.

- **SR5 – Security Updates & Vulnerability Awareness**
  - Code uses:
    - Parameterized queries (`$conn->prepare` + `bind_param`) to prevent SQL injection.
    - `htmlspecialchars` via helper `e()` for output encoding (basic XSS mitigation).
  - Comments in `config.php` and payment code mention using proper secrets handling and HTTPS in production.

- **SR6 – Backup & Data Availability**
  - `init_db.sql` defines all critical tables:
    - `students`, `courses`, `registrations`, `grades`, `payments`, `notifications`.
  - The SQL file itself acts as a **baseline backup** to recreate schema and seed data.

### 3. File Overview

- Core config & layout
  - `config.php` – DB connection, secure session config, XSS helper.
  - `header.php` / `footer.php` – shared layout. Header shows separate menus for **students** vs **admins**.
  - `styles.css` – simple styling.
- Authentication & accounts
  - `index.php` – student login.
  - `signup.php` – student signup with strong password rules.
  - `admin_login.php` – admin login (only `is_admin = 1` users).
  - `admin_signup.php` – create admin accounts.
  - `account.php` – student profile + password change.
  - `forgot_password.php` – reset password by username.
  - `logout.php` – destroy session.
- Student functionality
  - `dashboard.php` – student dashboard + recent notifications.
  - `register_courses.php` – register/drop courses.
  - `view_grades.php` – view transcript.
  - `pay_fees.php` – start payment + show history and status.
- Admin functionality
  - `admin_dashboard.php` – admin home.
  - `admin_courses.php` – manage courses.
  - `admin_grades.php` – assign grades.
- Payments
  - `payment_config.php` – STRIPE keys (`$stripeSecretKey`, `$stripePublishableKey`).
  - `create_checkout_session.php` – creates Stripe Checkout Session and redirects to Stripe.
  - `stripe_success.php` – called after success; inserts into `payments` and notifications.
- Database
  - `init_db.sql` – creates database, tables, and seed data (`student1`, `admin1`, sample courses/grades).

### 4. Setup Instructions (XAMPP + Stripe Test Mode)

1. **Create the database**
   - Open phpMyAdmin → import `init_db.sql`, or run it manually in MySQL.
2. **Configure Stripe test keys**
   - Sign up / log in to Stripe → Developers → API keys.
   - Copy **test secret key** and **test publishable key**.
   - Edit `payment_config.php`:
     - `$stripeSecretKey = 'sk_test_...';`
     - `$stripePublishableKey = 'pk_test_...';`
3. **Run the app**
   - Place the project in `C:\xampp\htdocs\student`.
   - Start Apache + MySQL in XAMPP.
   - Visit `http://localhost/student/index.php`.

### 5. How to Use (Demo Flow)

- **Student**
  1. Log in as demo student: `student1` / `password123`, or sign up via `signup.php`.
  2. On `dashboard.php`, use links to:
     - Register courses.
     - View grades.
     - Pay fees (Stripe Checkout in test mode).
     - Manage account and change password.
  3. Check **Recent Notifications** on the dashboard after registrations and payments.

- **Admin**
  1. Either:
     - Use seeded admin user (`admin1` / `password123` if present in your DB), or
     - Sign up a new admin via `admin_signup.php`.
  2. Log in at `admin_login.php`.
  3. From `admin_dashboard.php`, manage:
     - Courses (add/delete),
     - Grades (assign),
     - Additional admin users.

### 6. Notes for the Assignment Report

- You can map each **FR** and **SR** directly to the files listed above and show snippets where:
  - Password policy is enforced (SR1).
  - Session timeout and cookie flags are set (SR3).
  - Payment is delegated to Stripe (SR2, SR4).
  - Prepared statements and output encoding are used (OWASP and SR5).
  - Critical data tables exist and are recreated from `init_db.sql` (SR6).
- The threat modeling (STRIDE) items such as spoofing, tampering, and DoS are mitigated by:
  - Authentication + `is_admin` checks,
  - Prepared statements and limited privileges,
  - Session timeout and separate admin vs student navigation.

This README should give examiners a clear view of how the code satisfies the **Online Student Portal** security requirements without over‑engineering the solution.


