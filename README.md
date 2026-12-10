# Somaliland Court Case Management System (CCMS)

A complete, multi-court, web-based system for managing court operations in Somaliland: courts, judges, lawyers, clients,
cases, hearings, documents, judgments, notifications, reports and activity logs.
Built with **core PHP 8, MySQL (PDO), HTML5, CSS3, Bootstrap 5, JavaScript/AJAX, Font Awesome and Chart.js** - no frameworks, no Node.js.
Runs on **XAMPP (Apache + MySQL)**.

---

## 1. Features

| Area | What it does |
|---|---|
| Authentication | Login, secure logout (POST + CSRF), forgot/reset password, brute-force protection (account lock + IP throttle), session timeout |
| RBAC | 6 roles: Super Administrator, Court Administrator, Judge, Court Clerk, Lawyer, Client - checked **on the server** for every request |
| Multi-court isolation | Every court-owned record carries `court_id`; users only ever see their own court. Judges/lawyers/clients are further limited to *their* cases |
| Courts | Register / edit / approve / suspend / delete courts (Hargeisa, Burao, Berbera, Borama, Gabiley, Erigavo, Las Anod). Users of a court that is not *approved* cannot log in |
| Regions & cities | Manage regions and cities (dependent drop-downs via AJAX) |
| Users | Staff accounts, activate/deactivate, unlock, delete |
| Judges / Lawyers / Clients | Full CRUD, linked login accounts, optional client-portal account |
| Cases | Auto case number (`HGA/CIV/2026/0001`), type, priority, status, parties (plaintiff/defendant), judge + lawyer assignment, search & filters, pagination |
| Hearings | Schedule, edit, record outcome, delete; judge double-booking check; list view + monthly calendar |
| Documents | Validated upload (extension + real MIME + 5 MB), random stored name, access-checked download, *internal* vs *shared with parties* visibility |
| Judgments | Enter / edit judgments; case status moves to *Judgment Issued*; parties notified |
| Status tracking | Visual progress stepper + activity timeline on each case |
| Notifications | In-app notifications (bell badge, AJAX refresh) in the reader's language |
| Reports | Total / pending / closed cases, by category, by status, by court, judge workload, upcoming hearings, monthly statistics, charts, **Excel (.xls) + CSV export**, **Print / Save as PDF** |
| Activity logs | Who did what, when, from which IP (court admins see only their own court) |
| Profile & settings | Edit profile, change password, language; system settings (Super Admin) |
| UI | Navy / white / gold theme, responsive sidebar layout, light + dark mode, English / Somali language switcher |

## 2. Requirements

* Windows / Linux / macOS with **XAMPP 8.x** (PHP **8.0+**, Apache 2.4, MySQL/MariaDB) - download from <https://www.apachefriends.org>
* Extensions used (all enabled by default in XAMPP): `pdo_mysql`, `mbstring`, `fileinfo`
* A modern browser. **Internet access is needed in the browser** because Bootstrap, Font Awesome and Chart.js are loaded from CDNs
  (to work fully offline, download those files into `assets/` and change the three URLs in `includes/header.php`, `includes/footer.php`, `login.php`, `forgot_password.php`, `reset_password.php`).

## 3. Installation (step by step)

1. **Install XAMPP** and open the *XAMPP Control Panel*. Click **Start** next to **Apache** and **MySQL**.
2. **Copy the project**: unzip `Court_Case_Management_System_Somaliland.zip` and put the folder
   `court-case-management` inside XAMPP's web root:
   * Windows: `C:\xampp\htdocs\court-case-management`
   * Linux: `/opt/lampp/htdocs/court-case-management`
   * macOS: `/Applications/XAMPP/htdocs/court-case-management`
3. **Create the database** - open <http://localhost/phpmyadmin>
   1. Click **Import** (top menu) - *no need to create the database first*; the SQL file creates `court_case_management` itself.
   2. **Choose file** -> `court-case-management/database/database.sql` -> click **Import** (bottom).
   3. You should now see the database `court_case_management` with 18 tables and the demo data.
   (Command line alternative: `mysql -u root < database/database.sql`)
