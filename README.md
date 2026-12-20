# Northbridge Academy - Student Talent Directory

**CET214 Web Programming - Fall 2026/2027 - Project 11**

A full-stack PHP + MySQL web application for managing student talent profiles. Every student
profile lists the student's talent, their skill tags and their club memberships. An administrator
signs in, browses an interactive table of records, and adds, edits or deletes students.

The front-end is built with **Bootstrap 5** (layout, navbar, table, forms, modals, badges, alerts)
and **Tailwind CSS** (the profile card and the skill tags), with **JavaScript** for validation and
interactivity. The back-end is **PHP 8 with PDO** talking to a **MySQL** database.

---

## Team and ownership

| Owner | Part | Files |
|---|---|---|
| Ahmed Nader | Data and back-end | `sql/schema.sql`, `config/db.php`, `includes/students.php`, `README.md`, `docs/` |
| Abdelrahman Atia | Interface | `index.php`, `includes/header.php`, `includes/footer.php`, `assets/css/style.css` |
| Youssef Hazem | Front-end behaviour | `profile.php`, `includes/student_form.php`, `assets/js/app.js` |
| Ismail Walid | Login and CRUD | `login.php`, `logout.php`, `includes/auth.php`, `add.php`, `edit.php`, `delete.php`, `includes/functions.php`, `clubs.php`, `skills.php` |

Every file has exactly one owner and no file is shared. `assets/vendor/` and `docs/screenshots/` are not owned by anyone. The same map is in `docs/OWNERSHIP.md`, and `CONTRIBUTORS.md` lists each person's files.

---

## How to run

1. Put the folder in XAMPP's `htdocs`: `C:\xampp\htdocs\project11-student-talent-directory`.
2. Start Apache and MySQL, then import `sql/schema.sql` into MySQL (phpMyAdmin -> Import). The file creates the database and the demo data itself.
3. Open `login.php` in the browser: <http://localhost/project11-student-talent-directory/login.php>.
4. Sign in with the demo account: `admin@northbridge.edu` / `demo1234`.

The longer setup notes, including how to change the admin password, are in section 2.

---

## 1. What you need

| Requirement | Notes |
|---|---|
| XAMPP (or any Apache + PHP + MySQL stack) | PHP 8.0 or newer. Tested on PHP 8.2. |
| MySQL 5.7+ / MariaDB 10.4+ | XAMPP's bundled MySQL/MariaDB is fine. |
| A browser | Chrome, Edge or Firefox. |

Nothing else has to be installed. Bootstrap and Tailwind are **saved inside the project**
(`assets/vendor/`), so the site works even if the classroom Wi-Fi is down.

---

## 2. Setup in six steps

1. **Copy the folder** `project11-student-talent-directory` into your XAMPP web root:

   ```
   C:\xampp\htdocs\project11-student-talent-directory
   ```

   (On macOS: `/Applications/XAMPP/htdocs/...`)

2. **Start Apache and MySQL** from the XAMPP Control Panel.

3. **Import the database.** Open <http://localhost/phpmyadmin> , click **Import**, choose
   `sql/schema.sql`, press **Import**.

   The file creates the database `northbridge_talent` itself, builds the six tables and inserts
   the demo data (10 students, 12 skills, 8 clubs, 1 admin). You do **not** have to create the
   database first, and you can run the file again at any time to reset everything.

4. **Check the database settings** in `config/db.php`. For a default XAMPP install they are
   already correct:

   ```php
   const DB_HOST = '127.0.0.1';
   const DB_PORT = 3306;
   const DB_NAME = 'northbridge_talent';
   const DB_USER = 'root';
   const DB_PASS = '';      // XAMPP's MySQL root account has no password by default
   ```

   If you set a MySQL root password in phpMyAdmin, put it in `DB_PASS`.

5. **Open the site:**

   <http://localhost/project11-student-talent-directory/login.php>

6. **Sign in as the administrator:**

   | Field | Value |
   |---|---|
   | Email | `admin@northbridge.edu` |
   | Password | `demo1234` |

   The demo details are also printed in a box under the login form, so the professor can sign in
   during the demo without asking.

### Changing the admin password

Never store the real password in the database - only its hash. To set a new one, run this in the
XAMPP shell (or any terminal with PHP):

