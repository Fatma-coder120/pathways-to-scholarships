# Iteration 7 — Authentication setup and tests

1. Back up your database and project. Replace project files, retaining your local `config/config.php`.
2. Confirm `roles` contains `Student`, `Parent`, `Administrator`, and `Super-admin` (matching names, case-insensitive registration lookup).
3. Have the Super-admin teammate seed a real administrator account with a password created using `password_hash()`; public registration cannot create admin accounts.
4. Register a Student and Parent; test bad email, short password, mismatch, duplicate email, and valid registration.
5. Log in, log out, and check a session expires after 30 minutes of inactivity.
6. While logged out, open every `/admin/*.php` URL directly; verify redirect to login. Log in as Student/Parent; verify HTTP 403. Log in as Administrator; verify access.
7. Test import, validation, commit, rollback, scholarship edits, and data-quality reports with an admin account.
8. Verify navigation changes with role and the development banner is gone.

Security notes: TLS is required in production. Role checks are server-side; hiding navigation alone is not authorization. `current_user_id()` returns null for guests, so audit/import actions require login. Existing users schema does not include an active/deactivated flag; coordinate with the Super-admin teammate before implementing account deactivation. This package is syntax-checked but not live-tested against your local MySQL server.
