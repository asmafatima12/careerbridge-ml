<?php
// ------------------------------------------------------------
// Resume Builder - CareerBridge (HTML + PHP only, no database)
// Data is kept in a PHP session while the student works.
// ------------------------------------------------------------
require __DIR__ . '/includes/init.php';
block_recruiter();

$page_title = "Resume Builder";

// Paste a YouTube video ID here to show a tutorial. Leave "" to hide it.
$video_id = "";

// Number of entries allowed
$edu_slots  = 3;
$exp_slots  = 2;
$proj_slots = 3;
// Maximum rows the user can add with the "Add another" buttons (script.js uses the same numbers)
$edu_max = 6; $exp_max = 5; $proj_max = 6;

function rb_clean($value, $max = 500) {
    $value = trim(strip_tags((string)$value));
    return mb_substr($value, 0, $max);
}

function clean_list($posted, $fields, $slots) {
    $rows = [];
    for ($i = 0; $i < $slots; $i++) {
        $row = [];
        $has_data = false;
        foreach ($fields as $field => $max) {
            $val = isset($posted[$field][$i]) ? rb_clean($posted[$field][$i], $max) : "";
            $row[$field] = $val;
            if ($val !== "") { $has_data = true; }
        }
        if ($has_data) { $rows[] = $row; }
    }
    return $rows;
}

function build_text($r) {
    $t  = strtoupper($r["full_name"]) . "\n";
    if ($r["job_title"] !== "") { $t .= $r["job_title"] . "\n"; }
    $contact = array_filter([$r["email"], $r["phone"], $r["city"], $r["linkedin"]]);
    $t .= implode(" | ", $contact) . "\n\n";

    if ($r["summary"] !== "") { $t .= "PROFESSIONAL SUMMARY\n" . $r["summary"] . "\n\n"; }

    if (!empty($r["education"])) {
        $t .= "EDUCATION\n";
        foreach ($r["education"] as $ed) { $t .= "- " . $ed["degree"] . ", " . $ed["institute"] . " (" . $ed["years"] . ")\n"; }
        $t .= "\n";
    }
    if (!empty($r["experience"])) {
        $t .= "EXPERIENCE\n";
        foreach ($r["experience"] as $ex) {
            $t .= "- " . $ex["role"] . ", " . $ex["company"] . " (" . $ex["years"] . ")\n";
            if ($ex["details"] !== "") { $t .= "  " . $ex["details"] . "\n"; }
        }
        $t .= "\n";
    }
    if (!empty($r["projects"])) {
        $t .= "PROJECTS\n";
        foreach ($r["projects"] as $p) { $t .= "- " . $p["name"] . ": " . $p["description"] . "\n"; }
        $t .= "\n";
    }
    if (!empty($r["skills"])) { $t .= "SKILLS\n" . implode(", ", $r["skills"]) . "\n\n"; }
    if (!empty($r["certifications"])) { $t .= "CERTIFICATIONS\n- " . implode("\n- ", $r["certifications"]) . "\n\n"; }
    if ($r["languages"] !== "") { $t .= "LANGUAGES\n" . $r["languages"] . "\n"; }
    return $t;
}

// Reset
if (isset($_GET["reset"])) {
    unset($_SESSION["resume"]);
    header("Location: resume-builder.php");
    exit;
}

// Download as text file (must run before any HTML output)
if (isset($_GET["download"]) && !empty($_SESSION["resume"])) {
    $r = $_SESSION["resume"];
    $file = preg_replace("/[^A-Za-z0-9_-]+/", "-", $r["full_name"]) . "-Resume.txt";
    header("Content-Type: text/plain; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"" . $file . "\"");
    echo build_text($r);
    exit;
}