```bash
php -r "echo password_hash('your-new-password', PASSWORD_DEFAULT);"
```

Copy the printed hash and run this in phpMyAdmin (SQL tab):

```sql
UPDATE admins
   SET password_hash = 'paste-the-hash-here'
 WHERE email = 'admin@northbridge.edu';
```

To add a second administrator, insert another row with a different email and a different hash.

---

## 3. What the application does

| Page | URL | What happens there |
|---|---|---|
| Login | `login.php` | Admin signs in with email + password. Wrong details are rejected with one generic message. |
| Dashboard | `index.php` | Stat cards, a search box, three filters (skill, student status, talent approval), sortable column headings, pagination, and a table of every student with View / Edit / Delete buttons. |
| Student profile | `profile.php?id=1` | The Tailwind profile card: avatar, GPA, talent and its approval state, skill tags, club memberships, record details, admin actions. |
| Add student | `add.php` | Empty form with client-side **and** server-side validation; skills and clubs are ticked from the master lists. |
| Edit student | `edit.php?id=1` | The same form, filled with the saved values; skills and clubs are pre-ticked. |
| Delete | `delete.php` | Accepts POST only, after the Bootstrap confirmation modal. |
| Skills | `skills.php` | Add a skill, see how many students use it, delete a skill that nobody uses. |
| Clubs | `clubs.php` | Add a club, see its member count, delete a club with no members. |
| Sign out | `logout.php` | Destroys the session (POST only). |

The dashboard also has a live search: typing in the box reloads the table 400 ms after you stop
typing, and changing a dropdown applies the filter immediately.

---

## 4. Every file explained

### Folders

```
project11-student-talent-directory/
├── config/       database connection settings
├── includes/     shared PHP: session/login, helpers, page header/footer, the student form
├── sql/          schema.sql - tables + demo data
├── assets/
│   ├── css/      style.css - the project theme on top of Bootstrap
│   ├── js/       app.js - all the JavaScript
│   └── vendor/   Bootstrap and Tailwind, saved locally
├── docs/
│   └── screenshots/  pictures of the finished pages
├── index.php  login.php  logout.php  profile.php
├── add.php    edit.php   delete.php   skills.php   clubs.php
└── README.md
```

### Configuration and shared code

| File | What it does | Be ready to explain |
|---|---|---|
| `config/db.php` | Holds the MySQL host, port, database name, user and password. `db()` returns one shared `PDO` connection. | Why the connection uses `ERRMODE_EXCEPTION`, `FETCH_ASSOC` and `EMULATE_PREPARES = false`. |
| `includes/auth.php` | Starts the session, `require_login()` redirects to the login page when nobody is signed in, `attempt_login()` checks the email and password with `password_verify()`, `logout()` destroys the session. | Why `session_regenerate_id(true)` runs after a successful login (stops session fixation). |
| `includes/functions.php` | Small helpers: `e()` for escaping output, `redirect()`, flash messages, the CSRF token functions, `build_query()` for pagination links. | What a flash message is, and how `csrf_field()` + `require_csrf()` work together. |
| `includes/students.php` | All the student SQL in one place: `all_skills()`, `all_clubs()`, `find_student()`, `skills_of()`, `clubs_of()`, `validate_student()`, `sync_skills()`, `sync_clubs()`, `students_with_skill()`. | Why validation lives here and is called by both `add.php` and `edit.php`. |
| `includes/header.php` | Opens the HTML document, loads Bootstrap, Tailwind and `style.css`, prints the navbar, the flash alerts and the icon sprite. | The order of the `<link>`/`<script>` tags and why Tailwind's `preflight` is turned off. |
| `includes/footer.php` | Closes the page and loads the JavaScript at the bottom. | Why scripts go at the end of the body. |
| `includes/student_form.php` | The add/edit form markup, included by `add.php` and `edit.php`. | How one file serves two pages (the page sets `$formAction`, `$values`, `$errors` first). |

### Pages

