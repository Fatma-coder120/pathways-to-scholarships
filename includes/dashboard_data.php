<?php
declare(strict_types=1);
/** Database-backed dashboard statistics. Only aggregate public scholarship data is returned. */
function scholarship_dashboard_data(PDO $pdo): array {
    $stats = $pdo->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active_count, SUM(CASE WHEN status='archived' THEN 1 ELSE 0 END) AS archived_count, SUM(CASE WHEN status='active' AND scope='national' THEN 1 ELSE 0 END) AS national_count, SUM(CASE WHEN status='active' AND scope='state/local' THEN 1 ELSE 0 END) AS local_count, SUM(CASE WHEN status='active' AND application_deadline < CURRENT_DATE() AND COALESCE(rolling_deadline,0)=0 THEN 1 ELSE 0 END) AS expired_count, SUM(CASE WHEN status='active' AND (verification_date IS NULL OR verification_date < DATE_SUB(CURRENT_DATE(),INTERVAL 365 DAY)) THEN 1 ELSE 0 END) AS stale_count FROM scholarships")->fetch(PDO::FETCH_ASSOC);
    $byState = $pdo->query("SELECT st.name AS label, COUNT(s.scholarship_id) AS value FROM states st JOIN scholarships s ON s.state_id=st.state_id AND s.status='active' GROUP BY st.state_id,st.name ORDER BY value DESC,st.name ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $byTheme = $pdo->query("SELECT nt.theme_name AS label, COUNT(s.scholarship_id) AS value FROM national_themes nt JOIN scholarships s ON s.national_theme_id=nt.national_theme_id AND s.status='active' GROUP BY nt.national_theme_id,nt.theme_name ORDER BY value DESC,nt.theme_name ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $byDeadline = $pdo->query("SELECT DATE_FORMAT(application_deadline,'%Y-%m') AS label,COUNT(*) AS value FROM scholarships WHERE status='active' AND application_deadline >= CURRENT_DATE() AND application_deadline < DATE_ADD(CURRENT_DATE(),INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(application_deadline,'%Y-%m') ORDER BY label")->fetchAll(PDO::FETCH_ASSOC);
    return ['stats'=>$stats,'states'=>$byState,'themes'=>$byTheme,'deadlines'=>$byDeadline];
}
