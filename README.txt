KATARA FLOW (PHP + MySQL) - how to run on XAMPP (Windows)

1. Install XAMPP if you have not (apachefriends.org).
2. Copy this whole "katara-flow" folder into:  C:\xampp\htdocs\
   so the files are at C:\xampp\htdocs\katara-flow\login.php  (NOT one folder deeper).
3. Open the XAMPP Control Panel and click START next to Apache AND next to MySQL.
4. In your browser open:  http://localhost/katara-flow/setup.php
   It builds the database (10 tables) and three starter accounts. You should see "Setup finished."
   NOTE: if you ran an earlier version, setup.php replaces the old tables, so old test accounts
   and reports are removed. Opening setup.php again later changes nothing.
   To wipe everything on purpose and start fresh: http://localhost/katara-flow/setup.php?reset=1
5. Open:  http://localhost/katara-flow/

STARTER ACCOUNTS
   setup.php generates a unique password for each starter account and shows the passwords
   on the first successful setup page. Save them immediately; setup does not show them again.
   Change them after your first sign-in. Residents register themselves on the Register page.

THE FOUR ACTORS
   Resident             - registers, submits and tracks reports, reads notifications
   Office administrator - assigns each report to an NCWSC officer (office-queue.php)
   NCWSC staff          - sees the reports assigned to them and updates their status
   System administrator - creates staff and office accounts, resets passwords, reads the audit trail

SIGN-IN SECURITY
   - Passwords must have 10+ characters with upper and lower case, a number and a symbol,
     must not contain common words (password, qwerty, katara ...) and must not contain
     the person's name, username or email.
   - After the password, the person chooses EMAIL or PHONE and types a 6-digit code.
     DEMO MODE (default): there is no email/SMS service on a local computer, so the code is
     shown on the screen. In includes/config.php, OTP_DELIVERY = 'demo'. A real deployment
     needs an email (SMTP) or SMS provider connected in includes/verify.php.
     To switch the code step off while testing: OTP_ENABLED = false in includes/config.php.
   - A signed-in person is signed out after 15 minutes without activity (IDLE_TIMEOUT_SECONDS).
   - Forgotten password: choose "Reset it here" on the login page, verify the registered
     email or phone with a 6-digit code, then set a new password. In demo mode, the code
     is shown on screen; a real deployment needs an email/SMS provider.
   - The system administrator can still issue temporary passwords from the Administrator
     panel; the person must choose their own password at the next sign-in.

Database: katara_flow_app (view it at http://localhost/phpmyadmin)
Tables: system_administrator, office_administrator, ncwsc_staff, resident, locations,
        reports, assignments, status_logs, notifications, login_verifications
Database login is in includes/config.php (XAMPP default: user root, empty password).
