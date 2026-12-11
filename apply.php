<?php
require __DIR__ . '/includes/init.php';
require_role('student');
$user = current_user();

/* Which opportunity? (?id= for database jobs, or kind/title/company for the built-in demo cards) */
$job = null; $recruiterId = null; $jobId = null;
if (isset($_REQUEST['id']) && $_REQUEST['id'] !== '') {
    $job = find_job($_REQUEST['id']);
    if (!$job) { set_flash('error', 'This opportunity is no longer available.'); redirect('jobs.php'); }
    $kind = $job['kind']; $title = $job['title']; $company = $job['company']; $loc = $job['location'];
    $jobId = (int)$job['id'];
    $recruiterId = (int)q_one('SELECT recruiter_id FROM jobs WHERE id = ?', array($jobId))['recruiter_id'];
    $backLink = 'opportunity.php?id=' . $jobId;
} else {
    $kind = (isset($_REQUEST['kind']) && $_REQUEST['kind'] === 'internship') ? 'internship' : 'job';
    $title = isset($_REQUEST['title']) ? clean($_REQUEST['title']) : '';
    $company = isset($_REQUEST['company']) ? clean($_REQUEST['company']) : '';
    $loc = isset($_REQUEST['location']) ? clean($_REQUEST['location']) : '';
    $backLink = $kind === 'internship' ? 'internships.php' : 'jobs.php';
}
if ($title === '' || $company === '') { set_flash('error', 'Invalid application.'); redirect('jobs.php'); }
if (has_applied($user['email'], $title, $company)) {
    set_flash('error', 'You have already applied for this opportunity.');
    redirect('my-applications.php');
}

$prof = q_one('SELECT * FROM student_profiles WHERE user_id = ?', array($user['id']));
$keep = 'id=' . urlencode(isset($_REQUEST['id']) ? $_REQUEST['id'] : '') . '&kind=' . $kind . '&title=' . urlencode($title) . '&company=' . urlencode($company) . '&location=' . urlencode($loc);

