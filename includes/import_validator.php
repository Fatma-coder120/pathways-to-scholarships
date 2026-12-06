<?php
declare(strict_types=1);

function import_clean_text(mixed $value): string {
    $value = str_replace("\xC2\xA0", ' ', (string)$value);
    return trim((string)preg_replace('/\s+/u', ' ', $value));
}
function import_key(string $key): string {
    return strtolower((string)preg_replace('/[^a-z0-9]+/', '', strtolower($key)));
}
function import_get(array $row, string ...$names): string {
    $indexed = [];
    foreach ($row as $k => $v) {
        if (is_array($v)) continue;
        $indexed[import_key((string)$k)] = import_clean_text($v);
    }
    foreach ($names as $name) if (array_key_exists(import_key($name), $indexed)) return $indexed[import_key($name)];
    return '';
}
function import_extract_url(string $value): ?string {
    // Accept http(s), www.example.com, and example.com/path. Save a full URL
    // for downstream consumers while retaining the scheme-free normalized key.
    $value = trim($value);
    if ($value === '') return null;
    if (!preg_match('~(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,63}(?::[0-9]{2,5})?(?:/[^\s<>]*)?~i', $value, $m)) return null;
    $candidate = rtrim($m[0], '.,;)]}');
    if (!preg_match('~^https?://~i', $candidate)) $candidate = 'https://' . $candidate;
    $parts = parse_url($candidate);
    if (!$parts || empty($parts['host']) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) return null;
    return filter_var($candidate, FILTER_VALIDATE_URL) ? $candidate : null;
}