// Process form
$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["build_resume"])) {
    $resume = [
        "full_name" => rb_clean($_POST["full_name"] ?? "", 80),
        "job_title" => rb_clean($_POST["job_title"] ?? "", 80),
        "email"     => rb_clean($_POST["email"] ?? "", 120),
        "phone"     => rb_clean($_POST["phone"] ?? "", 30),
        "city"      => rb_clean($_POST["city"] ?? "", 80),
        "linkedin"  => rb_clean($_POST["linkedin"] ?? "", 150),
        "summary"   => rb_clean($_POST["summary"] ?? "", 600),
        "languages" => rb_clean($_POST["languages"] ?? "", 150),
        "education" => clean_list($_POST["edu"] ?? [], ["degree" => 100, "institute" => 100, "years" => 30], $edu_max),
        "experience"=> clean_list($_POST["exp"] ?? [], ["role" => 80, "company" => 80, "years" => 30, "details" => 300], $exp_max),
        "projects"  => clean_list($_POST["proj"] ?? [], ["name" => 80, "description" => 300], $proj_max),
        "skills"    => [],
        "certifications" => []
    ];

    foreach (explode(",", rb_clean($_POST["skills"] ?? "", 400)) as $s) {
        $s = trim($s);
        if ($s !== "") { $resume["skills"][] = $s; }
    }
    foreach (preg_split("/\r\n|\r|\n/", (string)($_POST["certifications"] ?? "")) as $c) {
        $c = rb_clean($c, 120);
        if ($c !== "") { $resume["certifications"][] = $c; }
    }

    // Validation
    if ($resume["full_name"] === "") { $errors[] = "Full name is required."; }
    if (!filter_var($resume["email"], FILTER_VALIDATE_EMAIL)) { $errors[] = "Please enter a valid email address."; }
    if (!preg_match("/^[0-9+\-\s()]{7,20}$/", $resume["phone"])) { $errors[] = "Please enter a valid phone number."; }
    if (empty($resume["education"])) { $errors[] = "Add at least one education entry."; }
    if (count($resume["skills"]) < 3) { $errors[] = "Add at least 3 skills (separated by commas)."; }

    if (empty($errors)) {
        $_SESSION["resume"] = $resume;
    } else {
        $draft = $resume; // keep what the user typed
    }
}

// Values used to refill the form
$saved = $draft ?? ($_SESSION["resume"] ?? null);
function val($saved, $key) { return $saved ? e($saved[$key]) : ""; }
function row_val($saved, $group, $i, $field) {
    return ($saved && isset($saved[$group][$i][$field])) ? e($saved[$group][$i][$field]) : "";
}

$show_preview = !empty($_SESSION["resume"]) && empty($errors);
$r = $_SESSION["resume"] ?? null;