4. **Configure the connection** (only if needed): open `config/config.php`. XAMPP defaults already work:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'court_case_management');
   define('DB_USER', 'root');
   define('DB_PASS', '');        // XAMPP root has an empty password
   ```
5. **Run it**: open <http://localhost/court-case-management/> in your browser and log in with a demo account below.
   (The web-folder name does not matter - the base URL is detected automatically.)
6. **Uploads folder**: `uploads/documents/` must be writable by Apache (default on Windows). On Linux: `chmod -R 775 uploads` and make Apache's user the owner.

## 4. Demo login credentials

| Role | Court | Username | Password |
|---|---|---|---|
| Super Administrator | all courts | `superadmin` | `Admin@123` |
| Court Administrator | Hargeisa | `admin.hargeisa` | `Court@123` |
| Court Administrator | Burao | `admin.burao` | `Court@123` |
| Court Administrator | Borama | `admin.borama` | `Court@123` |
| Court Administrator | Berbera | `admin.berbera` | `Court@123` |
| Judge | Hargeisa | `judge.ahmed` / `judge.fadumo` / `judge.abdirahman` | `Judge@123` |
| Judge | Burao | `judge.mohamed` / `judge.hodan` | `Judge@123` |
| Judge | Borama | `judge.yusuf` | `Judge@123` |
| Judge | Berbera | `judge.ismail` | `Judge@123` |
| Court Clerk | Hargeisa | `clerk.hargeisa1` / `clerk.hargeisa2` | `Clerk@123` |
| Court Clerk | Burao / Borama / Berbera | `clerk.burao` / `clerk.borama` / `clerk.berbera` | `Clerk@123` |
| Lawyer | Hargeisa | `lawyer.abdilahi` / `lawyer.sagal` | `Lawyer@123` |
| Lawyer | Burao / Borama | `lawyer.liban` / `lawyer.maryan` | `Lawyer@123` |
| Client | Hargeisa | `client.mahad` / `client.ayaan` | `Client@123` |
| Client | Burao / Borama | `client.hassan` / `client.sahra` | `Client@123` |

You can log in with the username **or** the e-mail (`<username>@ccms-demo.so`). *Change all demo passwords before any real use.*
Las Anod Regional Court is intentionally in status **pending** to demonstrate the approval workflow (log in as `superadmin` -> Courts -> Approve).

## 5. Permissions matrix (RBAC)

| Capability | Super Admin | Court Admin | Judge | Clerk | Lawyer | Client |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Courts, regions, system settings | ✔ | own court contact only | | | | |
| Manage users | ✔ | own court | | | | |
| Manage judges / lawyers | ✔ | own court | | | | |
| Manage clients | ✔ | own court | | own court | | |
| Register / edit cases, parties | ✔ | ✔ | | ✔ | | |
| Assign judge / lawyer | ✔ | ✔ | | ✔ | | |
| Delete cases | ✔ | ✔ | | | | |
| Schedule hearings | ✔ | ✔ | | ✔ | | |
| Record hearing outcome | ✔ | ✔ | assigned cases | | | |
| Upload / manage documents | ✔ | ✔ | view | ✔ | shared only | shared only |
| Enter judgments | ✔ | | assigned cases | | | |
| Update case status | ✔ | ✔ | assigned cases | ✔ | | |
| Reports | ✔ (all) | own court | | | | |
| Activity logs | ✔ (all) | own court | | | | |
| View cases / hearings | all | own court | assigned | own court | assigned | own (as party) |

Court isolation is enforced in `includes/auth.php` (`case_scope()`, `court_clause()`, `assert_same_court()`), which every module uses.

## 6. Project structure

```
court-case-management/
├── index.php  login.php  logout.php  dashboard.php  forgot_password.php  reset_password.php  set_lang.php  download.php
├── assets/ (css/style.css, js/app.js, images/)
├── config/config.php            database + app settings
├── includes/                    bootstrap, db (PDO), helpers, auth/RBAC, lang loader, stats, header/footer layout
├── lang/ (en.php, so.php)       centralised translations
├── dashboards/                  one dashboard per role (super_admin, court_admin, judge, clerk, lawyer, client)
├── modules/                     courts, regions, users, judges, lawyers, clients, cases, case_form, case_view, case_actions,
│                                hearings, calendar, documents, judgments, notifications, reports, logs, profile, settings
├── ajax/                        cities.php, notifications.php
├── uploads/documents/           uploaded case documents (web access denied by .htaccess; served via download.php)
└── database/database.sql        schema + demo data
```

## 7. Security summary

PDO prepared statements everywhere (no string-built user input) · `password_hash()` / `password_verify()` (bcrypt) · CSRF token on every POST ·
session cookie `HttpOnly` + `SameSite=Lax`, strict mode, `session_regenerate_id()` on login · account lock after 5 failed logins for 15 min + IP throttle ·
output escaping with `htmlspecialchars` (`e()`) · upload validation (size, extension whitelist, real MIME type, random file name, PHP execution denied in `uploads/`) ·
server-side RBAC and court-level isolation (including downloads) · idle session timeout · `.htaccess` blocks direct access to `config/`, `includes/`, `database/`, `uploads/`.

## 8. Notes & limitations

* **Password reset e-mail**: XAMPP has no mail server, so with `DEMO_MODE = true` (config.php) the reset link is shown on screen. Set it to `false` and add mail sending in `forgot_password.php` for production.
* **PDF export**: use *Print / Save as PDF* on the Reports page (browser print dialog, print-friendly CSS). **Excel export** produces an `.xls` file (HTML table, opens in Excel/LibreOffice) and a CSV file.
* Notifications are stored as translation keys, so each user reads them in their own language.
* Deleting a record that is still referenced (e.g. a judge with assigned cases, a court with cases) is refused by the foreign keys - deactivate it instead.

## 9. Quick test checklist (court isolation & roles)

1. Log in as `admin.hargeisa` -> Cases: only `HGA/...` cases. Change a URL to a Burao case (`case_view.php?id=9`) -> **404**.
2. Log in as `admin.burao` -> only `BUR/...` cases; Judges/Lawyers/Clients/Users show only Burao records.
3. `judge.ahmed` sees only cases 1, 4 and 7 (assigned to him); `judge.fadumo` sees 2 and 5.
4. `client.mahad` sees only `HGA/CIV/2026/0001`; internal documents are hidden, shared ones can be downloaded; opening `download.php?id=3` -> 404.
5. `lawyer.abdilahi` sees cases 1 and 4 only; cannot open Users/Courts (403).
6. Register a case as `clerk.hargeisa1`, assign judge + lawyer; log in as that judge/lawyer to see it and the notification.
7. Switch language EN <-> SO (top bar) and light/dark mode.
8. `superadmin` -> Courts -> approve *Las Anod*; Reports -> export Excel/CSV; Logs shows all activity.
