<?php
// ------------------------------------------------------------
// Skill gap for one job or internship (student)
// ------------------------------------------------------------
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/ml.php';
require_role('student');
$user = current_user();
$uid = (int)$user['id'];
ml_ensure_tables();

$saved = ml_get_resume($uid);
if (!$saved) {
    set_flash('error', 'Analyse your resume first to see your skill gap.');
    redirect('ml-analysis.php');
}
$job = isset($_GET['id']) ? find_job($_GET['id']) : null;
if (!$job) {
    set_flash('error', 'Opportunity not found.');
    redirect('ml-recommendations.php');
}

$payload = array('id' => $job['id'], 'title' => $job['title'], 'description' => $job['description'],
    'skills' => $job['skills'], 'qualifications' => $job['qualifications'], 'experience' => $job['experience']);
$r = ml_call('/skill-gap', array('text' => $saved['text'], 'job' => $payload));
$res = $r['ok'] ? $r['data'] : null;
$error = $r['ok'] ? '' : $r['error'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Skill Gap | CareerBridge', ml_styles()); ?>
</head>
<body>
<?php echo cb_header('dashboard'); ?>
<main>
    <?php echo cb_portal_head('AI Career Assistant', 'Skill Gap Analysis',
        e($job['title']) . ' at ' . e($job['company']),
        '<a class="btn btn-outline-primary" href="ml-recommendations.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to recommendations</a>'); ?>

    <div class="container pb-5">
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-2"></i><?php echo e($error); ?></div>
    <?php else: ?>
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="cb-card ml-card h-100">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php echo ml_ring($res['score'], $res['level'], true); ?>
                        <div><h2 class="h5 mb-1">Match score</h2><span class="ml-level <?php echo ml_level_class($res['level']); ?>"><?php echo e($res['level']); ?> match</span></div>
                    </div>
                    <?php echo ml_breakdown_html($res['breakdown']); ?>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="cb-card ml-card mb-4">
                    <h2 class="h5 mb-3"><i class="fa-solid fa-circle-check text-success me-2"></i>Skills you already have (<?php echo count($res['matchedSkills']); ?> of <?php echo (int)$res['requiredSkillCount']; ?>)</h2>
                    <?php foreach ($res['matchedSkills'] as $s): ?><span class="ml-chip have"><?php echo e($s); ?></span><?php endforeach; ?>
                    <?php if (!$res['matchedSkills']): ?><span class="ml-muted">None of the required skills were found in your resume yet.</span><?php endif; ?>
                </div>
                <div class="cb-card ml-card">
                    <h2 class="h5 mb-3"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Skills to learn (<?php echo count($res['missingSkills']); ?>)</h2>
                    <?php if ((int)$res['requiredSkillCount'] === 0): ?>
                        <p class="ml-muted mb-0">This posting does not list specific skills we recognise, so we cannot show a skill gap. The score is based on text similarity, field and education/experience.</p>
                    <?php elseif (!$res['missingSkills']): ?>
                        <p class="mb-0"><i class="fa-solid fa-trophy me-2"></i>You already have every skill this posting asks for. Good luck!</p>
                    <?php else: ?>
                        <div class="table-responsive"><table class="table align-middle mb-0">
                            <thead><tr><th>Skill</th><th>Field</th><th>Estimated time</th><th>How to learn it</th></tr></thead>
                            <tbody><?php foreach ($res['missingSkills'] as $s): ?>
                                <tr><td><span class="ml-chip miss m-0"><?php echo e($s['name']); ?></span></td><td class="small"><?php echo e($s['category']); ?></td>
                                    <td class="small"><?php echo e($s['learnTime']); ?></td><td class="small"><?php echo e($s['tip']); ?></td></tr>
                            <?php endforeach; ?></tbody></table></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="opportunity.php?id=<?php echo urlencode($job['id']); ?>">View &amp; apply</a>
            <a class="btn btn-outline-primary" href="ml-analysis.php">Update my resume and check again</a>
        </div>
    <?php endif; ?>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