// Completeness score
$score = 0;
$tips = [];
if ($show_preview) {
    $checks = [
        "Add a professional summary" => $r["summary"] !== "",
        "Add a job title / target role" => $r["job_title"] !== "",
        "Add at least one project or experience" => (!empty($r["projects"]) || !empty($r["experience"])),
        "List 5 or more skills" => count($r["skills"]) >= 5,
        "Add a certification" => !empty($r["certifications"]),
        "Add your city" => $r["city"] !== "",
        "Add a LinkedIn or portfolio link" => $r["linkedin"] !== ""
    ];
    foreach ($checks as $tip => $ok) { if ($ok) { $score++; } else { $tips[] = $tip; } }
    $percent = round(($score / count($checks)) * 100);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head($page_title . ' - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
    <?php echo cb_page_hero('Resources • Builder', 'Resume Builder', 'Organize your education, skills and experience into a professional resume structure. Fill in the form, preview your resume and download it.',
        'images/resume-builder.jpeg', 'Resume builder', '<a href="#builder-form" class="btn btn-primary btn-lg">Start Building</a>'); ?>

    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('How it works', 'Build Your Resume In 3 Easy Steps'); ?>
            <div class="row g-4">
                <div class="col-md-4"><div class="cb-card cb-step"><span class="num">01</span><span class="cb-icon c1"><i class="fa-solid fa-pen"></i></span><h3 class="h5">Fill In Your Details</h3><p class="text-muted mb-0">Add your contact information, education, skills and experience.</p></div></div>
                <div class="col-md-4"><div class="cb-card cb-step"><span class="num">02</span><span class="cb-icon c2"><i class="fa-solid fa-eye"></i></span><h3 class="h5">Preview Instantly</h3><p class="text-muted mb-0">See your resume in a clean professional layout.</p></div></div>
                <div class="col-md-4"><div class="cb-card cb-step"><span class="num">03</span><span class="cb-icon c3"><i class="fa-solid fa-download"></i></span><h3 class="h5">Download &amp; Apply</h3><p class="text-muted mb-0">Download your resume and use it to apply for jobs and internships.</p></div></div>
            </div>
        </div>
    </section>

    <?php if ($video_id !== ""): ?>
    <section class="cb-section pt-0">
        <div class="container">
            <?php echo cb_section_title('Watch &amp; learn', 'Video: How To Build A Resume'); ?>
            <div class="ratio ratio-16x9"><iframe src="https://www.youtube.com/embed/<?php echo e($video_id); ?>" title="Resume builder tutorial" allowfullscreen></iframe></div>
        </div>
    </section>
    <?php endif; ?>

    <section class="cb-section cb-section-white" id="builder-form">
        <div class="container">
            <?php echo cb_section_title('Your details', 'Enter Your Information', 'Fields marked with * are required.'); ?>
            <div class="row justify-content-center">
                <div class="col-xl-9">
                    <?php if (!empty($errors)): ?>
                    <div class="error-box">
                        <p class="mb-1"><strong>Please fix the following:</strong></p>
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    <form id="resumeForm" novalidate class="cb-card cb-form-card" method="post" action="resume-builder.php#resume-preview">
                        <h3 class="cb-form-title"><i class="fa-solid fa-user"></i> Personal Information</h3>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="full_name" maxlength="80" required value="<?php echo val($saved, "full_name"); ?>"></div>
                            <div class="col-md-6"><label class="form-label">Target Job Title</label>
                                <input type="text" class="form-control" name="job_title" maxlength="80" placeholder="e.g. Junior Accountant, Staff Nurse, Marketing Executive" value="<?php echo val($saved, "job_title"); ?>"></div>
                            <div class="col-md-6"><label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" maxlength="120" required value="<?php echo val($saved, "email"); ?>"></div>
                            <div class="col-md-6"><label class="form-label">Phone *</label>
                                <input type="tel" class="form-control" name="phone" maxlength="30" required placeholder="+92 300 1234567" value="<?php echo val($saved, "phone"); ?>"></div>
                            <div class="col-md-6"><label class="form-label">City</label>
                                <input type="text" class="form-control" name="city" maxlength="80" value="<?php echo val($saved, "city"); ?>"></div>
                            <div class="col-md-6"><label class="form-label">LinkedIn / Portfolio Link</label>
                                <input type="text" class="form-control" name="linkedin" maxlength="150" value="<?php echo val($saved, "linkedin"); ?>"></div>
                            <div class="col-12"><label class="form-label">Professional Summary (2-3 lines)</label>
                                <textarea class="form-control" name="summary" rows="4" maxlength="600"><?php echo val($saved, "summary"); ?></textarea></div>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-graduation-cap"></i> Education *</h3>
                        <div class="js-rows" data-group="edu" data-max="<?php echo $edu_max; ?>" data-label="Education">
                        <?php for ($i = 0; $i < max($edu_slots, $saved ? count($saved["education"]) : 0); $i++): ?>
                        <div class="row g-3 mb-3 p-3 rounded-4" style="background:#f7fafc">
                            <div class="col-12"><strong class="small text-muted">Education <?php echo $i + 1; ?></strong></div>
                            <div class="col-md-5"><label class="form-label">Degree</label><input type="text" class="form-control" name="edu[degree][]" value="<?php echo row_val($saved, "education", $i, "degree"); ?>"></div>
                            <div class="col-md-4"><label class="form-label">Institute</label><input type="text" class="form-control" name="edu[institute][]" value="<?php echo row_val($saved, "education", $i, "institute"); ?>"></div>
                            <div class="col-md-3"><label class="form-label">Years</label><input type="text" class="form-control" name="edu[years][]" placeholder="2022 - 2026" value="<?php echo row_val($saved, "education", $i, "years"); ?>"></div>
                        </div>
                        <?php endfor; ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-add-row="edu"><i class="fa-solid fa-plus me-1"></i>Add another education</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-row="edu"><i class="fa-solid fa-minus me-1"></i>Remove last</button>
                            <span class="small text-muted align-self-center" data-row-count="edu"></span>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-briefcase"></i> Experience / Internships</h3>
                        <div class="js-rows" data-group="exp" data-max="<?php echo $exp_max; ?>" data-label="Experience">
                        <?php for ($i = 0; $i < max($exp_slots, $saved ? count($saved["experience"]) : 0); $i++): ?>
                        <div class="row g-3 mb-3 p-3 rounded-4" style="background:#f7fafc">
                            <div class="col-12"><strong class="small text-muted">Experience <?php echo $i + 1; ?></strong></div>
                            <div class="col-md-5"><label class="form-label">Role</label><input type="text" class="form-control" name="exp[role][]" value="<?php echo row_val($saved, "experience", $i, "role"); ?>"></div>
                            <div class="col-md-4"><label class="form-label">Company</label><input type="text" class="form-control" name="exp[company][]" value="<?php echo row_val($saved, "experience", $i, "company"); ?>"></div>
                            <div class="col-md-3"><label class="form-label">Years</label><input type="text" class="form-control" name="exp[years][]" value="<?php echo row_val($saved, "experience", $i, "years"); ?>"></div>
                            <div class="col-12"><label class="form-label">What did you do?</label><textarea class="form-control" name="exp[details][]" rows="3"><?php echo row_val($saved, "experience", $i, "details"); ?></textarea></div>
                        </div>
                        <?php endfor; ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-add-row="exp"><i class="fa-solid fa-plus me-1"></i>Add another experience</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-row="exp"><i class="fa-solid fa-minus me-1"></i>Remove last</button>
                            <span class="small text-muted align-self-center" data-row-count="exp"></span>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-diagram-project"></i> Projects / Achievements</h3>
                        <div class="js-rows" data-group="proj" data-max="<?php echo $proj_max; ?>" data-label="Project">
                        <?php for ($i = 0; $i < max($proj_slots, $saved ? count($saved["projects"]) : 0); $i++): ?>
                        <div class="row g-3 mb-3 p-3 rounded-4" style="background:#f7fafc">
                            <div class="col-12"><strong class="small text-muted">Project <?php echo $i + 1; ?></strong></div>
                            <div class="col-md-4"><label class="form-label">Project Name</label><input type="text" class="form-control" name="proj[name][]" value="<?php echo row_val($saved, "projects", $i, "name"); ?>"></div>
                            <div class="col-md-8"><label class="form-label">Description</label><textarea class="form-control" name="proj[description][]" rows="2"><?php echo row_val($saved, "projects", $i, "description"); ?></textarea></div>
                        </div>
                        <?php endfor; ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <button type="button" class="btn btn-outline-primary btn-sm" data-add-row="proj"><i class="fa-solid fa-plus me-1"></i>Add another project</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-remove-row="proj"><i class="fa-solid fa-minus me-1"></i>Remove last</button>
                            <span class="small text-muted align-self-center" data-row-count="proj"></span>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-certificate"></i> Skills, Certifications &amp; Languages</h3>
                        <div class="row g-3">
                            <div class="col-12"><label class="form-label">Skills * (separate with commas)</label>
                                <input type="text" class="form-control" name="skills" maxlength="400" placeholder="e.g. MS Excel, Communication, Teamwork, Patient Care" value="<?php echo $saved ? e(implode(", ", $saved["skills"])) : ""; ?>"></div>
                            <div class="col-md-7"><label class="form-label">Certifications (one per line)</label>
                                <textarea class="form-control" name="certifications" rows="3"><?php echo $saved ? e(implode("\n", $saved["certifications"])) : ""; ?></textarea></div>
                            <div class="col-md-5"><label class="form-label">Languages</label>
                                <input type="text" class="form-control" name="languages" maxlength="150" placeholder="English, Urdu" value="<?php echo val($saved, "languages"); ?>"></div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <button type="submit" name="build_resume" class="btn btn-primary btn-lg">Build My Resume</button>
                            <a href="resume-builder.php?reset=1" class="btn btn-outline-secondary btn-lg">Clear Form</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php if ($show_preview): ?>
    <section class="cb-section" id="resume-preview">
        <div class="container">
            <?php echo cb_section_title('Preview', 'Your Resume'); ?>
            <div class="text-center mb-4 no-print">
                <a href="resume-builder.php?download=1" class="btn btn-primary"><i class="fa-solid fa-download me-2"></i>Download Resume (.txt)</a>
                <form method="post" action="ml-analysis.php" class="d-inline ms-2">
                    <input type="hidden" name="source" value="builder">
                    <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Analyze with AI</button>
                </form>
                <p class="small text-muted mt-2 mb-0">Tip: press Ctrl + P (Cmd + P on Mac) and choose "Save as PDF" for a PDF copy.</p>
            </div>
            <article class="resume-sheet">
                <h2><?php echo e($r["full_name"]); ?></h2>
                <?php if ($r["job_title"] !== ""): ?><h4 class="h6 text-muted"><?php echo e($r["job_title"]); ?></h4><?php endif; ?>
                <p><?php echo e(implode(" | ", array_filter([$r["email"], $r["phone"], $r["city"], $r["linkedin"]]))); ?></p>
                <hr>
                <?php if ($r["summary"] !== ""): ?><h3>Professional Summary</h3><p><?php echo e($r["summary"]); ?></p><?php endif; ?>
                <?php if (!empty($r["education"])): ?><h3>Education</h3>
                    <?php foreach ($r["education"] as $ed): ?><p><strong><?php echo e($ed["degree"]); ?></strong> - <?php echo e($ed["institute"]); ?> (<?php echo e($ed["years"]); ?>)</p><?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($r["experience"])): ?><h3>Experience</h3>
                    <?php foreach ($r["experience"] as $ex): ?><p><strong><?php echo e($ex["role"]); ?></strong> - <?php echo e($ex["company"]); ?> (<?php echo e($ex["years"]); ?>)<br><?php echo e($ex["details"]); ?></p><?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($r["projects"])): ?><h3>Projects</h3>
                    <?php foreach ($r["projects"] as $p): ?><p><strong><?php echo e($p["name"]); ?></strong><br><?php echo e($p["description"]); ?></p><?php endforeach; ?>
                <?php endif; ?>
                <h3>Skills</h3>
                <ul><?php foreach ($r["skills"] as $s): ?><li><?php echo e($s); ?></li><?php endforeach; ?></ul>
                <?php if (!empty($r["certifications"])): ?><h3>Certifications</h3>
                    <ul><?php foreach ($r["certifications"] as $c): ?><li><?php echo e($c); ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
                <?php if ($r["languages"] !== ""): ?><h3>Languages</h3><p><?php echo e($r["languages"]); ?></p><?php endif; ?>
            </article>
            <div class="result-box mx-auto no-print" style="max-width:820px">
                <h3 class="h5">Resume Strength: <?php echo (int)$percent; ?>%</h3>
                <div class="progress mb-3" style="height:10px"><div class="progress-bar bg-success" style="width:<?php echo (int)$percent; ?>%"></div></div>
                <?php if (empty($tips)): ?>
                    <p class="mb-0">Great work! Your resume is complete.</p>
                <?php else: ?>
                    <p class="mb-1">To make it stronger:</p>
                    <ul class="mb-0"><?php foreach ($tips as $tip): ?><li><?php echo e($tip); ?></li><?php endforeach; ?></ul>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="pb-5 no-print">
        <div class="container">
            <div class="cb-cta left">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h2>Resume Ready? Prepare For The Interview</h2>
                        <p>Practice common questions and build your confidence.</p>
                        <a href="interview-tips.php" class="btn btn-light btn-lg me-2 mb-2">Interview Tips</a>
                        <a href="resume-guide.php" class="btn btn-light-glass btn-lg mb-2">Read Resume Guide</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block"><img src="images/resources-growth.jpeg" alt="Career learning and professional growth"></div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
