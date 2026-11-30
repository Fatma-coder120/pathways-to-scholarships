<?php
declare(strict_types=1);
require_once __DIR__.'/import_validator.php';

function coverage_theme_tokens(string $text): array {
    $text = strtolower($text);
    preg_match_all('/[a-z0-9]+/', $text, $m);
    return array_values(array_unique($m[0]));
}
function coverage_theme_matches(string $theme, string $text): bool {
    $stop = ['and','or','of','the','in','for','with','a','an','students','student','college','american','general','program','programs','heritage','focused','based','families','small','pre','it','service','public','science','data','social','community','natural','resources','independent','returning','adult','graduate','technical'];
    $words = array_diff(coverage_theme_tokens($theme), $stop);
    $hay = ' '.implode(' ',coverage_theme_tokens($text)).' ';
    $phrase = implode(' ',coverage_theme_tokens($theme));
    if ($phrase !== '' && strpos($hay,' '.$phrase.' ') !== false) return true;
    foreach ($words as $word) {
        if (preg_match('/\b'.preg_quote($word,'/').'(?:s|es)?\b/i', $text)) return true;
    }
    $aliases = [
      'Computer science, data science, and IT'=>['computer science','data science','information technology','IT'],
      'Community service and volunteering'=>['community service','volunteer','volunteering'],
      'Community college, transfer, graduate, and adult/returning students'=>['community college','graduate students','adult learners','returning students'],
      'Health, nursing, and pre-med'=>['healthcare','medical','pre-med','medicine'],
      'STEM general (math, physics, chemistry, biology)'=>['STEM','mathematics','biochemistry'],
      'Asian American and Pacific Islander heritage'=>['Filipino','AAPI','South Asian','Pacific Islander'],
      'First-generation college students'=>['first generation','first-generation'],
      'Skilled trades and technical programs'=>['trade school','technical school','vocational'],
      'Women-focused'=>['female','women','woman','girls'],
      'Students with disabilities'=>['disability','disabilities'],
    ];
    foreach ($aliases[$theme] ?? [] as $alias) {
        if ($alias === 'IT') { if (preg_match('/\bIT\b/', $text)) return true; continue; }
        if (preg_match('/\b'.preg_quote($alias,'/').'\b/i',$text)) return true;
    }
    return false;
}
function coverage_raw_text(array $raw): string {
    $parts=[];
    foreach ($raw as $key=>$value) {
        if (!is_scalar($value) || preg_match('/url|date|deadline/i',(string)$key)) continue;
        $v=trim((string)$value);
        if (strcasecmp($v,'Yes')===0 && preg_match('/leadership|community service/i',(string)$key)) $parts[]=(string)$key;
        elseif (!in_array(strtolower($v),['yes','no','unknown',''],true)) $parts[]=$v;
    }
    return implode("\n",$parts);
}
function coverage_theme_index(PDO $pdo): array {
    $themes=$pdo->query('SELECT national_theme_id, theme_name FROM national_themes')->fetchAll(PDO::FETCH_ASSOC);
    $rows=$pdo->query("SELECT s.*, p.provider_name,p.provider_type FROM scholarships s LEFT JOIN providers p ON p.provider_id=s.provider_id")->fetchAll(PDO::FETCH_ASSOC);
    $texts=[]; $keys=[]; $matches=[];
    foreach ($rows as $s) {
        $id=(int)$s['scholarship_id'];
        $texts[$id]=coverage_raw_text(array_intersect_key($s,array_flip(['scholarship_name','provider_name','provider_type','description','eligibility_requirements','residency_requirement','notes','leadership_required','community_service_required'])));
        $keys[(int)$s['import_batch_id']][$s['normalized_url']][strtolower(import_clean_text($s['scholarship_name']))]=$id;
        if (!empty($s['national_theme_id'])) $matches[$id][(int)$s['national_theme_id']]=true;
    }
    foreach (['SELECT sf.scholarship_id, f.field_name AS label FROM scholarship_fields sf JOIN fields_of_study f ON f.field_id=sf.field_id','SELECT sc.scholarship_id,c.category_name AS label FROM scholarship_categories sc JOIN categories c ON c.category_id=sc.category_id'] as $sql) {
        foreach ($pdo->query($sql) as $r) if(isset($texts[$r['scholarship_id']])) $texts[$r['scholarship_id']].="\n".$r['label'];
    }
    // Read explicit multi-theme links when the optional migration exists.
    try {
        $exists = $pdo->query("SHOW TABLES LIKE 'scholarship_national_themes'")->fetchColumn();
        if ($exists) foreach ($pdo->query('SELECT scholarship_id,national_theme_id FROM scholarship_national_themes') as $link) {
            $matches[(int)$link['scholarship_id']][(int)$link['national_theme_id']] = true;
        }
    } catch (PDOException $e) { error_log('Optional theme links: '.$e->getMessage()); }
    foreach ($pdo->query("SELECT r.batch_id,r.raw_data FROM import_staging_rows r JOIN import_batches b ON b.batch_id=r.batch_id WHERE b.status='committed'") as $r) {
        $raw=json_decode($r['raw_data'],true); if(!is_array($raw)) continue;
        $url=import_url(import_get($raw,'Official scholarship URL','official_url','url'));
        $name=strtolower(import_get($raw,'Scholarship name','scholarship_name','name'));
        if ($url === null || $name === '') continue;
        $id=$keys[(int)$r['batch_id']][$url][$name]??null;
        if($id!==null) $texts[$id].="\n".coverage_raw_text($raw);
    }
    foreach ($texts as $id=>$text) foreach ($themes as $t) if(coverage_theme_matches((string)$t['theme_name'],$text)) $matches[$id][(int)$t['national_theme_id']]=true;
    return [$themes,$rows,$matches];
}
function coverage_theme_rows(PDO $pdo): array {
    [$themes,$rows,$matches]=coverage_theme_index($pdo); $counts=[];
    foreach ($rows as $s) if($s['status']==='active') foreach ($matches[(int)$s['scholarship_id']]??[] as $tid=>$yes) $counts[$tid]=($counts[$tid]??0)+1;
    $out=[]; foreach($themes as $t) $out[]=['name'=>$t['theme_name'],'total'=>$counts[$t['national_theme_id']]??0];
    usort($out,static fn($a,$b)=>($a['total']<=>$b['total'])?:strcasecmp($a['name'],$b['name'])); return $out;
}

function coverage_theme_names_for(array $themes, array $matches, int $id): array {
    $names=[];
    foreach ($themes as $theme) if (isset($matches[$id][(int)$theme['national_theme_id']])) $names[]=$theme['theme_name'];
    natcasesort($names); return array_values($names);
}
