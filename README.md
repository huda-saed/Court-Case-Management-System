Somaliland Court Case Management System (CCMS)

A web-based, multi-court management system designed to improve and streamline court operations across Somaliland.

The system provides centralized management of courts, judges, lawyers, clients, cases, hearings, documents, judgments, notifications, reports, and activity logs.

⸻

Project Overview

The Somaliland Court Case Management System (CCMS) is designed to support the digital management of court operations and judicial records.

It enables multiple courts to operate within one centralized platform while maintaining separate court records, secure access permissions, and role-based user management.

Project Name: Somaliland Court Case Management System
Abbreviation: CCMS
Version: 1.0.0
Project Type: Web-Based Management System
Target Region: Somaliland
Backend: Core PHP 8
Database: MySQL / MariaDB
Frontend: HTML5, CSS3, Bootstrap 5, JavaScript and AJAX
Development Environment: XAMPP

⸻

Key Features

1. Authentication and Security

* Secure user login and logout.
* Password hashing and verification.
* Forgot and reset password functionality.
* CSRF protection.
* Login attempt limits and account lockout.
* Secure session handling and timeout.

2. Role-Based Access Control (RBAC)

The system supports six user roles:

* Super Administrator
* Court Administrator
* Judge
* Court Clerk
* Lawyer
* Client

Each role has specific permissions enforced on the server.

3. Multi-Court Management

* Register and manage multiple courts.
* Approve, suspend, and manage court registrations.
* Manage court-specific users and records.
* Separate court data using court_id.
* Restrict unauthorized access to other courts’ records.

4. Case Management

* Register and manage court cases.
* Automatically generate case numbers.
* Assign judges and lawyers.
* Manage plaintiffs and defendants.
* Search, filter, and paginate case records.
* Track case status and progress.

5. Hearings and Calendar

* Schedule court hearings.
* Edit and manage hearing schedules.
* Record hearing outcomes.
* Check judge scheduling conflicts.
* View hearings in calendar and list formats.

6. Documents and Judgments

* Upload and manage case documents.
* Validate uploaded file types and sizes.
* Control document visibility.
* Record and update judgments.
* Notify relevant parties about judgments.

7. Notifications and Reports

* In-app notifications.
* Dashboard statistics and charts.
* Case and hearing reports.
* Judge workload reports.
* Monthly statistics.
* Excel and CSV exports.
* Print reports or save them as PDF.

8. Additional Features

* Activity logs.
* User profile management.
* Password changes.
* English and Somali language support.
* Light and dark themes.
* Responsive user interface.

⸻

Technology Stack

Technology	Purpose
PHP 8	Backend development
MySQL / MariaDB	Database management
PDO	Database connectivity
HTML5	Page structure
CSS3	Styling
Bootstrap 5	Responsive interface
JavaScript	Client-side functionality
AJAX	Asynchronous requests
Font Awesome	Icons
Chart.js	Dashboard charts
XAMPP	Local development environment

⸻

Project Structure

court-case-management/
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── ajax/
│
├── config/
│   └── config.php
│
├── database/
│   └── database.sql
│
├── dashboards/
│   ├── super_admin/
│   ├── court_admin/
│   ├── judge/
│   ├── clerk/
│   ├── lawyer/
│   └── client/
│
├── includes/
│
├── lang/
│   ├── en.php
│   └── so.php
│
├── modules/
│
├── uploads/
│   └── documents/
│
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── forgot_password.php
├── reset_password.php
└── README.md

⸻

System Requirements

Before installation, make sure you have:

* PHP 8.0 or later.
* MySQL or MariaDB.
* Apache Web Server.
* XAMPP.
* A modern web browser.
* Internet connection for externally hosted frontend libraries.

Required PHP Extensions

* pdo_mysql
* mbstring
* fileinfo

⸻

Installation Guide

Step 1: Install XAMPP

Download XAMPP from:

https://www.apachefriends.org/

Install it and start Apache and MySQL from the XAMPP Control Panel.

Step 2: Copy the Project

Extract the project ZIP file and place the project folder inside the XAMPP htdocs directory.

Example Windows path:

C:\xampp_new4\htdocs\court-case-management

Step 3: Import the Database

1. Open phpMyAdmin.
2. Select the Import tab.
3. Choose database/database.sql.
4. Click Import.
5. Confirm that the court_case_management database and its 18 tables have been created.

Local phpMyAdmin URL:

http://localhost:8080/phpmyadmin

Step 4: Configure the Database

Open:

config/config.php

Check the database configuration:

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'court_case_management');
define('DB_USER', 'root');
define('DB_PASS', '');

These are the default local XAMPP settings. Update them if your database configuration is different.

Step 5: Run the System

Open your browser and visit:

http://localhost:8080/court-case-management/

The system login page should appear.

Step 6: Upload Directory

The uploads/documents/ directory must be writable by Apache so the system can store uploaded case documents.

⸻

Supported Courts and Locations

The system is designed to support multiple courts across Somaliland, including:

* Hargeisa
* Burao
* Berbera
* Borama
* Gabiley
* Erigavo
* Las Anod

Additional courts can be registered and managed through the Super Administrator dashboard.

⸻

Security Implementation

The project includes the following security measures:

* Password hashing using PHP password_hash().
* Password verification using password_verify().
* PDO prepared statements.
* CSRF protection.
* Server-side role and permission checks.
* Court-level data isolation.
* Secure session handling.
* File upload validation.
* Restricted access to sensitive directories.
* Login attempt protection.
* Controlled document downloads.

⸻

Testing Checklist

The following system features can be tested:

* User authentication for all six roles.
* Court registration and approval.
* User and staff management.
* Case registration and assignment.
* Hearing scheduling.
* Document upload and access permissions.
* Judgment management.
* Notifications.
* Reports and data exports.
* English and Somali language switching.
* Light and dark themes.
* Multi-court access restrictions.

⸻

Current Limitations

* Password reset emails require an external mail service for production use.
* PDF reports use the browser’s Print / Save as PDF functionality.
* Bootstrap, Font Awesome, and Chart.js require internet access when loaded from CDNs.
* Additional security and functional testing is recommended before production deployment.

⸻

Future Improvements

* Email and SMS notification integration.
* Advanced analytics and reporting.
* Online case application and tracking.
* Improved document management.
* Production email service integration.
* Deployment to a secure production server.

⸻

Project Purpose

This project demonstrates the design and implementation of a centralized, web-based court management platform intended to improve court administration, case organization, record management, and access control across Somaliland.

Project: Somaliland Court Case Management System (CCMS)
Version: 1.0.0
Backend: Core PHP 8
Database: MySQL
Environment: XAMPP

⸻

Developed as an Information and Communication Technology (ICT) project.