| File | What it does | Be ready to explain |
|---|---|---|
| `login.php` | Shows the sign-in form, calls `attempt_login()`, redirects to the dashboard on success. | Why the error message is the same for a wrong email and a wrong password. |
| `logout.php` | Accepts POST with a valid CSRF token, destroys the session, returns to the login page. | Why signing out is a POST and not a link. |
| `index.php` | Reads the filters from the URL, whitelists the sort column, builds one `WHERE` clause for the count and the page of rows, fetches the skills for those rows in a second query, renders the Bootstrap table, pagination and the delete modal. | Why `LIMIT`/`OFFSET` are bound as `PDO::PARAM_INT`, and why the sort column is whitelisted instead of taken from the URL. |
| `profile.php` | Loads one student with their skills and clubs and renders the Tailwind profile card. | Which classes are Tailwind utilities (`rounded-2xl`, `bg-orange-50`, `ring-1`) and which are Bootstrap (`btn`, `card`, `breadcrumb`). |
| `add.php` | Validates the POST, `INSERT`s the student inside a transaction, saves the skill and club rows, redirects to the new profile. | Why the redirect after a successful POST matters (refresh does not create a duplicate). |
| `edit.php` | Same, but `UPDATE`s the row and replaces the skill/club rows with `sync_skills()` and `sync_clubs()`. | Why the join rows are deleted and re-inserted instead of updated one by one. |
| `delete.php` | POST only + CSRF check, then `DELETE FROM students WHERE id = ?`. | Why deleting with a GET link would be dangerous. |
| `skills.php` / `clubs.php` | Manage the two master lists, with a usage count and a delete that is refused while the row is in use. | Why refusing the delete is better than silently removing the tag from students. |

### Front-end assets

| File | What it does |
|---|---|
| `assets/css/style.css` | The Northbridge theme: navy `#262b33`, orange `#c75b12`, Inter font, restyled Bootstrap buttons/cards/tables, the login page layout, the checkbox lists, focus outlines and a reduced-motion block. |
| `assets/js/app.js` | 1) Bootstrap form validation plus two custom rules (letters-only name, at least one skill/club); 2) debounced live search; 3) dropdown filters that submit themselves; 4) fills the delete modal with the row's id and name; 5) live counters for skills, clubs and bio characters. |
| `assets/vendor/bootstrap.min.css` / `.js` | Bootstrap 5.3.3, downloaded so the project works offline. |
| `assets/vendor/tailwind.min.js` | Tailwind CSS 3.4.17 (Play CDN build), downloaded for the same reason. |

### Database

| File | What it does |
|---|---|
| `sql/schema.sql` | Creates the database, the six tables, the foreign keys, the indexes and the demo data. |

---

## 5. Database design

Six tables. `students`, `skills` and `clubs` hold the real records; `student_skills` and
`student_clubs` are **join tables** because a student has many skills and a skill belongs to many
students (a many-to-many relationship).

```
admins                     students 1 ----- N student_skills N ----- 1 skills
  id                         id                    student_id              id
  full_name                  full_name             skill_id                name
  email (unique)             email (unique)                                category
  password_hash              class_name           student_clubs
  created_at                 talent_title           student_id
                             talent_status          club_id
                             gpa                    joined_on
                             status
                             bio
                             created_at / updated_at
                                              clubs 1 ----- N student_clubs
                                                id
                                                name (unique)
                                                description
                                                meeting_day
```

Key points:

* The join tables have a **composite primary key** (`student_id`, `skill_id`), so the same skill
  cannot be added to the same student twice.
* Both foreign keys use **`ON DELETE CASCADE`**: deleting a student removes their skill and club
  rows automatically, which is why `delete.php` only needs one `DELETE`.
* `students.email` is `UNIQUE`, and `skills.name` / `clubs.name` are `UNIQUE`, so duplicates are
  stopped by the database and not only by PHP.
* Indexes on `full_name`, `class_name`, `status` and `talent_status` keep the dashboard filters fast.
* `admins.password_hash` stores the output of `password_hash()`, never the password itself.

---

## 6. How the grading criteria are covered

**HTML Structure (15%)** - One document structure per page: `<nav>`, `<main>`, `<section>`,
`<article>`, `<table>` with `<caption>`, `<thead>` and `scope` attributes, `<ol class="breadcrumb">`,
`<dl>` for the record details, labels tied to inputs with `for`/`id`, `aria-label`, `aria-current`,
`aria-sort`, a "skip to content" link and `visually-hidden` text on the icon-only buttons.

