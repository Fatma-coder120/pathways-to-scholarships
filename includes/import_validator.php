<?php
declare(strict_types=1);

/**
 * Pathways to Scholarships
 * Scholarship Import Validator
 *
 * Responsibilities:
 * - Clean text and whitespace
 * - Parse scholarship award amounts
 * - Normalize official URLs
 * - Detect duplicate URLs
 * - Validate scholarship records
 * - Classify Ready, Warning, Duplicate, Error
 *
 * Template header mapping is handled separately
 * by includes/import_template.php.
 */

/**
 * Clean imported text.
 * Removes extra whitespace and non-breaking spaces.
 */
function cleanImportText(mixed $value): string
{
    $text = trim((string) ($value ?? ''));

    $text = str_replace(
        ["\xC2\xA0", "\xE2\x80\xAF"],
        ' ',
        $text
    );

    return trim(
        preg_replace('/\s+/u', ' ', $text) ?? $text
    );
}

/**
 * Convert award amounts into numeric values.
 *
 * Examples:
 * "$2,500"   -> 2500.00
 * "USD 1000" -> 1000.00
 * "500"      -> 500.00
 *
 * Invalid amounts return null.
 */
function parseImportAmount(mixed $value): ?float
{
    $text = cleanImportText($value);

    if ($text === '') {
        return null;
    }

    $text = str_ireplace(
        ['USD', '$', ',', ' '],
        '',
        $text
    );

    if (!is_numeric($text)) {
        return null;
    }

    $amount = (float) $text;

    if (!is_finite($amount) || $amount < 0) {
        return null;
    }

    return $amount;
}

/**
 * Normalize official scholarship URLs.
 *
 * - Lowercase scheme and hostname
 * - Remove URL fragment
 * - Remove trailing slash
 * - Remove common tracking parameters
 * - Preserve meaningful query parameters
 */
function normalizeImportUrl(string $url): string
{
    $url = cleanImportText($url);

    if ($url === '') {
        return '';
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $parts = parse_url($url);

    if (
        !is_array($parts) ||
        empty($parts['scheme']) ||
        empty($parts['host'])
    ) {
        return '';
    }

    $scheme = strtolower($parts['scheme']);

    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }

    $host = strtolower($parts['host']);

    $port = isset($parts['port'])
        ? ':' . $parts['port']
        : '';

    $path = $parts['path'] ?? '/';
    $path = rtrim($path, '/') ?: '/';

    $query = '';

    if (!empty($parts['query'])) {
        parse_str($parts['query'], $parameters);

        foreach (array_keys($parameters) as $key) {
            $lowerKey = strtolower((string) $key);

            if (
                str_starts_with($lowerKey, 'utm_') ||
                in_array(
                    $lowerKey,
                    ['fbclid', 'gclid', 'msclkid'],
                    true
                )
            ) {
                unset($parameters[$key]);
            }
        }

        if ($parameters !== []) {
            ksort($parameters);

            $query = '?' . http_build_query(
                $parameters,
                '',
                '&',
                PHP_QUERY_RFC3986
            );
        }
    }

    return $scheme . '://' . $host
        . $port . $path . $query;
}

/**
 * Validate a YYYY-MM-DD date.
 */
function isValidImportDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $value
    );

    return $date !== false
        && $date->format('Y-m-d') === $value;
}

/**
 * Normalize Yes/No/Unknown fields.
 */
function normalizeImportYesNo(mixed $value): ?string
{
    $value = strtolower(cleanImportText($value));

    return match ($value) {
        'yes', 'y', 'true', '1' => 'Yes',
        'no', 'n', 'false', '0' => 'No',
        'unknown', 'not sure', 'not known',
        'n/a', 'na', '' => 'Unknown',
        default => null
    };
}

/**
 * Parse eligible grade levels.
 *
 * Examples:
 * "9-12"   -> [9,10,11,12]
 * "9, 10"  -> [9,10]
 * "12"     -> [12]
 *
 * Invalid values return an empty array.
 */
function parseImportGrades(mixed $value): array
{
    $text = cleanImportText($value);

    if ($text === '') {
        return [];
    }

    $grades = [];

    $parts = preg_split(
        '/[,;]+/',
        $text
    );

    foreach ($parts as $part) {
        $part = trim($part);

        if (preg_match('/^(\d{1,2})\s*-\s*(\d{1,2})$/', $part, $matches)) {
            $start = (int) $matches[1];
            $end = (int) $matches[2];

            if (
                $start < 6 ||
                $end > 12 ||
                $start > $end
            ) {
                return [];
            }

            foreach (range($start, $end) as $grade) {
                $grades[] = $grade;
            }

        } elseif (ctype_digit($part)) {
            $grade = (int) $part;

            if ($grade < 6 || $grade > 12) {
                return [];
            }

            $grades[] = $grade;

        } else {
            return [];
        }
    }

    $grades = array_values(array_unique($grades));

    sort($grades);

    return $grades;
}

/**
 * Validate one scholarship record.
 *
 * $knownUrls:
 * Normalized URLs already found in the database
 * or current uploaded CSV.
 *
 * $stateLookup:
 * Lowercase state names and abbreviations
 * mapped to their database state IDs.
 */