if (is_post()) {
    csrf_check();
    $phone = post('phone'); $edu = post('education'); $skills = post('skills'); $exp = post('experience');
    $salary = post('expected_salary');
    $cover = isset($_POST['cover_letter']) ? trim(strip_tags((string)$_POST['cover_letter'])) : '';
    $error = '';
    if ($phone === '' || $edu === '' || $skills === '') {
        $error = 'Please fill in your phone, education and skills.';
    }
    $resume = $prof ? (string)$prof['resume'] : '';
    if ($error === '' && isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('pdf', 'doc', 'docx'), true) || $_FILES['resume']['size'] > 3 * 1024 * 1024) {
            $error = 'Resume must be a PDF, DOC or DOCX file under 3 MB.';
        } else {
            if (!is_dir(UPLOAD_DIR . 'resumes')) { mkdir(UPLOAD_DIR . 'resumes', 0777, true); }
            $fn = 'resumes/cv_' . (int)$user['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (move_uploaded_file($_FILES['resume']['tmp_name'], UPLOAD_DIR . $fn)) { $resume = 'uploads/' . $fn; }
            else { $error = 'Could not save the resume. Please try again.'; }
        }
    }
    if ($error === '' && $resume === '') { $error = 'Please upload your resume (PDF, DOC or DOCX).'; }
    if ($error === '') {
        q('INSERT INTO applications (user_id, job_id, recruiter_id, kind, title, company, location, phone, education, skills, experience,
            cover_letter, expected_salary, resume, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            array($user['id'], $jobId, $recruiterId, $kind, $title, $company, $loc, $phone, $edu, $skills, $exp, $cover, $salary, $resume, 'Pending'));
        // remember details for next time
        q('INSERT INTO student_profiles (user_id, full_name, phone, location, education, skills, experience, resume) VALUES (?,?,?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE phone=VALUES(phone), education=VALUES(education), skills=VALUES(skills), experience=VALUES(experience), resume=VALUES(resume)',
            array($user['id'], $user['name'], $phone, $loc, $edu, $skills, $exp, $resume));
        set_flash('success', 'Your application for ' . $title . ' was submitted successfully.');
        redirect('my-applications.php');
    }
    set_flash('error', $error);
    fill_with($_POST);
} else {
    fill_with($prof ? array('phone' => (string)$prof['phone'], 'education' => (string)$prof['education'],
        'skills' => (string)$prof['skills'], 'experience' => (string)$prof['experience']) : array());
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Apply | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('applications'); ?>
<main>
    <section class="cb-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-xl-7">
                    <div class="cb-card cb-form-card">
                        <span class="cb-eyebrow">Application form</span>
                        <h1 class="h2"><?php echo e($title); ?></h1>
                        <p class="text-muted mb-4"><i class="fa-solid fa-building me-1"></i> <?php echo e($company); ?> &middot; <i class="fa-solid fa-location-dot ms-1 me-1"></i><?php echo e($loc); ?> &middot; <span class="cb-chip mb-0"><?php echo $kind === 'internship' ? 'Internship' : 'Job'; ?></span></p>
                        <form id="applyForm" novalidate method="post" action="apply.php?<?php echo e($keep); ?>" enctype="multipart/form-data" data-has-resume="<?php echo ($prof && $prof['resume']) ? '1' : '0'; ?>">
                            <input type="hidden" name="id" value="<?php echo e(isset($_REQUEST['id']) ? $_REQUEST['id'] : ''); ?>">
                            <input type="hidden" name="kind" value="<?php echo e($kind); ?>">
                            <input type="hidden" name="title" value="<?php echo e($title); ?>">
                            <input type="hidden" name="company" value="<?php echo e($company); ?>">
                            <input type="hidden" name="location" value="<?php echo e($loc); ?>">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" type="text" value="<?php echo e($user['name']); ?>" disabled></div>
                                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="text" value="<?php echo e($user['email']); ?>" disabled></div>
                                <div class="col-md-6"><label class="form-label" for="phone">Phone *</label><input class="form-control" id="phone" name="phone" type="text" placeholder="+92 300 1234567" required></div>
                                <?php if ($kind === 'job') { ?><div class="col-md-6"><label class="form-label" for="expected_salary">Expected salary (PKR)</label><input class="form-control" id="expected_salary" name="expected_salary" type="text"></div><?php } ?>
                                <div class="col-12"><label class="form-label" for="education">Education *</label><textarea class="form-control" id="education" name="education" rows="2" placeholder="e.g. BS Nursing, University of Lahore (2022-2026)" required></textarea></div>
                                <div class="col-12"><label class="form-label" for="skills">Skills *</label><input class="form-control" id="skills" name="skills" type="text" placeholder="e.g. Communication, MS Excel, Patient care, Teaching" required></div>
                                <div class="col-12"><label class="form-label" for="experience">Experience / Projects</label><textarea class="form-control" id="experience" name="experience" rows="3" placeholder="Short summary of your work experience, internships or projects"></textarea></div>
                                <div class="col-12"><label class="form-label" for="cover_letter">Cover letter</label><textarea class="form-control" id="cover_letter" name="cover_letter" rows="4" placeholder="Why are you a good fit?"></textarea></div>
                                <div class="col-12"><label class="form-label" for="resume">Resume (PDF, DOC, DOCX) <?php echo ($prof && $prof['resume']) ? '- leave empty to reuse your saved resume' : '*'; ?></label><input class="form-control" id="resume" name="resume" type="file" accept=".pdf,.doc,.docx"></div>
                            </div>
                            <button class="btn btn-primary btn-lg w-100 mt-4" type="submit"><i class="fa-solid fa-paper-plane me-2"></i>Submit Application</button>
                        </form>
                        <p class="text-center mt-4 mb-0"><a href="<?php echo e($backLink); ?>">&larr; Back to details</a></p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