function import_url(string $url): ?string {
    $url = import_extract_url($url) ?? '';
    if ($url === '') return null;
    $p = parse_url($url);
    if (!$p || empty($p['host']) || !in_array(strtolower($p['scheme']), ['http','https'], true)) return null;
    $host = strtolower($p['host']);
    $path = rtrim($p['path'] ?? '', '/');
    $query = [];
    if (!empty($p['query'])) {
        parse_str($p['query'], $query);
        foreach (array_keys($query) as $k) if (preg_match('/^(utm_|fbclid$|gclid$)/i', (string)$k)) unset($query[$k]);
        ksort($query);
    }
    return $host . $path . ($query ? '?' . http_build_query($query) : '');
}
function import_money(string $value): ?float {
    if ($value === '') return null;
    $clean = preg_replace('/[,$\s]/', '', $value);
    if (!preg_match('/^\$?\d+(?:\.\d{1,2})?$/', $clean)) return null;
    return (float)ltrim($clean, '$');
}
function import_date(string $value): ?string {
    if ($value === '') return null;
    // Excel CSV exports commonly append midnight to otherwise valid dates.
    if (preg_match('/^(\d{4}-\d{2}-\d{2})[ T]00:00:00(?:\.0+)?$/', $value, $m)) $value = $m[1];
    foreach (['Y-m-d', 'm/d/Y', 'n/j/Y', 'm-d-Y', 'n-j-Y', 'M j, Y', 'F j, Y'] as $format) {
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $value);
        $issues = DateTimeImmutable::getLastErrors();
        if ($dt && (!$issues || ($issues['warning_count'] === 0 && $issues['error_count'] === 0))
            && $dt->format($format) === $value) return $dt->format('Y-m-d');
    }
    return null;
}
function import_grades(string $value): ?array {
    $value = trim($value);
    $value = str_replace(['–', '—', '−'], '-', $value);
    if (preg_match('/^both$/i', $value) || (preg_match('/\bmiddle\s*school\b/i', $value) && preg_match('/\bhigh\s*school\b/i', $value))) return range(6, 12);
    // Age ranges may include high-school students even when older applicants also qualify.
    // Map only the high-school overlap, not the full age range, and retain the
    // original restriction for matching/review.
    if (preg_match('/\b(?:ages?|aged)\s*(\d{1,2})\s*(?:-|to|through)\s*(\d{1,2})\b/i', $value, $ageMatch)) {
        $minAge = (int)$ageMatch[1];
        $maxAge = (int)$ageMatch[2];
        if ($minAge > $maxAge || $minAge > 19 || $maxAge < 13) return null;
        // Typical grade/age association is approximate; do not grant automatic eligibility.
        $grades = [];
        foreach ([9=>14, 10=>15, 11=>16, 12=>17] as $grade=>$typicalAge) {
            if ($typicalAge + 1 >= $minAge && $typicalAge <= $maxAge) $grades[] = $grade;
        }
        return $grades ?: null;
    }
    // Interpret common prose without treating calendar years or ages as grades.
    // Age-based eligibility does not map exactly to grades. Include all supported
    // school grades so the record can be staged, and flag for eligibility review.
    if (preg_match('/\b(?:students?|applicants?|youth)\s*(?:aged?|ages?)?\s*18\s*(?:or\s*younger|and\s*under|or\s*under|and\s*younger|\s*\+?\s*below)\b/i', $value)
        || preg_match('/\b(?:18\s*(?:or\s*younger|and\s*under|or\s*under)|under\s*19)\b/i', $value)) {
        return [6,7,8,9,10,11,12];
    }
    if (preg_match('/\b(?:high\s*school|hs)\b/i', $value)) {
        if (preg_match('/\b(?:seniors?|12th\s*graders?)\b/i', $value)) return [12];
        if (preg_match('/\b(?:juniors?|11th\s*graders?)\b/i', $value)) return [11];
        if (preg_match('/\b(?:sophomores?|10th\s*graders?)\b/i', $value)) return [10];
        if (preg_match('/\b(?:freshmen|freshman|9th\s*graders?)\b/i', $value)) return [9];
        return [9,10,11,12]; // General high-school eligibility, including HS/College.
    }
    if (preg_match('/^(?:all|all grades|grades 6-12)$/i', $value)) return [6,7,8,9,10,11,12];
    if (preg_match('/\bmiddle\s*school\b/i', $value) && !preg_match('/\bcollege\b/i', $value)) return [6,7,8];
    // Preserve the original CSV formats, and accept explanatory text after a grade range.
    // Only match valid grade numbers; do not accidentally parse years like 2027.
    if (preg_match('/(?<!\d)(?:grades?\s*)?(6|7|8|9|10|11|12)\s*(?:-|to|through)\s*(6|7|8|9|10|11|12)(?!\d)/i', $value, $m)) {
        $start = (int)$m[1]; $end = (int)$m[2];
        return $start <= $end ? range($start, $end) : null;
    }
    // Comma, slash, semicolon, and "and" separated grades, with optional prose suffix.
    $prefix = preg_split('/\s*\(|\s*;\s*[A-Za-z]/u', $value, 2)[0];
    $prefix = preg_replace('/\bgrades?\b|(?<=\d)(?:st|nd|rd|th)\b/i', '', $prefix);
    $parts = preg_split('/\s*[,;\/]\s*|\s+and\s+/i', trim($prefix));
    $found = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part === '') continue;
        if (!preg_match('/^(6|7|8|9|10|11|12)$/', $part)) return null;
        $found[(int)$part] = (int)$part;
    }
    if (!$found) return null;
    ksort($found);
    return array_values($found);
}
function import_residency_states(string $value, array $stateCodes): array {
    // Recognize explicitly listed state names/codes, not free-form eligibility prose.
    $found = [];
    $parts = preg_split('/\s*[,;\/|]\s*|\s+and\s+/i', $value);
    foreach ($parts as $part) {
        $part = strtolower(trim($part));
        if (isset($stateCodes[$part]) && $stateCodes[$part] !== 'US') $found[$stateCodes[$part]] = true;
    }
    return array_keys($found);
}
function import_yes_no(string $value): ?string {
    $v = strtolower(trim($value));
    $simple = match($v) {
        'y','yes','true','1' => 'Yes', 'n','no','false','0' => 'No',
        'u','unknown','', 'not posted', 'not specified', 'varies', 'n/a' => 'Unknown',
        default => null
    };
    if ($simple !== null) return $simple;
    // Preserve conditional details separately in Notes at commit time.
    if (preg_match('/^yes(?:\s*[(–—:-].*|\s+-\s+.*)$/iu', $value)) return 'Yes';
    if (preg_match('/^no(?:\s*[(–—:-].*|\s+-\s+.*)$/iu', $value)) return 'No';
    // A mention of a document or reference does not necessarily mean it is required.
    return 'Unknown';
}
function import_qualifier_notes(array $raw): string {
    $extra = [];
    foreach (['Award amount','Maximum potential value','Recommendation required',
              'Transcript/test score required','Application deadline','Application open date',
              'Verification date'] as $field) {
        $v = import_get($raw, $field);
        if ($v === '') continue;
        if (in_array($field, ['Award amount','Maximum potential value'], true)) {
            if (import_money($v) === null) $extra[] = $field . ': ' . $v;
        } elseif (in_array($field, ['Recommendation required','Transcript/test score required'], true)) {
            if (!in_array(strtolower($v), ['yes','no','unknown','y','n','u','true','false','1','0',''], true)) $extra[] = $field . ': ' . $v;
        } elseif ($field !== 'Application deadline' || !preg_match('/^rolling(?: deadline)?$/i', $v)) {
            if (import_date($v) === null) $extra[] = $field . ': ' . $v;
        }
    }
    $urlValue = import_get($raw, 'Official scholarship URL', 'official_url', 'url');
    $extracted = import_extract_url($urlValue);
    if ($extracted !== null && $extracted !== $urlValue) $extra[] = 'Original official URL field: ' . $urlValue;
    $region = import_get($raw, 'State/region', 'state');
    if ($region !== '' && !isset(['national'=>1, 'us'=>1][strtolower($region)])) $extra[] = 'Original state/region: ' . $region;
    return implode("\n", $extra);
}
function import_validate_row(array $raw, array $stateCodes, array $existingUrls, array &$seenUrls): array {
    $clean = [];
    foreach ($raw as $key => $value) $clean[$key] = import_clean_text($value);
    $errors = []; $warnings = []; $duplicate = false;
    $name = import_get($clean, 'Scholarship name', 'scholarship_name', 'name');
    $provider = import_get($clean, 'Scholarship provider/organization', 'provider', 'provider_name');
    $url = import_get($clean, 'Official scholarship URL', 'official_url', 'url');
    $state = import_get($clean, 'State/region', 'state');
    $scope = strtolower(import_get($clean, 'National vs. state/local', 'scope'));
    $grades = import_get($clean, 'Eligible grade levels', 'grades');
    if ($grades === '') $grades = import_get($clean, 'Middle school / high school / both');
    if ($name === '') $errors[] = 'Missing scholarship name';
    if ($provider === '') $errors[] = 'Missing scholarship provider';
    // When the official URL column is blank, use a discovery URL only as a
    // clearly marked fallback; never claim it is the provider's official page.
    if ($url === '') {
        $discovery = import_get($clean, 'Discovery source', 'discovery_source');
        $fallback = import_extract_url($discovery);
        if ($fallback !== null) {
            $url = $fallback;
            $clean['_url_from_discovery'] = true;
            $warnings[] = 'Official URL missing; discovery link used as provisional URL (verify provider page)';
        }
    }
    $extractedUrl = import_extract_url($url);
    $normalized = import_url($url);
    if ($extractedUrl !== null) {
        $clean['_official_url_extracted'] = $extractedUrl;
        if ($extractedUrl !== trim($url)) {
            $clean['_original_url_field'] = $url;
            $warnings[] = 'Official URL extracted from a field containing commentary';
        }
    }
    if ($url === '') $errors[] = 'Missing official URL';
    elseif ($normalized === null) $errors[] = 'Invalid official URL (enter a valid domain such as example.org or a full URL)';
    elseif (isset($seenUrls[$normalized]) || isset($existingUrls[$normalized])) {
        $duplicate = true;
        $warnings[] = 'Duplicate official URL (already staged or in scholarships table)';
    }
    if ($normalized !== null) $seenUrls[$normalized] = true;
    $clean['_normalized_url'] = $normalized;
    $residency = import_get($clean, 'Residency requirement', 'Residency requirements');
    $residencyStates = import_residency_states($residency, $stateCodes);
    if ($state === '') $errors[] = 'Missing state/region';
    else {
        $stateLabel = strtolower(trim($state));
        $nationalLabels = ['national', 'all', 'all states', 'all 50 states', 'nationwide',
            'united states', 'united states of america', 'usa', 'us', 'u.s.', 'u.s.a.',
            'national (all u.s. states)', 'national (all us states)', 'all us states', 'all u.s. states'];
        $stateBase = trim((string)preg_replace('/\s*\([^)]*\)\s*$/u', '', $stateLabel));
        // Future CSVs may use 'State: MN', 'MN.', or 'MN - Twin Cities'.
        $stateBase = trim((string)preg_replace('/^(?:state|region)\s*:\s*/i', '', $stateBase));
        $stateBase = rtrim($stateBase, '. ');
        if (preg_match('/^([a-z]{2})\s*[-–—]\s*.+$/i', $stateBase, $m) && isset($stateCodes[strtolower($m[1])])) {
            $stateBase = strtolower($m[1]);
        }
        $mapped = in_array($stateLabel, $nationalLabels, true) || in_array($stateBase, $nationalLabels, true)
            ? 'US' : ($stateCodes[$stateLabel] ?? $stateCodes[$stateBase] ?? null);
        if ($mapped === null) {
            // Match complete state names and two-letter abbreviations, never substrings
            // inside words (e.g. IN in 'Virginia' or OR in 'North').
            $matches = [];
            foreach ($stateCodes as $label => $code) {
                if ($code === 'US' || strlen($label) < 3) continue;
                if (preg_match('/(?<![a-z])' . preg_quote($label, '/') . '(?![a-z])/i', $state, $hit, PREG_OFFSET_CAPTURE)) {
                    $matches[$code] = true;
                }
            }
            // Also recognize standalone uppercase postal abbreviations in regional lists.
            // Require uppercase to avoid confusing common words like 'in', 'or', 'me'.
            if (preg_match_all('/(?<![A-Za-z])(?:[A-Z]{2})(?![A-Za-z])/', $state, $tokens)) {
                foreach ($tokens[0] as $token) {
                    $code = $stateCodes[strtolower($token)] ?? null;
                    if ($code !== null && $code !== 'US') $matches[$code] = true;
                }
            }
            if (count($matches) === 1) {
                $mapped = array_key_first($matches);
            } elseif (count($matches) > 1) {
                $mapped = 'US'; // Regional/multi-state bucket, not nationwide eligibility.
            } else {
                // County, metro, district and named-region labels are accepted even
                // when they do not explicitly contain a state. Store in regional bucket.
                $mapped = 'US';
            }
            $clean['_original_state_region'] = $state;
            $warnings[] = 'Regional location accepted; check precise eligibility in original CSV';
        }
        if ($mapped === null) $errors[] = 'Unrecognized state/region: ' . $state;
        else $clean['_state_code'] = $mapped;
    }
    // Infer state/local when an explicit state code is present, even if the CSV
    // omitted its scope column. Never infer National from a specific state.
    if ($scope === '' && isset($clean['_state_code'])) {
        $scope = $clean['_state_code'] === 'US' ? 'national' : 'state/local';
        $warnings[] = 'Geographic classification inferred from State/region';
    }
    if (in_array($scope, ['state code', 'state/local ', 'state /local'], true)) {
        $scope = 'state/local';
        $warnings[] = 'Geographic classification normalized; verify source row';
    }
    if ($scope === '') $errors[] = 'Missing national vs. state/local classification';
    elseif (!in_array($scope, ['national','state','local','state/local','state / local'], true)) $errors[] = 'Invalid geographic classification';
    else {
        $clean['_scope'] = $scope === 'national' ? 'national' : 'state/local';
        // A specific postal state/territory in State/region takes precedence over
        // a conflicting National classification. Never silently replace it with US.
        $specificCode = $clean['_state_code'] ?? 'US';
        if ($clean['_scope'] === 'national' && $specificCode !== 'US') {
            $clean['_scope'] = 'state/local';
            $warnings[] = 'National classification conflicts with specific state/region; using ' . $specificCode . '. Verify actual geographic eligibility';
        } elseif ($clean['_scope'] === 'national') {
            $clean['_state_code'] = 'US';
        } elseif (($clean['_state_code'] ?? '') === 'US') {
            $warnings[] = 'Multi-state region recorded as US; verify eligibility in Notes';
        }
    }
    if (preg_match('/\b(?:undergraduate|graduate|college|post-secondary)\b/i', $grades)
        && !preg_match('/\b(?:high\s*school|hs|12th|senior)\b/i', $grades)) {
        $warnings[] = 'College-only eligibility cannot be represented by the grades 6–12 database; manual review needed';
    }
    if ($grades === '') $errors[] = 'Missing eligible grade levels';
    else {
        $parsedGrades = import_grades($grades);
        if ($parsedGrades === null) $errors[] = 'Invalid eligible grade levels (use grades 6–12, e.g. 9-12)';
        else {
            $clean['_grades_detected'] = $parsedGrades;
            if (preg_match('/\b(?:ages?|aged)\s*\d{1,2}\s*(?:-|to|through)\s*\d{1,2}\b/i', $grades)) {
                $warnings[] = 'Age-range eligibility provisionally mapped to overlapping high-school grades; verify age and nontraditional-applicant requirements before matching';
            }
            if (preg_match('/\b(?:18\s*(?:or\s*younger|and\s*under|or\s*under)|under\s*19)\b/i', $grades)) {
                $warnings[] = 'Age-based eligibility (18 or younger) approximated as grades 6–12; verify exact age restrictions before matching students';
            }
        }
    }
    foreach (['Award amount','Maximum potential value'] as $field) {
        $v = import_get($clean, $field);
        if ($v !== '') {
            $money = import_money($v);
            if ($money === null) { /* Unstructured amount retained in Notes; numeric field remains NULL. */ }
            else $clean['_' . import_key($field)] = $money;
        }
    }
    foreach (['Renewable','Financial need required','Essay required','Recommendation required','Transcript/test score required','Community service requirement','Leadership requirement'] as $field) {
        $v = import_get($clean, $field);
        $yn = import_yes_no($v);
        if ($yn === null) $clean['_' . import_key($field)] = 'Unknown';
        else $clean['_' . import_key($field)] = $yn;
    }
    foreach (['Application open date','Application deadline','Verification date'] as $field) {
        $v = import_get($clean, $field);
        if ($v === '') continue;
        if ($field === 'Application deadline' && preg_match('/^rolling(?: deadline)?$/i', $v)) {
            $clean['_rolling_deadline'] = true; continue;
        }
        $date = import_date($v);
        if ($date === null) { /* Unconfirmed or descriptive date retained in Notes. */ }
        else {
            $clean['_' . import_key($field)] = $date;
            if ($field === 'Application deadline' && $date < date('Y-m-d')) $warnings[] = 'Application deadline has passed';
        }
    }
    $status = $errors ? 'Error' : ($duplicate ? 'Duplicate' : ($warnings ? 'Warning' : 'Ready'));
    return ['status'=>$status, 'messages'=>array_merge($errors, $warnings), 'cleaned'=>$clean];
}
/** FAA 7340.2 two-letter U.S. state, district and territory codes. */
function import_us_geography_codes(): array {
    $pairs = [
        'Alabama'=>'AL','Alaska'=>'AK','Arizona'=>'AZ','Arkansas'=>'AR',
        'California'=>'CA','Colorado'=>'CO','Connecticut'=>'CT','Delaware'=>'DE',
        'Florida'=>'FL','Georgia'=>'GA','Hawaii'=>'HI','Idaho'=>'ID',
        'Illinois'=>'IL','Indiana'=>'IN','Iowa'=>'IA','Kansas'=>'KS',
        'Kentucky'=>'KY','Louisiana'=>'LA','Maine'=>'ME','Maryland'=>'MD',
        'Massachusetts'=>'MA','Michigan'=>'MI','Minnesota'=>'MN','Mississippi'=>'MS',
        'Missouri'=>'MO','Montana'=>'MT','Nebraska'=>'NE','Nevada'=>'NV',
        'New Hampshire'=>'NH','New Jersey'=>'NJ','New Mexico'=>'NM','New York'=>'NY',
        'North Carolina'=>'NC','North Dakota'=>'ND','Ohio'=>'OH','Oklahoma'=>'OK',
        'Oregon'=>'OR','Pennsylvania'=>'PA','Rhode Island'=>'RI','South Carolina'=>'SC',
        'South Dakota'=>'SD','Tennessee'=>'TN','Texas'=>'TX','Utah'=>'UT',
        'Vermont'=>'VT','Virginia'=>'VA','Washington'=>'WA','West Virginia'=>'WV',
        'Wisconsin'=>'WI','Wyoming'=>'WY','American Samoa'=>'AS','Puerto Rico'=>'PR',
        'District of Columbia'=>'DC','Washington, D.C.'=>'DC','Washington DC'=>'DC',
        'Trust Territories'=>'TT','Guam'=>'GU','Virgin Islands'=>'VI',
        'U.S. Virgin Islands'=>'VI','US Virgin Islands'=>'VI',
        'Northern Mariana Islands'=>'MP',
    ];
    $codes = ['national'=>'US','us'=>'US'];
    foreach ($pairs as $name => $code) {
        $codes[strtolower($name)] = $code;
        $codes[strtolower($code)] = $code;
    }
    return $codes;
}