function validateScholarshipRow(
    array $row,
    array $knownUrls = [],
    array $stateLookup = []
): array {

    $errors = [];
    $warnings = [];
    $clean = [];

    // 1. Clean text values.
    foreach ($row as $key => $value) {
        $clean[$key] = is_scalar($value) || $value === null
            ? cleanImportText($value)
            : '';
    }

    // 2. Validate scholarship name.
    $name = $clean['scholarship_name'] ?? '';

    if ($name === '') {
        $errors[] = 'Scholarship name is required.';
    } elseif (mb_strlen($name) > 255) {
        $errors[] = 'Scholarship name exceeds 255 characters.';
    }

    // 3. Validate official URL.
    $url = $clean['official_url'] ?? '';

    $normalizedUrl = normalizeImportUrl($url);

    if ($url === '') {
        $errors[] = 'Official URL is required.';
    } elseif ($normalizedUrl === '') {
        $errors[] = 'Official URL is invalid.';
    }

    if (strlen($url) > 500) {
        $errors[] = 'Official URL exceeds 500 characters.';
    }

    $clean['normalized_url'] = $normalizedUrl;

    // 4. Detect duplicate URLs.
    $duplicate = false;

    if ($normalizedUrl !== '') {
        $duplicate = in_array(
            $normalizedUrl,
            $knownUrls,
            true
        );
    }

    // 5. Support template award amount field.
    if (
        isset($clean['award_amount']) &&
        $clean['award_amount'] !== '' &&
        !isset($clean['award_min']) &&
        !isset($clean['award_max'])
    ) {
        $amountText = $clean['award_amount'];

        $singleAmount = parseImportAmount($amountText);

        if ($singleAmount !== null) {
            $clean['award_min'] = $singleAmount;
            $clean['award_max'] = $singleAmount;
        } else {
            $errors[] =
                'Award amount must be numeric or a supported currency format.';
        }
    }

    // 6. Validate minimum and maximum awards.
    foreach (['award_min', 'award_max'] as $field) {
        $original = $clean[$field] ?? '';

        if ($original === '' || $original === null) {
            $clean[$field] = null;
            continue;
        }

        $parsed = parseImportAmount($original);

        if ($parsed === null) {
            $errors[] = "$field must be a valid amount.";
            $clean[$field] = null;
        } else {
            $clean[$field] = $parsed;
        }
    }

    if (
        $clean['award_min'] !== null &&
        $clean['award_max'] !== null &&
        $clean['award_min'] > $clean['award_max']
    ) {
        $errors[] =
            'Minimum award exceeds maximum award.';
    }

    // 7. Validate date fields.
    foreach (
        [
            'application_open_date',
            'application_deadline',
            'verification_date'
        ] as $field
    ) {
        $value = $clean[$field] ?? '';

        if (
            $value !== '' &&
            !isValidImportDate($value)
        ) {
            $errors[] =
                "$field must use YYYY-MM-DD format.";
        }
    }

    // 8. Normalize Yes/No/Unknown fields.
    $yesNoFields = [
        'renewable',
        'financial_need_required',
        'essay_required',
        'recommendation_required',
        'transcript_required',
        'community_service_required',
        'leadership_required'
    ];

    foreach ($yesNoFields as $field) {
        if (!array_key_exists($field, $clean)) {
            continue;
        }

        $normalized = normalizeImportYesNo(
            $clean[$field]
        );

        if ($normalized === null) {
            $warnings[] =
                "$field contains an unrecognized value.";
        } else {
            $clean[$field] = $normalized;
        }
    }

    // 9. Validate eligible grade levels.
    if (
        isset($clean['eligible_grade_levels']) &&
        $clean['eligible_grade_levels'] !== ''
    ) {
        $grades = parseImportGrades(
            $clean['eligible_grade_levels']
        );

        if ($grades === []) {
            $errors[] =
                'Eligible grade levels must be between 6 and 12.';
        } else {
            $clean['parsed_grade_levels'] = $grades;
        }
    }

    // 10. Normalize state names.
    $state = $clean['state'] ?? '';

    if ($state !== '' && $stateLookup !== []) {
        $stateKey = strtolower($state);

        if (isset($stateLookup[$stateKey])) {
            $clean['state_id'] =
                (int) $stateLookup[$stateKey];
        } else {
            $warnings[] =
                'State name or abbreviation requires review.';
        }
    }

    // 11. Check scholarship scope.
    $scope = strtolower(
        $clean['scope'] ?? ''
    );

    if ($scope === 'national') {
        $clean['scope'] = 'national';

    } elseif (
        in_array(
            $scope,
            ['state/local', 'state', 'local'],
            true
        )
    ) {
        $clean['scope'] = 'state/local';

    } elseif ($scope !== '') {
        $warnings[] =
            'Regional or unknown scope requires review.';
    }

    // 12. Identify regional residency restrictions.
    $residency = strtolower(
        $clean['residency_requirement'] ?? ''
    );

    if (
        preg_match(
            '/\b(county|counties|region|regional|district)\b/',
            $residency
        )
    ) {
        $warnings[] =
            'Regional eligibility requires review.';
    }

    // 13. Assign validation status.
    if ($errors !== []) {
        $status = 'Error';

    } elseif ($duplicate) {
        $status = 'Duplicate';
        $warnings[] =
            'Duplicate official URL detected.';

    } elseif ($warnings !== []) {
        $status = 'Warning';

    } else {
        $status = 'Ready';
    }

    return [
        'status' => $status,
        'clean_data' => $clean,
        'errors' => $errors,
        'warnings' => $warnings,
        'message' => implode(
            ' ',
            array_merge($errors, $warnings)
        )
    ];
}
