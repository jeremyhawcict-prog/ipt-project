# MediQueue — File Checklist

> Pre-deployment verification. Tick each item to confirm the file exists, is non-empty, and has been configured.

---

## Root Files

- [ ] `.htaccess` — Apache rewrite rules, security headers, cache directives
- [ ] `mediqueue_schema.sql` — Full schema (8 tables) + seed data
- [ ] `DEPLOYMENT_GUIDE.md` — Step-by-step deployment instructions

---

## includes/ (7 files)

- [ ] `includes/.htaccess` — Deny all direct access
- [ ] `includes/config.php` — DB creds, BASE_URL, MAIL_USER, MAIL_PASS, CSRF helpers
- [ ] `includes/auth.php` — Session auth: login, logout, role checks, page access control
- [ ] `includes/functions.php` — Input helpers, validators, DB lookups, pagination, formatters
- [ ] `includes/api_guard.php` — API method/auth/CSRF/role guard
- [ ] `includes/rate_limiter.php` — IP-based rate limiting (file-based)
- [ ] `includes/mailer.php` — PHPMailer SMTP wrapper (Gmail)
- [ ] `includes/email_templates.php` — 6 HTML email templates
- [ ] `includes/header.php` — HTML head, sidebar nav, top header, CSRF meta
- [ ] `includes/footer.php` — Page close, JS includes

---

## assets/css/ (3 files)

- [ ] `assets/css/global.css` — Design system: colors, typography, forms, buttons, modals, responsive
- [ ] `assets/css/login.css` — Login/register page premium styles, animations
- [ ] `assets/css/dashboard.css` — Dashboard-specific stat cards, tables, charts

---

## assets/js/ (3 files)

- [ ] `assets/js/utils.js` — API wrappers, alerts, toasts, modals, formatters, CSV export
- [ ] `assets/js/dashboard.js` — Particles, sidebar toggle, dark mode, counter animations
- [ ] `assets/js/login.js` — Login page particles, form validation, password toggle

---

## assets/uploads/

- [ ] `assets/uploads/photos/` — Directory exists, writable (755)
- [ ] `assets/uploads/photos/default.svg` — Default avatar image

---

## vendor/

- [ ] `vendor/autoload.php` — Composer autoloader
- [ ] `vendor/phpmailer/` — PHPMailer library

---

## pages/ — Public (4 files)

- [ ] `pages/index.php` — Landing page (hero, stats, doctors, testimonials, features)
- [ ] `pages/login.php` — Login form with premium UI
- [ ] `pages/register.php` — Registration form
- [ ] `pages/reset-password.php` — Password reset (token-based)

---

## pages/ — Error (2 files)

- [ ] `pages/404.php` — Not Found page
- [ ] `pages/unauthorized.php` — 403 Forbidden page

---

## pages/patient/ (5 files)

- [ ] `pages/patient/dashboard.php` — Appointment stats, upcoming appointments
- [ ] `pages/patient/book-appointment.php` — 3-step booking wizard
- [ ] `pages/patient/my-appointments.php` — Appointment list with filters & actions
- [ ] `pages/patient/my-records.php` — Medical records view
- [ ] `pages/patient/profile.php` — Profile editor + photo upload

---

## pages/doctor/ (5 files)

- [ ] `pages/doctor/dashboard.php` — Stats, today's appointments, notifications panel
- [ ] `pages/doctor/schedule.php` — Weekly schedule view + slot management
- [ ] `pages/doctor/appointments.php` — Appointment list with confirm/cancel/complete
- [ ] `pages/doctor/patients.php` — Patient roster with visit history
- [ ] `pages/doctor/profile.php` — Doctor profile editor (specialization, bio, fee)

---

## pages/admin/ (5 files)

- [ ] `pages/admin/dashboard.php` — KPI cards, Chart.js graphs, auto-refresh
- [ ] `pages/admin/appointments.php` — All appointments with search/filter
- [ ] `pages/admin/doctors.php` — Doctor management (edit, verify, toggle status)
- [ ] `pages/admin/users.php` — User CRUD (create, edit, activate/deactivate)
- [ ] `pages/admin/reports.php` — Tabbed reports (Overview, Appointments, Doctors, Patients)

