# Khalid — Super-admin setup

1. Back up the database and project first.
2. Run `sql/iteration7_superadmin.sql` in phpMyAdmin **once**. It adds `users.is_active`.
3. In Terminal, run `/Applications/XAMPP/xamppfiles/bin/php scripts/seed_superadmin.php your-admin-email@example.com` from the `hero` folder; type a strong password at the prompt. Never commit credentials.
4. Log in as the seeded account and visit `/hero/admin/users.php` (change `/hero` if renamed).
5. Test account creation for every configured role, role changes, deactivation, reactivation and password resets. Verify the last active Super-admin cannot be deactivated or demoted. Test that Student/Parent/Administrator accounts receive HTTP 403.
6. **Placeholder record reassignment is deliberately not automatic**: identify the actual placeholder user ID and target account first, then back up and update `import_batches.uploaded_by` and `audit_log.user_id` only for rows proven to belong to that placeholder. Do not reattribute historical actions to a different person without confirmation. Check other tables referencing `users` before retiring the placeholder.
7. Coordinate with the authentication teammate: this package updates login and auth checks to reject deactivated accounts. It requires the SQL migration before any login.
8. User deletion is intentionally omitted; deactivation preserves audit history and prevents accidental deletion of the last active Super-admin.

Live database/browser tests were not possible in the build environment. Existing application features need regression testing.
