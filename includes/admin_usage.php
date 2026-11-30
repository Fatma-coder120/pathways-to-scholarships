<?php
declare(strict_types=1);
function admin_usage_data(PDO $pdo): array {
    $queries = [
        'Users by role' => 'SELECT r.role_name AS label, COUNT(u.user_id) AS total FROM roles r LEFT JOIN users u ON u.role_id=r.role_id GROUP BY r.role_id,r.role_name ORDER BY total DESC,r.role_name',
        'Most-saved scholarships' => 'SELECT s.scholarship_name AS label, COUNT(*) AS total FROM saved_scholarships v JOIN scholarships s ON s.scholarship_id=v.scholarship_id GROUP BY s.scholarship_id,s.scholarship_name ORDER BY total DESC,s.scholarship_name LIMIT 10',
        'Most-searched states' => 'SELECT s.name AS label, COUNT(*) AS total FROM search_log l JOIN states s ON s.state_id=l.state_id GROUP BY s.state_id,s.name ORDER BY total DESC,s.name LIMIT 10',
        'Most-searched fields of study' => 'SELECT f.field_name AS label, COUNT(*) AS total FROM search_log l JOIN fields_of_study f ON f.field_id=l.field_id GROUP BY f.field_id,f.field_name ORDER BY total DESC,f.field_name LIMIT 10'
    ];
    // Include the separate parent-child saving feature when installed.
    try {
        $exists = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='parent_child_saved_scholarships'")->fetchColumn();
        if ($exists) {
            $queries['Most-saved scholarships'] = 'SELECT s.scholarship_name AS label, COUNT(*) AS total FROM (SELECT scholarship_id FROM saved_scholarships UNION ALL SELECT scholarship_id FROM parent_child_saved_scholarships) v JOIN scholarships s ON s.scholarship_id=v.scholarship_id GROUP BY s.scholarship_id,s.scholarship_name ORDER BY total DESC,s.scholarship_name LIMIT 10';
        }
    } catch (PDOException $e) { error_log('Usage table check: '.$e->getMessage()); }
    $result = [];
    foreach ($queries as $title => $sql) {
        try { $result[$title] = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
        catch (PDOException $e) { error_log('Admin usage: '.$e->getMessage()); $result[$title] = null; }
    }
    return $result;
}
