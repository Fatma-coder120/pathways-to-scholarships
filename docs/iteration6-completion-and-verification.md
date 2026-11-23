# Iterations 3–6 completion and verification

## Changes in this package
- Added public `scholarship_facts.php`, with database-driven summary cards and Chart.js charts.
- Added `admin/dashboard.php`, with active/archived/expired/stale counts, coverage charts and report shortcuts.
- Added shared dashboard query and view components in `includes/dashboard_data.php` and `includes/dashboard_view.php`.
- Added links to the public facts page and admin dashboard in the shared navigation.
- Updated importer to recognize `LastName_FirstName.csv` or `.xlsx` and save `LastName, FirstName` as contributor. Other filename stems remain unchanged to avoid losing provenance.

## Local verification steps
1. Back up your existing XAMPP project folder and MySQL database before replacing files.
2. Copy this project into XAMPP `htdocs` and preserve your working database configuration in `config/config.php`.
3. Install PHP dependencies with `composer install` from the project directory if `vendor/` is absent.
4. Open `/scholarship_facts.php` and `/admin/dashboard.php`. Confirm the totals match direct SQL queries on `scholarships`.
5. Check that charts show current data and gracefully handle empty datasets. Chart.js is loaded from a CDN, so the browser needs network access.
6. Test all existing import, validation, commit, rollback, management, search, and export pages with your database. Test rollback on a disposable batch, not production records.
7. Confirm per-student scholarship totals and the additional Iteration 6 contributions. Use `SELECT contributing_student, COUNT(*) AS scholarships FROM scholarships GROUP BY contributing_student ORDER BY contributing_student;` and review import history for successfully committed batches.
8. Use `tests/fixtures/01_clean_baseline.csv`, `02_missing_urls_duplicates.csv`, and `03_cleaning_states_regional.csv` to verify statuses and reasons. Check the included `docs/iteration3-testing-report.md` for existing test evidence.
9. Validate that the imported Data Science files have been committed and that you can export the full and filtered datasets with the expected template columns.

## Limitations / pending evidence
- This ZIP does not contain a MySQL database dump or the original Data Science class files. Actual scholarship totals, committed imports, and the requirement for 20 + 20 scholarships per student cannot be verified from this package alone.
- Existing `includes/auth.php` remains a development stub; real login, role enforcement and role-based navigation are Iteration 7 tasks, not completed by this update.
- PHP syntax checks passed. Browser, database and JavaScript behavior must still be tested in XAMPP.