function import_validate_batch(PDO $pdo, int $batchId): array {
    $stateCodes = import_us_geography_codes();
    foreach ($pdo->query('SELECT name, abbreviation FROM states') as $state) {
        $stateCodes[strtolower(trim($state['name']))] = strtoupper($state['abbreviation']);
        $stateCodes[strtolower(trim($state['abbreviation']))] = strtoupper($state['abbreviation']);
    }
    $existingUrls = [];
    foreach ($pdo->query("SELECT normalized_url FROM scholarships WHERE normalized_url IS NOT NULL AND normalized_url <> ''") as $row) {
        $url = import_url('https://' . preg_replace('~^https?://~i', '', $row['normalized_url']));
        if ($url !== null) $existingUrls[$url] = true;
    }
    $stmt = $pdo->prepare('SELECT staging_id, raw_data FROM import_staging_rows WHERE batch_id = ? ORDER BY staging_id');
    $stmt->execute([$batchId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $counts = ['Ready'=>0,'Warning'=>0,'Duplicate'=>0,'Error'=>0];
    $seen = []; $results = [];
    foreach ($rows as $row) {
        $raw = json_decode($row['raw_data'], true);
        $result = is_array($raw) ? import_validate_row($raw, $stateCodes, $existingUrls, $seen) : ['status'=>'Error','messages'=>['Invalid stored JSON'],'cleaned'=>[]];
        $counts[$result['status']]++;
        $results[(int)$row['staging_id']] = $result;
    }
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare('UPDATE import_staging_rows SET row_status = ?, error_message = ? WHERE staging_id = ? AND batch_id = ?');
        foreach ($results as $id => $result) $update->execute([$result['status'], implode('; ', $result['messages']), $id, $batchId]);
        $batch = $pdo->prepare("UPDATE import_batches SET total_rows=?, ready_rows=?, warning_rows=?, duplicate_rows=?, error_rows=?, status='validated' WHERE batch_id=?");
        $batch->execute([count($rows), $counts['Ready'], $counts['Warning'], $counts['Duplicate'], $counts['Error'], $batchId]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return $counts;
}
