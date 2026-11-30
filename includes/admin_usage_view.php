<section class="container py-4" aria-labelledby="usage-heading">
 <h2 id="usage-heading" class="fw-bold">Admin Usage Statistics</h2>
 <p class="text-secondary">All-time recorded activity. Saves count current saved records; searches count logged filter submissions.</p>
 <div class="row g-3">
 <?php foreach ($usage as $heading => $rows): ?>
  <div class="col-12 col-lg-6">
   <div class="card h-100 shadow-sm border-0"><div class="card-body">
    <h3 class="h5 fw-bold"><?= h($heading) ?></h3>
    <?php if ($rows === null): ?>
     <p class="text-secondary">Statistics temporarily unavailable.</p>
    <?php elseif (!$rows): ?>
     <p class="text-secondary">No activity recorded yet.</p>
    <?php else: ?>
     <div class="table-responsive"><table class="table align-middle mb-0">
      <caption class="visually-hidden"><?= h($heading) ?></caption>
      <thead><tr><th scope="col">Name</th><th scope="col" class="text-end">Count</th></tr></thead>
      <tbody><?php foreach ($rows as $row): ?>
       <tr><th scope="row" class="fw-normal text-break"><?= h($row['label']) ?></th><td class="text-end fw-semibold"><?= number_format((int)$row['total']) ?></td></tr>
      <?php endforeach; ?></tbody>
     </table></div>
    <?php endif; ?>
   </div></div>
  </div>
 <?php endforeach; ?>
 </div>
</section>
