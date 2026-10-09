# Iteration 2 Shared PHP Includes and Security Helpers

This guide explains how to configure and test the shared PHP files in XAMPP. These files provide a common starting point for pages; the database schema and real login are separate tasks. The role check is intentionally a stub until Iteration 7.

## Files added

- `config/config.sample.php`: safe example settings tracked by Git. Copy it to `config/config.php` on each computer and edit the local values.
- `includes/bootstrap.php`: loads local settings and shared helper files, then starts the PHP session before output.
- `includes/database.php`: creates and reuses a PDO connection to MySQL.
- `includes/security.php`: provides HTML output escaping and CSRF token creation/checking.
- `includes/auth.php`: provides the Iteration 2 `require_role()` and `current_user_id()` stubs.
- `includes/header.php`, `navigation.php`, `development_banner.php`, and `footer.php`: reusable page layout pieces.

## Set up the local MySQL connection in XAMPP

1. Open the XAMPP Control Panel. Start **Apache** and **MySQL**.
2. Open `http://localhost/phpmyadmin`.
3. Select **New**, create a database named `scholarships`, and choose the `utf8mb4_unicode_ci` collation.
4. In PowerShell, move to the Git repository root (the folder containing `.git`). In this repository, the PHP project files are inside `pathways-to-scholarships-main`. Copy the sample settings file:

   ```powershell
   Copy-Item .\pathways-to-scholarships-main\config\config.sample.php .\pathways-to-scholarships-main\config\config.php
   ```

5. Open `pathways-to-scholarships-main/config/config.php` in your editor. Set the database host, port, database name, username, and password for your own XAMPP setup. XAMPP commonly uses `root` with a blank password locally, but use the password configured on your computer.
6. Set `app_base_url` to the URL path that comes before the project files. For the folder path shown in your screenshot, the browser address is `http://localhost/scholarships/pathways-to-scholarships/pathways-to-scholarships-main/`; use `/scholarships/pathways-to-scholarships/pathways-to-scholarships-main`. The exact value depends on where each teammate put the project under `htdocs`. Do not include the domain or a trailing slash. The exact value depends on where each teammate put the project under `htdocs`.
7. Keep `config/config.php` on your computer only. The repository's `.gitignore` is set to exclude it. Commit `config/config.sample.php`, never the local file.

> The current repository has a `sql/seed_data.sql` file but does not yet have the database schema script. Do not import the seed file until the schema is available and the table/column names have been checked against it. MySQL must be running and the `scholarships` database must exist before testing PDO.

## Test the connection

Create a temporary file named `test-db.php` inside the `pathways-to-scholarships-main` project folder with this content:

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';

try {
    get_pdo()->query('SELECT 1');
    echo 'Database connection succeeded.';
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo 'Database connection failed. Check config/config.php and the XAMPP MySQL service.';
}
```

Visit the test file under the project URL. For the folder path shown in your screenshot, use `http://localhost/scholarships/pathways-to-scholarships/pathways-to-scholarships-main/test-db.php`. Your exact URL may differ if the local folder names differ. If it reports success, PHP reached MySQL. Delete `test-db.php` after testing so it is not part of the application.

## Use the shared layout in a page

Every page should load `bootstrap.php` before sending HTML. The order below starts the session first, then renders the shared layout:

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navigation.php';
require __DIR__ . '/includes/development_banner.php';
?>
<main class="container py-4">
    <h1>Home</h1>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
```

For a PHP page inside `admin/`, use `dirname(__DIR__) . '/includes/bootstrap.php'` to reach the shared files. The navigation links use the configured `app_base_url`, so set that value correctly for the local folder path.

## Use the security helpers

Escape user-supplied text whenever it is written into HTML:

```php
<p><?= h($scholarshipName) ?></p>
```

For every form that changes data, include the CSRF token and reject a missing or invalid token before processing the submission. Check the request before rendering page output:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && !csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid form token. Reload the page and try again.');
}
```

Inside the form, add:

```php
<?= csrf_field() ?>
```

Use PDO prepared statements for database values. `h()` protects HTML output; it does not protect SQL queries.

## Understand the Iteration 2 authentication stubs

At the top of an admin page, keep the future role check in place:

```php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_role(['administrator']);
```

For Iteration 2, `require_role()` deliberately allows the request through because real authentication is planned for Iteration 7. The development banner makes this temporary state visible. Keep the site local; do not publish unprotected admin pages. `current_user_id()` reads the placeholder ID from `config/config.php`. When the schema and seed data are finalized, make sure that ID matches the development user row created by the seed script.

## Checks before committing

Run PHP syntax checks from the Git repository root in PowerShell:

```powershell
Get-ChildItem .\pathways-to-scholarships-main\includes -Filter *.php | ForEach-Object { php -l $_.FullName }
php -l .\pathways-to-scholarships-main\config\config.sample.php
```

Then check that the real config file is ignored:

```powershell
git check-ignore -v .\pathways-to-scholarships-main\config\config.php
git status --short
```

The sample config should appear in Git changes; `pathways-to-scholarships-main/config/config.php` should not. Ask a teammate to review the shared layout and helper usage before merging the branch.
