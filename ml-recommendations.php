<?php
// ------------------------------------------------------------
// Recommended jobs & internships (student) - ranked by the ML match score
// ------------------------------------------------------------
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/ml.php';
require_role('student');
$user = current_user();
$uid = (int)$user['id'];
ml_ensure_tables();

$saved = ml_get_resume($uid);
if (!$saved) {
    set_flash('error', 'Analyse your resume first to get personalised recommendations.');
    redirect('ml-analysis.php');
}

$kind = (isset($_GET['kind']) && in_array($_GET['kind'], array('job', 'internship'), true)) ? $_GET['kind'] : '';
list($jobs, $meta) = ml_load_jobs($kind);
$matches = array();
$error = '';
if ($jobs) {
    $r = ml_call('/recommend', array('text' => $saved['text'], 'jobs' => $jobs, 'top_n' => 20));
    if ($r['ok']) { $matches = $r['data']['matches']; } else { $error = $r['error']; }
}
$cats = isset($saved['analysis']['categories']) ? $saved['analysis']['categories'] : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Recommended Jobs | CareerBridge', ml_styles()); ?>
</head>
<body>
<?php echo cb_header('dashboard'); ?>
<main>
    <?php echo cb_portal_head('AI Career Assistant', 'Recommended For You',
        'Jobs and internships ranked by how well they match your resume. Scores are suggestions only: you decide where to apply.',
        '<a class="btn btn-outline-primary" href="ml-analysis.php"><i class="fa-solid fa-rotate me-2"></i>Update my resume</a>'); ?>

    <div class="container pb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <?php if ($cats): ?><span class="ml-muted">Your resume looks like:</span>
                    <?php foreach (array_slice($cats, 0, 2) as $c): ?><span class="ml-chip"><?php echo e($c['category']); ?> (<?php echo e($c['probability']); ?>%)</span><?php endforeach; ?><?php endif; ?>
            </div>
            <div class="btn-group" role="group" aria-label="Filter">
                <a class="btn btn-sm <?php echo $kind === '' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="ml-recommendations.php">All</a>
                <a class="btn btn-sm <?php echo $kind === 'job' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="ml-recommendations.php?kind=job">Jobs</a>
                <a class="btn btn-sm <?php echo $kind === 'internship' ? 'btn-primary' : 'btn-outline-primary'; ?>" href="ml-recommendations.php?kind=internship">Internships</a>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-2"></i><?php echo e($error); ?></div>
        <?php elseif (!$jobs): ?>
            <div class="cb-card ml-card text-center"><p class="mb-0">There are no <?php echo $kind === 'internship' ? 'internships' : ($kind === 'job' ? 'jobs' : 'jobs or internships'); ?> to match yet.</p></div>
        <?php else: ?>
            <div class="row g-4">
            <?php foreach ($matches as $i => $m):
                $id = (string)$m['jobId'];
                $row = isset($meta[$id]) ? $meta[$id] : null;
                if (!$row) { continue; }
                $b = $m['breakdown'];
                $matched = count($m['matchedSkills']);
                $req = (int)$m['requiredSkillCount'];
            ?>
                <div class="col-lg-6">
                    <article class="cb-card ml-card">
                        <div class="d-flex gap-3">
                            <?php echo ml_ring($m['score'], $m['level']); ?>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h2 class="h5 mb-1"><a class="text-decoration-none" href="opportunity.php?id=<?php echo urlencode($id); ?>"><?php echo e($row['title']); ?></a></h2>
                                    <span class="ml-level <?php echo ml_level_class($m['level']); ?>"><?php echo e($m['level']); ?> match</span>
                                </div>
                                <p class="ml-muted mb-2"><i class="fa-solid fa-building me-1"></i><?php echo e($row['company_name']); ?>
                                    &nbsp;<i class="fa-solid fa-location-dot me-1"></i><?php echo e($row['location']); ?>
                                    &nbsp;<span class="cb-chip <?php echo $row['kind'] === 'internship' ? 'amber' : 'alt'; ?> m-0"><?php echo $row['kind'] === 'internship' ? 'Internship' : 'Job'; ?></span></p>
                                <p class="small mb-2">
                                    <?php if ($req > 0): ?><i class="fa-solid fa-list-check me-1 text-secondary"></i><strong><?php echo $matched; ?> of <?php echo $req; ?></strong> required skills matched
                                    <?php else: ?><span class="ml-muted">No specific skills detected in this posting, so the score is less reliable.</span><?php endif; ?></p>
                                <?php foreach (array_slice($m['matchedSkills'], 0, 6) as $s): ?><span class="ml-chip have"><?php echo e($s); ?></span><?php endforeach; ?>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <a class="btn btn-primary btn-sm" href="ml-skill-gap.php?id=<?php echo urlencode($id); ?>"><i class="fa-solid fa-chart-simple me-1"></i>Skill gap</a>
                                    <a class="btn btn-outline-primary btn-sm" href="opportunity.php?id=<?php echo urlencode($id); ?>">View &amp; apply</a>
                                    <button class="btn btn-link btn-sm text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#why<?php echo $i; ?>">Why this score?</button>
                                </div>
                                <div class="collapse mt-2" id="why<?php echo $i; ?>"><?php echo ml_breakdown_html($b); ?></div>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
            </div>

            <div class="cb-card ml-card mt-4">
                <h2 class="h6 mb-2"><i class="fa-solid fa-circle-info me-2 text-secondary"></i>How is the match score calculated?</h2>
                <p class="ml-muted mb-0">Score = 40% skills match + 20% text similarity (TF-IDF and cosine similarity) + 20% category fit (our trained neural network compares the field of your resume with the field of the job) + 20% education and experience. Scores are suggestions to help you decide, not a final verdict.</p>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