**CSS Design & Responsiveness (20%)** - Bootstrap 5 provides the grid, navbar, cards, table, forms,
modals and badges; **Tailwind utility classes** build the profile card and the skill tags
(`rounded-2xl`, `shadow-lg`, `ring-1 ring-slate-900/5`, `bg-gradient-to-r`, `bg-orange-50`,
`text-orange-700`, `rounded-full`, `divide-y`). `style.css` adds the colour theme on top. The layout
collapses to one column on phones (the navbar becomes a burger menu, the table scrolls inside
`.table-responsive`), and there is a print-safe, motion-reduced stylesheet block.

**JavaScript Interactivity (20%)** - `assets/js/app.js`: Bootstrap validation with custom rules,
live debounced search, auto-submitting filters, the delete confirmation modal, live counters.
The dashboard table is the "interactive table of records" and every list is manipulated through
the DOM after the page loads.

**Back-End Functionality PHP/MySQL (25%)** - Full CRUD through PDO prepared statements,
`INSERT`/`UPDATE` wrapped in transactions, two many-to-many relationships, server-side validation
that repeats every client-side rule, admin authentication with `password_hash()` /
`password_verify()` and sessions, POST-only delete with a confirmation modal.

**Usability & Presentation (10%)** - One clear action per page, breadcrumbs on every inner page,
flash messages after every action, empty states ("No students match those filters"), disabled
delete buttons with a tooltip when a skill or club is in use, visible focus outlines, readable
contrast, and a demo login box so the professor can sign in immediately.

**Documentation & Code Quality (10%)** - This README, a comment block at the top of every PHP file
explaining its job, comments on each non-obvious query, and a clean folder structure
(`config/`, `includes/`, `sql/`, `assets/`).

---

## 7. How Bootstrap and Tailwind are used together

Both frameworks are loaded in `includes/header.php`:

```html
<link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
<script src="assets/vendor/tailwind.min.js"></script>
<script>tailwind.config = { corePlugins: { preflight: false } };</script>
<link rel="stylesheet" href="assets/css/style.css">
```

Three details make the combination work:

1. **`preflight: false`.** Tailwind's reset would otherwise strip Bootstrap's own button, heading and
   form styles. With preflight off, Tailwind only adds its utility classes.
