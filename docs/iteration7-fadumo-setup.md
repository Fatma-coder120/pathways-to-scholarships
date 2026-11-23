# Iteration 7 — Fadumo module

## Pages
- `/profile.php`: signed-in users update their email (with current password) and change password.
- `/admin/reference_data.php`: Super-admin adds/edits states, grades, categories, fields of study and national themes. Deletion is deliberately unavailable to preserve foreign-key relationships.
- `/admin/audit_logs.php`: Super-admin views and filters audit records by action, table and user ID, 50 rows per page.

## Requirements
- Requires the existing schema tables `users`, `roles`, `audit_log`, `states`, `grade_levels`, `categories`, `fields_of_study`, `national_themes`.
- Requires the Khalid Iteration 7 migration adding `users.is_active`.
- All pages use the existing login session, CSRF helpers, PDO prepared statements, HTML escaping and `require_role`.
- No additional SQL migration is needed for this module.

## Live checks in XAMPP
1. Log in as a Student and visit `/profile.php`, change email and password, log out and log back in.
2. Check that logged-out users are redirected to login.
3. Check that a Student receives 403 at `/admin/reference_data.php` and `/admin/audit_logs.php`.
4. Log in as Super-admin, add and edit a category and confirm the database changes.
5. Filter audit logs by action and user ID and confirm that account/profile/reference changes are recorded.
6. Confirm navigation links and existing scholarship pages still work.

**Not tested against a live MySQL database.** PHP lint checks alone do not verify functional behavior.
