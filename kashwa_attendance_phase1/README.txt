KASHWA SENIOR SECONDARY SCHOOL - ATTENDANCE SYSTEM (PHASE 1)

Requirements:
- XAMPP (Apache + MySQL)
- PHP 8.1+ recommended
- MySQL/MariaDB
- Web browser

Installation:
1. Extract the kashwa_attendance_phase1 folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin
4. Import database/kashwa_attendance.sql
5. Check config/database.php. Default XAMPP settings are localhost, root, blank password.
6. Open http://localhost/kashwa_attendance_phase1/setup/create_admin.php ONCE.
7. Log in at http://localhost/kashwa_attendance_phase1/
   Username: admin
   Temporary password: ChangeThisPassword123!
8. Delete setup/create_admin.php immediately after creating the account.
9. Change the temporary password before using the system.

Included in Phase 1:
- MySQL schema
- PDO database connection
- Login/logout
- Session authentication
- Role-aware dashboard shell
- Dashboard counts and today's attendance summary
- Responsive CSS

Important:
- The menu links for future modules are placeholders. Student/teacher CRUD,
  class assignment, attendance entry, reports, password-change UI and SMS
  notifications are planned for subsequent phases.
- Do not deploy with the temporary password or default database credentials.
- Enable HTTPS and configure secure session cookies on production hosting.
- Daily attendance is unique per student per date in this initial schema.
  If you later require multiple lesson registers per day, the attendance key
  must be expanded to include the lesson/session.
