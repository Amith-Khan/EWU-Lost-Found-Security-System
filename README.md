# EWU Lost & Found and Campus Security Clearance System

A real-world Relational Database Management System (RDBMS) web application built for **CSE302: Database Systems** at **East West University (EWU)**. The system digitizes campus property recovery, ownership claim verification, and visitor gate-pass tracking.

## Team Members
- **Oyshe** — ID: `2024-3-60-494`
- **Amith** — ID: `2024-3-60-607`
- **Rafi** — ID: `2024-3-60-056`

## Technologies Used
- **Database:** MySQL (via XAMPP)
- **Backend:** PHP 8 (PDO with Prepared Statements for SQL Injection prevention)
- **Frontend:** HTML5, CSS3, Bootstrap 5, Bootstrap Icons

## Repository Contents
- `index.php` — Role-based login portal (Campus User & Security Admin)
- `dashboard.php` — Main dashboard with full CRUD operations, claim approval, and visitor pass tracking
- `db.php` — PDO database connection configuration
- `logout.php` — Session termination script
- `ewu_security_db.sql` — Complete SQL script (tables, constraints, sample data, triggers, stored procedure, and validation queries)

## How to Run Locally (Setup Instructions)
1. Install and start **Apache** and **MySQL** from the **XAMPP Control Panel**.
2. Copy this project folder into `C:\xampp\htdocs\ewu_security`.
3. Open `http://localhost/phpmyadmin`, go to the **SQL** tab, and import/run `ewu_security_db.sql`.
4. Open a browser and navigate to `http://localhost/ewu_security/`.

## Demo Login Credentials
- **Security Admin:** Role = `Security Officer (Admin)`, ID = `SEC-01`, Password = `admin123`
- **Campus User (Oyshe):** Role = `Campus User`, ID = `2024-3-60-494`, Password = `pass123`
- **Campus User (Amith):** Role = `Campus User`, ID = `2024-3-60-607`, Password = `pass123`
- **Campus User (Rafi):** Role = `Campus User`, ID = `2024-3-60-056`, Password = `pass123`
