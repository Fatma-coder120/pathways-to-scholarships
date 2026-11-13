<?php
require __DIR__ . '/includes/db.php';
$homeStates = [];
try {
    $homeStates = $pdo->query('SELECT state_id, name FROM states ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { error_log($e->getMessage()); }
require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/nav.php'; ?>


<main>
    <section class="scholarship-hero" aria-labelledby="hero-heading">
        <div class="container scholarship-hero-inner">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="hero-eyebrow">WELCOME TO Pathways to Scholarships</span>
                    <h1 id="hero-heading">Find scholarships.<br><span>Build your future.</span></h1>
                    <p class="hero-description">Discover scholarship opportunities that fit your goals. Search by keyword or state, explore eligibility requirements, and take the next step toward your education.</p>
                    <div class="d-flex flex-wrap gap-3 hero-actions">
                        <a href="scholarships.php" class="btn btn-light btn-lg">Explore Scholarships <span aria-hidden="true">→</span></a>
                        <a href="about.php" class="btn btn-outline-light btn-lg">How It Works</a>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block" aria-hidden="true">
                    <div class="hero-art">
                        <div class="hero-art-circle"></div>
                        <div class="hero-art-card hero-art-card-main"><span class="hero-art-symbol">✦</span><span class="hero-art-label">Discover your path</span><strong>Education opens doors.</strong><span class="hero-art-line"></span><span class="hero-art-line short"></span></div>
                        <div class="hero-art-card hero-art-card-small"><span class="hero-art-check">✓</span> Opportunities ahead</div>
                    </div>
                </div>
            </div>
            <div class="hero-search-panel" aria-labelledby="quick-search-heading">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div><h2 id="quick-search-heading" class="h4 mb-1">Find your scholarship</h2><p class="text-secondary mb-0">Start with a quick search, then refine your results.</p></div>
                </div>
                <form method="get" action="scholarships.php" class="row g-3 align-items-end">
                    <div class="col-md-6"><label for="home-keyword" class="form-label">Keyword</label><input id="home-keyword" name="q" class="form-control form-control-lg" maxlength="120" placeholder="Scholarship name or interest"></div>
                    <div class="col-md-4"><label for="home-state" class="form-label">State</label><select id="home-state" name="state" class="form-select form-select-lg"><option value="">All states</option>
                    <?php foreach ($homeStates as $state): ?>
                        <option value="<?= (int)$state['state_id'] ?>"><?= htmlspecialchars($state['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                    </select></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary btn-lg w-100">Search</button></div>
                </form>
                <p class="small text-secondary mt-3 mb-0">Need more options? <a href="scholarships.php">Search by grade, field of study, and more</a>.</p>
            </div>
        </div>
    </section>
    <section class="nextscholar-features" aria-labelledby="features-heading">
      <div class="container">
        <div class="nextscholar-section-heading">
          <span class="nextscholar-kicker">EXPLORE YOUR OPTIONS</span>
          <h2 id="features-heading">Everything You Need to Find Your Scholarship</h2>
          <p>Explore opportunities, find your match, and take the next step toward your future.</p>
        </div>
        <div class="row g-4">
          <div class="col-md-4"><article class="nextscholar-feature-card h-100">
            <div class="nextscholar-feature-icon icon-blue" aria-hidden="true">⌕</div>
            <h3>Explore Scholarships</h3>
            <p>Browse opportunities and review award amounts, eligibility requirements, and application deadlines.</p>
            <a href="scholarships.php" class="nextscholar-feature-link">Browse Scholarships <span aria-hidden="true">→</span></a>
          </article></div>
          <div class="col-md-4"><article class="nextscholar-feature-card h-100">
            <div class="nextscholar-feature-icon icon-teal" aria-hidden="true">☷</div>
            <h3>Find Your Match</h3>
            <p>Narrow your search by state, grade level, field of study, category, and theme.</p>
            <a href="scholarships.php" class="nextscholar-feature-link">Search by Filters <span aria-hidden="true">→</span></a>
          </article></div>
          <div class="col-md-4"><article class="nextscholar-feature-card h-100">
            <div class="nextscholar-feature-icon icon-purple" aria-hidden="true">?</div>
            <h3>Get Guidance</h3>
            <p>Learn how Pathways to Scholarships works and find answers to common questions about using the platform.</p>
            <a href="faq.php" class="nextscholar-feature-link">Learn More <span aria-hidden="true">→</span></a>
          </article></div>
        </div>
      </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
