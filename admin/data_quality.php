<?php
declare(strict_types=1);

require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require __DIR__ . '/../includes/auth.php';

start_app_session();
require_role(['Administrator', 'Super-admin']);

// Verification becomes stale after 365 days.
$staleDays = 365;

$issueTypes = [
    'expired'   => 'Expired deadlines',
    'stale'     => 'Stale or missing verification',
    'missing'   => 'Missing key fields',
    'duplicate' => 'Possible duplicates',
];

$type = (string)($_GET['type'] ?? 'expired');

if (!array_key_exists($type, $issueTypes)) {
    $type = 'expired';
}

// Exclude archived scholarships.
$base = "s.status <> 'archived'";

// Data quality conditions.
$checks = [
    'expired' => "
        s.application_deadline < CURRENT_DATE()
        AND COALESCE(s.rolling_deadline, 0) = 0
    ",

    'stale' => "
        (
            s.verification_date IS NULL
            OR s.verification_date <
                DATE_SUB(CURRENT_DATE(), INTERVAL {$staleDays} DAY)
        )
    ",

    'missing' => "
        (
            NULLIF(TRIM(s.scholarship_name), '') IS NULL
            OR NULLIF(TRIM(s.official_url), '') IS NULL
            OR NULLIF(TRIM(s.scope), '') IS NULL

            OR (
                s.scope = 'national'
                AND s.national_theme_id IS NULL
            )

            OR (
                s.scope = 'state/local'
                AND s.state_id IS NULL
            )

            OR (
                s.application_deadline IS NULL
                AND COALESCE(s.rolling_deadline, 0) = 0
            )

            OR NULLIF(
                TRIM(s.eligibility_requirements), ''
            ) IS NULL
        )
    ",

    'duplicate' => "
        EXISTS (
            SELECT 1
            FROM scholarships d
            WHERE d.scholarship_id <> s.scholarship_id
            AND d.status <> 'archived'
            AND LOWER(TRIM(d.scholarship_name)) =
                LOWER(TRIM(s.scholarship_name))
        )
    ",
];

$counts = [];
$rows = [];
$error = null;

try {

    // Count scholarships in each category.
    foreach ($checks as $key => $condition) {

        $sql = "
            SELECT COUNT(*)
            FROM scholarships s
            WHERE $base
            AND ($condition)
        ";

        $counts[$key] = (int)$pdo
            ->query($sql)
            ->fetchColumn();
    }

    // Get records for the selected category.
    $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            s.application_deadline,
            s.rolling_deadline,
            s.verification_date,
            s.scope,
            s.state_id,
            s.national_theme_id,
            s.official_url,
            s.eligibility_requirements,
            st.name AS state_name,
            nt.theme_name

        FROM scholarships s

        LEFT JOIN states st
            ON st.state_id = s.state_id

        LEFT JOIN national_themes nt
            ON nt.national_theme_id = s.national_theme_id

        WHERE $base
        AND ({$checks[$type]})

        ORDER BY s.scholarship_id DESC

        LIMIT 500
    ";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    // Identify the exact missing fields for each record.
    foreach ($rows as &$row) {

        $missingFields = [];

        if (trim((string)$row['scholarship_name']) === '') {
            $missingFields[] = 'Scholarship name';
        }

        if (trim((string)$row['official_url']) === '') {
            $missingFields[] = 'Official URL';
        }

        if (trim((string)$row['scope']) === '') {
            $missingFields[] = 'Scope';
        }

        if (
            $row['scope'] === 'national'
            && $row['national_theme_id'] === null
        ) {
            $missingFields[] = 'National theme';
        }

        if (
            $row['scope'] === 'state/local'
            && $row['state_id'] === null
        ) {
            $missingFields[] = 'State';
        }

        if (
            $row['application_deadline'] === null
            && (int)$row['rolling_deadline'] === 0
        ) {
            $missingFields[] = 'Application deadline';
        }

        if (
            trim((string)$row['eligibility_requirements']) === ''
        ) {
            $missingFields[] = 'Eligibility requirements';
        }

        $row['missing_fields'] = implode(', ', $missingFields);
    }

    unset($row);

} catch (Throwable $e) {

    error_log(
        'Data quality dashboard: ' . $e->getMessage()
    );

    $error = 'Could not load the data quality report. Check the PHP error log.';
}
?>