---

## api/auth/ (7 endpoints)

- [ ] `api/auth/login.php` — POST — Rate limited, password_verify, session login
- [ ] `api/auth/register.php` — POST — Rate limited, bcrypt hash, welcome email
- [ ] `api/auth/logout.php` — GET/POST — Session destroy + redirect
- [ ] `api/auth/check-email.php` — GET — Email availability check
- [ ] `api/auth/forgot-password.php` — POST — Rate limited, token generation, reset email
- [ ] `api/auth/reset-password.php` — POST — Token validation, password update
- [ ] `api/auth/change-password.php` — POST — Authenticated password change

---

## api/appointments/ (5 endpoints)

- [ ] `api/appointments/book.php` — POST — Transaction booking, slot lock, email confirm
- [ ] `api/appointments/list.php` — GET — Role-based listing, pagination
- [ ] `api/appointments/get.php` — GET — Single appointment detail
- [ ] `api/appointments/update.php` — POST — Confirm/cancel/complete/reschedule
- [ ] `api/appointments/slots/generate.php` — POST — Auto-generate 7-day slots

---

## api/doctors/ (6 endpoints)

- [ ] `api/doctors/list.php` — GET — Search, specialization filter, avg rating, paginated
- [ ] `api/doctors/specializations.php` — GET — Distinct specialization list
- [ ] `api/doctors/availability.php` — GET — Available slots by doctor + date
- [ ] `api/doctors/my-patients.php` — GET — Doctor's patient roster
- [ ] `api/doctors/profile.php` — GET/POST — Read public + update own profile
- [ ] `api/doctors/schedule.php` — GET — Time slots with booking status

---

## api/records/ (2 endpoints)

- [ ] `api/records/list.php` — GET — Role-based medical records
- [ ] `api/records/save.php` — POST — Doctor creates patient record

---

## api/feedback/ (2 endpoints)

- [ ] `api/feedback/submit.php` — POST — Patient submits rating/review
- [ ] `api/feedback/list.php` — GET — Feedback listing

---

## api/notifications/ (2 endpoints)

- [ ] `api/notifications/list.php` — GET — User's notifications, paginated
- [ ] `api/notifications/send.php` — POST — Admin/staff creates notification

---

## api/users/ (5 endpoints)

- [ ] `api/users/create.php` — POST — Admin creates user with role
- [ ] `api/users/update.php` — POST — Admin updates user details
- [ ] `api/users/toggle-status.php` — POST — Admin activates/deactivates user
- [ ] `api/users/update-profile.php` — POST — User updates own profile
- [ ] `api/users/update-photo.php` — POST — Profile photo upload

---

## api/reports/ (8 endpoints)

- [ ] `api/reports/dashboard-stats.php` — KPI metrics
- [ ] `api/reports/trend.php` — Daily appointment trend (gap-filled)
- [ ] `api/reports/by-status.php` — Appointments grouped by status
- [ ] `api/reports/top-doctors.php` — Top 5 doctors by appointments + rating
- [ ] `api/reports/appointment-summary.php` — Totals + daily breakdown
- [ ] `api/reports/doctor-performance.php` — Per-doctor completion/cancellation rates
- [ ] `api/reports/patient-volume.php` — New vs returning patients
- [ ] `api/reports/cancellation.php` — Cancellation rates + peak day

---

## api/ root

- [ ] `api/.htaccess` — Block non-PHP access, JSON headers, no directory listing

---

## Totals

| Category | Count |
|----------|-------|
| PHP includes | 10 |
| CSS files | 3 |
| JS files | 3 |
| Page files | 21 |
| API endpoints | 37 |
| Config/htaccess | 4 |
| Documentation | 2 |
| SQL schema | 1 |
| **Grand total** | **81 files** |
