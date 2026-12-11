# Bestlink Lost & Found Portal
<img src="assets/bestlink/logo.png" alt="Bestlink College of the Philippines logo" width="90">

An intra-campus Lost and Found Portal for **Bestlink College of the Philippines**, built as a capstone project. Students report lost and found items, the system automatically matches possible pairs, and the Office of Student Affairs and Services (OSAS) verifies claims and manages the whole process — from report, to approval, to the item being returned to its owner.

**Live site:** https://bcp-lostfound.ct.ws

## Features

- **Secure student signup** — Student ID + email registration, with OSAS/Admin approval required before a student can log in
- **Report Lost / Report Found** — with category, description, location, date, and photo upload
- **Browse and search** — public dashboard grid with category filters, keyword search, sort, and pagination
- **Automatic match engine** — scores lost vs. found reports on category, keywords, location, and date (all weights and thresholds are configurable from the OSAS panel, nothing is hardcoded)
- **Claims with tickets and QR codes** — students file claims, receive a BLF claim ticket with a QR code, and OSAS verifies claims through a unified Find/Scan verification page
- **Pickup codes** — items held at the OSAS office carry pickup codes with printable receipts when released/returned
- **Comments and replies** — threaded item comments with notifications
- **OSAS / Admin panel** — listing approvals, user management, categories/programs/statuses, announcements, reports, audit logs, and system settings (including mail provider configuration and login lockout rules)
- **Security** — prepared statements, CSRF protection, POST-only destructive actions, failed-login lockout, and a full audit trail

## Tech Stack

- PHP (no framework)
- MySQL
- HTML, CSS, JavaScript
- Developed and tested with Laragon

## How to Run Locally

1. Install **Laragon** (or XAMPP/WAMP) with PHP and MySQL.
2. Copy this project folder into your web root (for Laragon: `C:\laragon\www\lost_found`).
3. Create a MySQL database named `bestlink_lost_found`.
4. Import the SQL files in order using phpMyAdmin:
   - `database.sql` (base schema)
   - then the update migrations in order: `database_update_v2.sql` up to `database_update_v14.sql`
   - (For shared hosting, `database_hosting.sql` and the `*_hosting.sql` variants are provided instead.)
5. Check the database settings at the top of `config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) and adjust them to your local setup if needed.
6. Start Apache and MySQL, then open the project in your browser (for Laragon: `http://lost_found.test` or `http://localhost/lost_found`).
7. Log in with the initial admin account created by the schema, then configure the mail provider, categories, programs, and other settings from the OSAS panel under **System Settings**.

## Project Info

- **School:** Bestlink College of the Philippines
- **Respondent / Office:** OSAS (Office of Student Affairs and Services)
- **Developer:** Carl Justine Dagohoy and team