<?php require __DIR__ . '/../includes/header.php'; require __DIR__ . '/../includes/nav.php'; ?>





<main class="container py-4">

    <h1>Data Quality Dashboard</h1>

    <p class="text-muted">
        Checks active scholarships only.
        Verification is considered stale after
        <?= (int)$staleDays ?> days.
        Duplicate names are potential matches
        that require manual review.
    </p>

    <?php if ($error): ?>

        <div class="alert alert-danger">
            <?= h($error) ?>
        </div>

    <?php else: ?>

        <!-- Summary Cards -->

        <div class="row g-3 mb-4">

            <?php foreach ($issueTypes as $key => $label): ?>

                <div class="col-6 col-lg-3">

                    <a
                        class="text-decoration-none"
                        href="?type=<?= h($key) ?>"
                    >

                        <div class="card h-100 <?= $key === $type ? 'border-primary border-2' : '' ?>">

                            <div class="card-body">

                                <div class="text-muted small">
                                    <?= h($label) ?>
                                </div>

                                <div class="fs-2 fw-bold text-dark">
                                    <?= (int)$counts[$key] ?>
                                </div>

                            </div>

                        </div>

                    </a>

                </div>

            <?php endforeach; ?>

        </div>

        <!-- Selected Category -->

        <h2 class="h4">
            <?= h($issueTypes[$type]) ?>
        </h2>

        <p class="small text-muted">
            Showing up to 500 matching records.
            Counts above include all matching records.
            A scholarship may appear in more than one category.
        </p>

        <!-- Results Table -->

        <div class="table-responsive">

            <table class="table table-striped table-bordered align-middle">

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Scholarship</th>
                        <th>Deadline</th>
                        <th>Verified</th>
                        <th>Scope</th>
                        <th>State / Theme</th>
                        <th>Missing Fields</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($rows as $row): ?>

                        <tr>

                            <td>
                                <?= (int)$row['scholarship_id'] ?>
                            </td>

                            <td>
                                <?= h($row['scholarship_name']) ?>
                            </td>

                            <td>
                                <?= h(
                                    $row['application_deadline']
                                    ?? 'Not provided'
                                ) ?>

                                <?php if ((int)$row['rolling_deadline']): ?>
                                    <span class="badge bg-info text-dark">
                                        Rolling
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= h(
                                    $row['verification_date']
                                    ?? 'Not verified'
                                ) ?>
                            </td>

                            <td>
                                <?= h(
                                    $row['scope']
                                    ?? 'Not provided'
                                ) ?>
                            </td>

                            <td>
                                <?= h(
                                    $row['state_name']
                                    ?: (
                                        $row['theme_name']
                                        ?: 'Not provided'
                                    )
                                ) ?>
                            </td>

                            <!-- Missing Fields Column -->

                            <td>

                                <?php if ($type === 'missing'): ?>

                                    <?php if ($row['missing_fields'] !== ''): ?>

                                        <span class="text-danger">
                                            <?= h($row['missing_fields']) ?>
                                        </span>

                                    <?php else: ?>

                                        <span class="text-success">
                                            None
                                        </span>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <span class="text-muted">—</span>

                                <?php endif; ?>

                            </td>

                            <!-- Actions -->

                            <td>

                                <a
                                    href="scholarship_view.php?id=<?= (int)$row['scholarship_id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                >
                                    View
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$rows): ?>

                        <tr>

                            <td
                                colspan="8"
                                class="text-center text-muted"
                            >
                                No matching issues found.
                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
