<?php
declare(strict_types=1);

/**
 * Pathways to Scholarships
 * CSV Upload and Validation
 *
 * Local development version.
 *
 * Features:
 * - CSV file upload
 * - Data Science template header mapping
 * - CSRF protection
 * - File type and size validation
 * - Scholarship data validation
 * - Duplicate URL detection
 * - State lookup
 * - Database staging
 * - Validation report redirect
 */

$config = require __DIR__ . '/../config/config.php';

$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';

// Restrict development access to localhost.
if (
    empty($config['dev_mode']) ||
    !in_array($clientIp, ['127.0.0.1', '::1'], true)
) {
    http_response_code(403);
    exit('Access denied.');
}

// Load required application files.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/import_validator.php';
require_once __DIR__ . '/../includes/import_template.php';
require_once __DIR__ . '/../includes/auth.php';

start_app_session();

// Development authentication stub.
require_role(['administrator', 'super-admin']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $handle = false;

    try {

        // 1. Validate CSRF token.
        if (
            !csrf_token_is_valid(
                $_POST['csrf_token'] ?? null
            )
        ) {
            throw new RuntimeException(
                'Invalid security token. Refresh and try again.'
            );
        }

        // 2. Check uploaded file.
        $file = $_FILES['scholarship_file'] ?? null;

        if (
            !is_array($file) ||
            $file['error'] !== UPLOAD_ERR_OK
        ) {
            throw new RuntimeException(
                'Please select a valid CSV file.'
            );
        }

        // Maximum size: 2 MB.
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new RuntimeException(
                'Maximum file size is 2 MB.'
            );
        }

        if ($file['size'] <= 0) {
            throw new RuntimeException(
                'The uploaded file is empty.'
            );
        }

        // 3. Check extension.
        $extension = strtolower(
            pathinfo(
                $file['name'],
                PATHINFO_EXTENSION
            )
        );

        if ($extension !== 'csv') {
            throw new RuntimeException(
                'Only CSV files are currently supported.'
            );
        }

        // 4. Verify uploaded file.
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException(
                'Invalid uploaded file.'
            );
        }

        // 5. Check MIME type.
        $mime = (new finfo(FILEINFO_MIME_TYPE))
            ->file($file['tmp_name']);

        $allowedMimeTypes = [
            'text/plain',
            'text/csv',
            'application/csv',
            'application/vnd.ms-excel'
        ];

        if (!in_array($mime, $allowedMimeTypes, true)) {
            throw new RuntimeException(
                'Invalid CSV file format.'
            );
        }

        // 6. Open CSV.
        $handle = fopen(
            $file['tmp_name'],
            'rb'
        );

        if ($handle === false) {
            throw new RuntimeException(
                'Unable to read uploaded CSV.'
            );
        }

        // 7. Read CSV headers.
        $headers = fgetcsv(
            $handle,
            0,
            ',',
            '"',
            ''
        );

        if (!$headers) {
            throw new RuntimeException(
                'CSV file has no header row.'
            );
        }

        // Normalize column headings.
        $headers = array_map(
            function ($header) {
                return normalizeTemplateHeader(
                    (string) $header
                );
            },
            $headers
        );

        // 8. Validate template headers.
        $headerErrors = validateTemplateHeaders(
            $headers
        );

        if ($headerErrors !== []) {
            throw new RuntimeException(
                implode(' ', $headerErrors)
            );
        }

        // 9. Check duplicate header names.
        if (
            count($headers) !==
            count(array_unique($headers))
        ) {
            throw new RuntimeException(
                'Duplicate CSV column headers detected.'
            );
        }

        // 10. Load existing scholarship URLs.
        $knownUrls = [];

        $existing = $pdo->query(
            "SELECT normalized_url
             FROM scholarships"
        );

        foreach (
            $existing->fetchAll(PDO::FETCH_COLUMN)
            as $url
        ) {
            $normalized = normalizeImportUrl(
                (string) $url
            );

            if ($normalized !== '') {
                $knownUrls[$normalized] = true;
            }
        }

        // 11. Load state reference data.
        $stateLookup = [];

        $states = $pdo->query(
            "SELECT state_id, name, abbreviation
             FROM states"
        );

        foreach (
            $states->fetchAll(PDO::FETCH_ASSOC)
            as $state
        ) {

            $stateId = (int) $state['state_id'];

            $stateLookup[
                strtolower($state['name'])
            ] = $stateId;

            $stateLookup[
                strtolower($state['abbreviation'])
            ] = $stateId;
        }

        // 12. Prepare validation results.
        $validated = [];

        $counts = [
            'Ready' => 0,
            'Warning' => 0,
            'Duplicate' => 0,
            'Error' => 0
        ];

        $rowNumber = 1;

        // 13. Process every CSV row.
        while (
            ($values = fgetcsv(
                $handle,
                0,
                ',',
                '"',
                ''
            )) !== false
        ) {

            $rowNumber++;

            // Skip blank lines.
            if (
                count($values) === 1 &&
                cleanImportText($values[0]) === ''
            ) {
                continue;
            }

            // Limit records per upload.
            if (count($validated) >= 500) {
                throw new RuntimeException(
                    'Maximum 500 scholarship rows per upload.'
                );
            }

            // 14. Validate column count.
            if (
                count($values) !== count($headers)
            ) {

                $result = [
                    'status' => 'Error',
                    'clean_data' => [
                        'values' => $values
                    ],
                    'message' =>
                        'CSV column count does not match headers.'
                ];

            } else {

                // Combine column headings with values.
                $row = array_combine(
                    $headers,
                    $values
                );

                // Map official template fields to PHP names.
                $row = mapScholarshipRow($row);

                // 15. Validate scholarship.
                $result = validateScholarshipRow(
                    $row,
                    array_keys($knownUrls),
                    $stateLookup
                );

                // 16. Track URLs for duplicate detection.
                $normalizedUrl =
                    $result['clean_data']['normalized_url']
                    ?? '';

                if ($normalizedUrl !== '') {
                    $knownUrls[$normalizedUrl] = true;
                }
            }

            // Update status counts.
            $status = $result['status'];

            $counts[$status]++;

            // Save validated row in memory.
            $validated[] = [
                'row_number' => $rowNumber,
                'data' => $result['clean_data'],
                'status' => $status,
                'message' => $result['message']
            ];
        }

        fclose($handle);
        $handle = false;

        // 17. Reject files without scholarship records.
        if (empty($validated)) {
            throw new RuntimeException(
                'CSV contains no scholarship records.'
            );
        }

        // 18. Start database transaction.
        $pdo->beginTransaction();

        // 19. Create import batch.
        $stmt = $pdo->prepare(
            "INSERT INTO import_batches
            (
                file_name,
                total_rows,
                ready_rows,
                warning_rows,
                duplicate_rows,
                error_rows,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, 'validated')"
        );

        $stmt->execute([
            basename($file['name']),
            count($validated),
            $counts['Ready'],
            $counts['Warning'],
            $counts['Duplicate'],
            $counts['Error']
        ]);

        $batchId = (int) $pdo->lastInsertId();

        // 20. Prepare staging insert.
        $stmt = $pdo->prepare(
            "INSERT INTO import_staging_rows
            (
                batch_id,
                row_number,
                raw_data,
                row_status,
                error_message
            )
            VALUES (?, ?, ?, ?, ?)"
        );

        // 21. Store every validated row.
        foreach ($validated as $record) {

            $json = json_encode(
                $record['data'],
                JSON_THROW_ON_ERROR |
                JSON_INVALID_UTF8_SUBSTITUTE
            );

            $stmt->execute([
                $batchId,
                $record['row_number'],
                $json,
                $record['status'],
                $record['message']
            ]);
        }

        // 22. Commit database transaction.
        $pdo->commit();

        // 23. Redirect to validation report.
        header(
            'Location: validation_report.php?batch_id=' .
            $batchId,
            true,
            303
        );

        exit;

    } catch (Throwable $e) {

        // Close file if necessary.
        if ($handle !== false) {
            fclose($handle);
        }

        // Roll back incomplete database changes.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        $error = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to process the uploaded file.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Upload Scholarships</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary">
    <div class="container">

        <span class="navbar-brand">
            Pathways to Scholarships
        </span>

    </div>
</nav>

<main class="container my-5">

    <h1>Upload Scholarships</h1>

    <p class="text-muted">
        Upload a CSV file containing scholarship records.
        The system will validate the data before importing.
    </p>

    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <?= h($error) ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <div class="card-body">

            <form
                method="post"
                enctype="multipart/form-data"
            >

                <?= csrf_field() ?>

                <div class="mb-3">

                    <label
                        for="scholarship_file"
                        class="form-label"
                    >
                        Select Scholarship CSV File
                    </label>

                    <input
                        type="file"
                        id="scholarship_file"
                        name="scholarship_file"
                        accept=".csv"
                        class="form-control"
                        required
                    >

                    <div class="form-text">
                        Maximum file size: 2 MB.
                        CSV format only.
                    </div>

                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Upload and Validate
                </button>

            </form>

        </div>

    </div>

    <div class="alert alert-info mt-4">

        <strong>Note:</strong>
        Uploaded scholarships are stored in the
        validation staging area first.

        No records are automatically added to the
        live scholarships database.

    </div>

</main>

</body>
</html>
