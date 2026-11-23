<?php
// Format scholarship award amount.
function search_award(array $s): string
{
    if ($s['award_min'] === null && $s['award_max'] === null) {
        return 'Not specified';
    }

    if (
        $s['award_min'] !== null &&
        $s['award_max'] !== null &&
        (float) $s['award_min'] !== (float) $s['award_max']
    ) {
        return '$' . number_format((float) $s['award_min'])
            . '–$' . number_format((float) $s['award_max']);
    }

    return '$' . number_format(
        (float) ($s['award_max'] ?? $s['award_min'])
    );
}

// Format scholarship application deadline.
function search_deadline(array $s): string
{
    if ($s['rolling_deadline']) {
        return 'Rolling';
    }

    if ($s['application_deadline']) {
        return date(
            'M j, Y',
            strtotime($s['application_deadline'])
        );
    }

    return 'Not specified';
}
?>
<<<<<<< Updated upstream
=======
<<<<<<< HEAD
<?php
$familySearchProfiles=[];require_once __DIR__.'/auth.php';$familySearchUser=auth_user();
if($familySearchUser && in_array(strtolower($familySearchUser['role_name']),['student','parent'],true)){require_once __DIR__.'/family.php';$familySearchProfiles=family_profiles($pdo,(int)$familySearchUser['user_id']);}
?>
<?php if($familySearchProfiles):?><label class="form-label">Save for profile<select id="search-profile" class="form-select" style="max-width:320px"><?php foreach($familySearchProfiles as $fp):?><option value="<?=$fp['profile_id']?>"><?=search_h($fp['display_name']?:'Student #'.$fp['profile_id'])?></option><?php endforeach;?></select></label><script>document.addEventListener('change',e=>{if(e.target.id==='search-profile')document.querySelectorAll('.family-save').forEach(b=>b.dataset.profile=e.target.value)})</script><?php endif;?>
<?php if ($loadError): ?><div class="alert alert-danger">Unable to load scholarships. Check the PHP error log.</div>
=======
>>>>>>> Stashed changes

<?php if ($loadError): ?>

    <div class="alert alert-danger">
        Unable to load scholarships. Check the PHP error log.
    </div>

<<<<<<< Updated upstream
=======
>>>>>>> d5c955ca9a96c46cdbf6daab764d40211c7189da
>>>>>>> Stashed changes
<?php else: ?>
<p role="status"><?= number_format($total) ?> scholarship(s) found.</p>
<?php if (!$scholarships): ?><div class="alert alert-info">No scholarships match your search. Try changing the filters.</div><?php endif; ?>
<?php if ($scholarships): ?>
<div class="table-responsive d-none d-md-block"><table class="table table-striped table-hover align-middle"><thead><tr><th>Scholarship</th><th>Provider</th><th>Award</th><th>Deadline</th><th>Scope</th></tr></thead><tbody>
<?php foreach ($scholarships as $s): ?><tr><td><strong><?= search_h($s['scholarship_name']) ?></strong> <a class="btn btn-sm btn-outline-primary ms-2" href="scholarship_detail.php?id=<?= (int)$s['scholarship_id'] ?>">View Details</a><?php if($familySearchProfiles):?><button type="button" class="btn btn-sm btn-outline-primary family-save" data-profile="<?= (int)$familySearchProfiles[0]['profile_id'] ?>" data-scholarship="<?= (int)$s['scholarship_id'] ?>">Save / Unsave</button><?php endif;?><?php if ($s['discovery_source']==='Sample Data'): ?><div class="small text-muted">Sample data — not a real scholarship</div><?php endif; ?></td><td><?= search_h($s['provider_name'] ?: 'Not specified') ?></td><td><?= search_h(search_award($s)) ?></td><td><?= search_h(search_deadline($s)) ?></td><td><?= search_h($s['scope'] ?: 'Not specified') ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<div class="d-md-none row g-3"><?php foreach ($scholarships as $s): ?><div class="col-12"><article class="card h-100"><div class="card-body"><h2 class="h5 card-title"><?= search_h($s['scholarship_name']) ?></h2><p class="mb-2"><strong>Provider:</strong> <?= search_h($s['provider_name'] ?: 'Not specified') ?></p><p class="mb-2"><strong>Award:</strong> <?= search_h(search_award($s)) ?></p><p class="mb-2"><strong>Deadline:</strong> <?= search_h(search_deadline($s)) ?></p><p class="mb-2"><strong>Scope:</strong> <?= search_h($s['scope'] ?: 'Not specified') ?></p><p><a class="btn btn-outline-primary btn-sm" href="scholarship_detail.php?id=<?= (int)$s['scholarship_id'] ?>">View Details</a></p><?php if ($s['description']): ?><p class="card-text"><?= nl2br(search_h($s['description'])) ?></p><?php endif; ?><?php if($familySearchProfiles):?><button type="button" class="btn btn-sm btn-outline-primary family-save" data-profile="<?= (int)$familySearchProfiles[0]['profile_id'] ?>" data-scholarship="<?= (int)$s['scholarship_id'] ?>">Save / Unsave</button><?php endif;?><?php if ($s['discovery_source']==='Sample Data'): ?><span class="badge bg-secondary">Sample data — not a real scholarship</span><?php endif; ?></div></article></div><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($total>$perPage): ?><nav class="mt-4" aria-label="Scholarship results pages"><ul class="pagination flex-wrap"><li class="page-item <?= $page<=1?'disabled':'' ?>"><a class="page-link" href="<?= search_h(search_qs(['page'=>max(1,$page-1)])) ?>">Previous</a></li><?php for ($i=max(1,$page-2);$i<=min($pages,$page+2);$i++): ?><li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="<?= search_h(search_qs(['page'=>$i])) ?>"><?= $i ?></a></li><?php endfor; ?><li class="page-item <?= $page>=$pages?'disabled':'' ?>"><a class="page-link" href="<?= search_h(search_qs(['page'=>min($pages,$page+1)])) ?>">Next</a></li></ul></nav><?php endif; ?>
<?php endif; ?>