2. **A rule for `.collapse`.** Both frameworks define a class with that name (Bootstrap's collapsible
   navbar wrapper and Tailwind's `visibility: collapse` utility). `style.css` re-shows
   `.app-navbar .navbar-collapse`, with a comment explaining why.
3. **A simple rule of thumb:** Bootstrap for components and layout (`btn`, `card`, `table`,
   `form-control`, `modal`, `badge`, `row`, `col-*`), Tailwind for the profile card and skill tags.
   The two sets of classes are not mixed on the same element.

---

## 8. Security checklist

| Risk | What the project does |
|---|---|
| SQL injection | Every query is a prepared statement with named parameters; the only value built into SQL text is the sort column, which is checked against a whitelist. |
| Cross-site scripting (XSS) | Every printed value goes through `e()` (`htmlspecialchars` with `ENT_QUOTES`). A student whose talent is `<script>alert(1)</script>` is shown as text. |
| Cross-site request forgery | Every POST form carries a hidden `csrf_token`; `require_csrf()` compares it with the session token using `hash_equals()`. `delete.php` and `logout.php` refuse requests without it (HTTP 419). |
| Unsafe deletes | `delete.php` answers POST only. Opening the URL in the address bar does nothing. |
| Password theft | Only a bcrypt hash is stored; `password_verify()` does the comparison; the login message never says which of the two fields was wrong. |
| Session hijacking | Session cookie is `HttpOnly` and `SameSite=Lax`, and the session id is regenerated at login. |
| Broken access control | Every page except `login.php` starts with `require_login()`. |
| Bad data | The same rules run in the browser (JavaScript) and on the server (`validate_student()`), including length, format, range, uniqueness of the email and "at least one skill and one club". |

Before publishing this project to a real server, set `APP_DEBUG` to `false` in `config/db.php` so
database error text is no longer printed, and give the MySQL user a password.

---

## 9. Troubleshooting

| Symptom | Cause and fix |
|---|---|
| "Database connection failed" | MySQL is not running in the XAMPP panel, or `DB_USER`/`DB_PASS` in `config/db.php` do not match your MySQL account. |
| "Unknown database 'northbridge_talent'" | `sql/schema.sql` was not imported. Import it in phpMyAdmin. |
| Apache will not start | Port 80 is used by another program (often Skype or IIS). Change Apache's port in the XAMPP config, or stop the other program. |
| MySQL will not start | Port 3306 is already in use by another MySQL service. Stop it, or change both the XAMPP MySQL port and `DB_PORT`. |
| The page looks plain, no colours | The browser cache still has an old stylesheet: press Ctrl+F5. If the profile card has no styling, check that `assets/vendor/tailwind.min.js` exists. |
| "Those details do not match an admin account" | Use exactly `admin@northbridge.edu` and `demo1234`, or reset the hash as shown in section 2. |
| White page with no message | Turn on PHP error display: in XAMPP, `php.ini` -> `display_errors = On`, then restart Apache. |
| The login page loads but the dashboard sends you back | Cookies are blocked for `localhost`, or you opened the files with `file://` instead of `http://localhost/...`. |

---

## 10. Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/01-login.png) | ![Dashboard](docs/screenshots/02-dashboard.png) |
| **Admin sign in** - Bootstrap form on the academy's navy and orange palette | **Dashboard** - stat cards, search, filters and the sortable table |
| ![Profile](docs/screenshots/03-student-profile.png) | ![Add student](docs/screenshots/04-add-student.png) |
| **Student profile** - Tailwind card with skill tags and club memberships | **Add student** - Bootstrap form with ticked skills and clubs |
| ![Validation](docs/screenshots/05-client-side-validation.png) | ![Delete](docs/screenshots/06-delete-confirmation.png) |
| **Client-side validation** - the browser blocks the submit and explains each field | **Delete confirmation** - the Bootstrap modal names the student before anything is deleted |
| ![Mobile](docs/screenshots/07-mobile-dashboard.png) | |
| **Mobile (390 px)** - burger menu, stacked cards, no horizontal scrolling | |

---

## 11. Questions the professor may ask

**Why PDO and not `mysqli`?**
PDO works with named parameters (`:email` instead of `?`), supports several databases, and can be
told to use real MySQL prepared statements, which is what this project does.

**What is a prepared statement?**
The SQL text is sent to MySQL first, with placeholders where the values go. The values are sent
afterwards, separately, so a value can never be read as SQL. That is what stops SQL injection.

**Where is the validation done?**
Twice. `assets/js/app.js` checks the form in the browser for fast feedback, and
`validate_student()` in `includes/students.php` checks the same rules on the server, because a user
can disable JavaScript or post the form with curl.

**Why is there a token in every form?**
The CSRF token proves the POST came from a page this site served to this session. Without it,
another website could make the signed-in admin's browser submit `delete.php`.

**What happens when a student is deleted?**
`DELETE FROM students WHERE id = ?` removes the row; the foreign keys in `student_skills` and
`student_clubs` are `ON DELETE CASCADE`, so the link rows go too. The transaction is not needed for
a single statement, but the code path is the same as add/edit for consistency.

**Why redirect after saving?**
So that pressing F5 on the profile page does not send the POST again and create a duplicate.

**How does the login remember you?**
`session_start()` creates a session; `attempt_login()` stores the admin's id and name in
`$_SESSION['admin']`. `require_login()` checks that value on every protected page. The session id
is regenerated at login and the cookie is `HttpOnly`, so JavaScript cannot read it.

**Why two CSS frameworks?**
The course requires both. Bootstrap gives ready-made components; Tailwind makes it quick to design
the profile card and the skill tags with utility classes. Section 7 explains how they avoid
conflicting with each other.

---

## 12. What is not included

* There is **one admin role** only. Students and coaches do not log in; that matches the brief
  ("login authentication for admin").
* No file uploads (no profile photos); avatars are generated from the student's initials.
* No email sending and no password-reset flow.
* The demo data is fictional.

---

*Built for CET214 Web Programming, Project 11 - Student Talent Directory.*
