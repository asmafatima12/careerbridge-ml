<?php
// ------------------------------------------------------------
// AI Resume Analysis (student) - CareerBridge ML module
// Sources: resume made in the Resume Builder, an uploaded PDF/DOCX/TXT, or pasted text.
// The text is analysed by the Node.js ML service and the result is saved for the student.
// ------------------------------------------------------------
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/ml.php';
require_role('student');
$user = current_user();
$uid = (int)$user['id'];
ml_ensure_tables();

if (is_post()) {
    csrf_check();
    $source = isset($_POST['source']) ? (string)$_POST['source'] : '';
    $text = '';
    $fileName = null;
    $error = '';

    if ($source === 'builder') {
        if (empty($_SESSION['resume'])) {
            $error = 'Build your resume in the Resume Builder first, then analyse it here.';
        } else {
            $text = ml_builder_text($_SESSION['resume']);
        }
    } elseif ($source === 'upload') {
        $res = ml_text_from_upload(isset($_FILES['resume_file']) ? $_FILES['resume_file'] : null);
        if ($res['error'] !== '') { $error = $res['error']; } else { $text = $res['text']; $fileName = $res['name']; }
    } elseif ($source === 'paste') {
        $text = trim(substr((string)(isset($_POST['resume_text']) ? $_POST['resume_text'] : ''), 0, 30000));
        if (strlen($text) < 100) { $error = 'Please paste at least a few lines of your resume.'; }
    } else {
        $error = 'Please choose how you want to provide your resume.';
    }

    if ($error === '') {
        $r = ml_call('/analyze', array('text' => $text));
        if ($r['ok']) {
            ml_save_resume($uid, $source, $fileName, $text, $r['data']);
            set_flash('success', 'Your resume was analysed successfully.');
        } else {
            $error = $r['error'];
        }
    }
    if ($error !== '') { set_flash('error', $error); }
    redirect('ml-analysis.php');
}

$saved = ml_get_resume($uid);
$a = $saved ? $saved['analysis'] : null;
$hasBuilt = !empty($_SESSION['resume']);
$sourceLabel = array('builder' => 'Resume Builder', 'upload' => 'Uploaded file', 'paste' => 'Pasted text');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('AI Resume Analysis | CareerBridge', ml_styles()); ?>
</head>
<body>
<?php echo cb_header('dashboard'); ?>
<main>
    <?php echo cb_portal_head('AI Career Assistant', 'Resume Analysis',
        'We read your resume, find your skills and check how complete it is. Then we match you with jobs and internships.',
        $a ? '<a class="btn btn-primary btn-lg" href="ml-recommendations.php"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Find Matching Jobs</a>' : ''); ?>

    <div class="container pb-5">
    <?php if ($a): ?>
        <?php
            $comp = (int)(isset($a['completeness']) ? $a['completeness'] : 0);
            $compLevel = $comp >= 75 ? 'high' : ($comp >= 50 ? 'moderate' : 'low');
            $tech = isset($a['technicalSkills']) ? $a['technicalSkills'] : array();
            $soft = isset($a['softSkills']) ? $a['softSkills'] : array();
            $cats = isset($a['categories']) ? $a['categories'] : array();
            $sugg = isset($a['suggestions']) ? $a['suggestions'] : array();
            $edu = isset($a['education']['label']) ? $a['education']['label'] : 'Not detected';
            $years = isset($a['experienceYears']) ? $a['experienceYears'] : 0;
        ?>
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="cb-card ml-card">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php echo ml_ring($comp, $compLevel, true); ?>
                        <div><h2 class="h5 mb-1">Resume completeness</h2>
                            <p class="ml-muted mb-0">Source: <?php echo e(isset($sourceLabel[$saved['source']]) ? $sourceLabel[$saved['source']] : $saved['source']); ?>
                                <?php if ($saved['file_name']): ?>(<?php echo e($saved['file_name']); ?>)<?php endif; ?><br>
                                Updated: <?php echo e(date('d M Y, H:i', strtotime($saved['updated_at']))); ?></p></div>
                    </div>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-1"><i class="fa-solid <?php echo !empty($a['email']) ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger'; ?> me-2"></i>Email <?php echo !empty($a['email']) ? '<span class="ml-muted">' . e($a['email']) . '</span>' : 'not found'; ?></li>
                        <li class="mb-1"><i class="fa-solid <?php echo !empty($a['phone']) ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger'; ?> me-2"></i>Phone <?php echo !empty($a['phone']) ? '<span class="ml-muted">' . e($a['phone']) . '</span>' : 'not found'; ?></li>
                        <li class="mb-1"><i class="fa-solid fa-graduation-cap me-2 text-secondary"></i>Education: <strong><?php echo e($edu); ?></strong></li>
                        <li><i class="fa-solid fa-briefcase me-2 text-secondary"></i>Experience: <strong><?php echo e($years); ?> year(s)</strong></li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="cb-card ml-card h-100">
                    <h2 class="h5 mb-3">Skills we found</h2>
                    <p class="ml-muted mb-1">Technical skills (<?php echo count($tech); ?>)</p>
                    <div class="mb-3"><?php foreach ($tech as $s): ?><span class="ml-chip"><?php echo e($s); ?></span><?php endforeach; ?>
                        <?php if (!$tech): ?><span class="ml-muted">No technical skills detected. Add a Skills section to your resume.</span><?php endif; ?></div>
                    <p class="ml-muted mb-1">Soft skills (<?php echo count($soft); ?>)</p>
                    <div><?php foreach ($soft as $s): ?><span class="ml-chip soft"><?php echo e($s); ?></span><?php endforeach; ?>
                        <?php if (!$soft): ?><span class="ml-muted">None detected.</span><?php endif; ?></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="cb-card ml-card h-100">
                    <h2 class="h5 mb-1">Best-fit career fields</h2>
                    <p class="ml-muted">Predicted by our neural network from your resume text.</p>
                    <?php foreach ($cats as $c): ?>
                        <div class="mb-3"><div class="d-flex justify-content-between small"><span><?php echo e($c['category']); ?></span><strong><?php echo e($c['probability']); ?>%</strong></div>
                            <?php echo ml_bar($c['probability']); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="cb-card ml-card h-100">
                    <h2 class="h5 mb-3">How to improve your resume</h2>
                    <?php if ($sugg): ?>
                        <ul class="mb-0"><?php foreach ($sugg as $t): ?><li class="mb-1"><?php echo e($t); ?></li><?php endforeach; ?></ul>
                    <?php else: ?>
                        <p class="mb-0"><i class="fa-solid fa-circle-check text-success me-2"></i>Great work! Your resume looks complete.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

        <div class="cb-card ml-card">
            <h2 class="h5 mb-1"><?php echo $a ? 'Analyse another version' : 'Analyse your resume'; ?></h2>
            <p class="ml-muted">Choose how you want to give us your resume. Scanned (image-only) PDFs are not supported.</p>
            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#ml-tab-upload" type="button"><i class="fa-solid fa-file-arrow-up me-2"></i>Upload file</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#ml-tab-builder" type="button"><i class="fa-solid fa-file-pen me-2"></i>My built resume</button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#ml-tab-paste" type="button"><i class="fa-solid fa-paste me-2"></i>Paste text</button></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="ml-tab-upload">
                    <form method="post" action="ml-analysis.php" enctype="multipart/form-data" class="row g-3 align-items-end">
                        <input type="hidden" name="source" value="upload">
                        <div class="col-md-8"><label class="form-label" for="ml-file">Resume file (PDF, DOCX or TXT, max 3 MB)</label>
                            <input class="form-control" id="ml-file" type="file" name="resume_file" accept=".pdf,.docx,.txt" required></div>
                        <div class="col-md-4"><button class="btn btn-primary w-100" type="submit"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Analyse</button></div>
                    </form>
                </div>
                <div class="tab-pane fade" id="ml-tab-builder">
                    <?php if ($hasBuilt): ?>
                        <p>We will analyse the resume you built for <strong><?php echo e($_SESSION['resume']['full_name']); ?></strong>.</p>
                        <form method="post" action="ml-analysis.php"><input type="hidden" name="source" value="builder">
                            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Analyse my built resume</button></form>
                    <?php else: ?>
                        <p class="mb-2">You have not built a resume yet.</p>
                        <a class="btn btn-outline-primary" href="resume-builder.php">Go to Resume Builder</a>
                    <?php endif; ?>
                </div>
                <div class="tab-pane fade" id="ml-tab-paste">
                    <form method="post" action="ml-analysis.php"><input type="hidden" name="source" value="paste">
                        <textarea class="form-control mb-3" name="resume_text" rows="8" placeholder="Paste your full resume text here..." required></textarea>
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Analyse</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
