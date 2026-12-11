<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
// ------------------------------------------------------------
// Resume Guide - CareerBridge (HTML + PHP only, no database)
// ------------------------------------------------------------

$page_title = "Resume Guide";

// Paste a YouTube video ID here (example: "dQw4w9WgXcQ").
// Leave empty "" to hide the video section.
$video_id = "";

// Guide sections (displayed with a loop)
$guide_sections = [
    [
        "title" => "1. Choose the Right Format",
        "text"  => "Keep your resume to one page if you are a student or fresher. Use a clean layout, readable font and consistent spacing.",
        "points" => [
            "Use reverse-chronological order (latest first)",
            "Save and send as PDF to keep formatting safe",
            "Use a professional file name, e.g. Ali-Khan-Resume.pdf"
        ]
    ],
    [
        "title" => "2. Write a Strong Summary",
        "text"  => "Start with 2-3 lines that explain who you are, your main skills and the role you are looking for.",
        "points" => [
            "Mention your degree and field of study",
            "Highlight 2-3 key skills",
            "State your career goal clearly"
        ]
    ],
    [
        "title" => "3. Show Education & Projects",
        "text"  => "If you have little work experience, your education, projects and certifications are your strongest points.",
        "points" => [
            "List degree, institute and year",
            "Add academic or personal projects with results",
            "Include online courses and certificates"
        ]
    ],
    [
        "title" => "4. List Relevant Skills",
        "text"  => "Match your skills to the job description. Separate professional skills from soft skills.",
        "points" => [
            "Professional: MS Excel, accounting software, patient care, AutoCAD, coding, design tools, etc.",
            "Soft: Communication, teamwork, time management",
            "Do not list skills you cannot explain in an interview"
        ]
    ],
    [
        "title" => "5. Proofread Everything",
        "text"  => "Spelling mistakes can cost you an interview. Read your resume twice and ask a friend to review it.",
        "points" => [
            "Check spelling and grammar",
            "Verify phone number and email address",
            "Use the same date format everywhere"
        ]
    ]
];

// Resume self-check list
$checklist = [
    1 => "My resume is one page long",
    2 => "I included my phone number and professional email",
    3 => "I wrote a short professional summary",
    4 => "I listed my education with dates",
    5 => "I added projects or experience with results",
    6 => "I listed skills relevant to the job",
    7 => "I proofread for spelling and grammar mistakes",
    8 => "I saved my resume as a PDF"
];

// Process checklist form
$score = null;
$total = count($checklist);
$feedback = "";
$missing = [];
$selected = [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["check_resume"])) {
    $selected = isset($_POST["items"]) && is_array($_POST["items"]) ? array_map("intval", $_POST["items"]) : [];
    $selected = array_values(array_unique(array_intersect($selected, array_keys($checklist))));
    $score = count($selected);

    foreach ($checklist as $id => $label) {
        if (!in_array($id, $selected, true)) {
            $missing[] = $label;
        }
    }

    if ($score === $total) {
        $feedback = "Excellent! Your resume is ready to send.";
    } elseif ($score >= 5) {
        $feedback = "Good job! A few improvements and you are ready.";
    } else {
        $feedback = "Your resume needs more work. Follow the guide above and try again.";
    }
}

// e() helper comes from includes/init.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head($page_title . ' - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
    <?php echo cb_page_hero('Resources • Resume', 'Resume Guide', 'Learn how to create a clear, professional and job-ready resume that highlights your skills and experience, whatever your field.',
        'images/resume-guide.jpeg', 'Resume writing guide', '<a href="#guide-steps" class="btn btn-primary btn-lg">Start Learning</a>'); ?>

    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('Did you know?', 'Recruiters Spend Only Seconds On A Resume', 'A clean, focused resume helps recruiters find your best qualities quickly. Follow the five steps below.'); ?>
            <div class="row g-4" id="guide-steps">
                <?php foreach ($guide_sections as $i => $section): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="cb-card cb-card-body hover">
                        <span class="cb-icon c<?php echo ($i % 9) + 1; ?> mb-3"><i class="fa-solid fa-<?php echo $i + 1; ?>"></i></span>
                        <h2 class="h5"><?php echo e($section["title"]); ?></h2>
                        <p class="text-muted"><?php echo e($section["text"]); ?></p>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($section["points"] as $point): ?>
                            <li><?php echo e($point); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="cb-section cb-section-white">
        <div class="container">
            <?php echo cb_section_title('Example', 'Sample Resume Layout', 'Use this simple structure as a starting point.'); ?>
            <div class="resume-sheet">
                <h3 class="mt-0">FULL NAME</h3>
                <p class="text-muted">Phone | Email | City | LinkedIn / Portfolio</p>
                <hr>
                <h4 class="h6">Professional Summary</h4>
                <p>Motivated graduate seeking an entry-level role where I can apply my skills and grow professionally.</p>
                <h4 class="h6">Education</h4>
                <p>Bachelor's Degree - University Name (Year - Year)</p>
                <h4 class="h6">Experience / Projects</h4>
                <p>Role or Project Name - Short description of what you did and the result.</p>
                <h4 class="h6">Skills</h4>
                <p>Professional Skills | Soft Skills | Languages</p>
                <h4 class="h6">Certifications</h4>
                <p class="mb-0">Course Name - Provider (Year)</p>
            </div>
        </div>
    </section>

    <?php if ($video_id !== ""): ?>
    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('Watch &amp; learn', 'Video Tutorial: How To Write A Resume'); ?>
            <div class="ratio ratio-16x9"><iframe src="https://www.youtube.com/embed/<?php echo e($video_id); ?>" title="Resume writing tutorial" allowfullscreen></iframe></div>
        </div>
    </section>
    <?php endif; ?>

    <section class="cb-section" id="resume-check">
        <div class="container">
            <?php echo cb_section_title('Self check', 'Is Your Resume Ready?', 'Tick everything you have done and check your score.'); ?>
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <div class="cb-card cb-form-card">
                        <form method="post" action="resume-guide.php#resume-check">
                            <?php foreach ($checklist as $id => $label): ?>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="items[]" id="chk<?php echo (int)$id; ?>" value="<?php echo (int)$id; ?>" <?php echo in_array($id, $selected, true) ? "checked" : ""; ?>>
                                <label class="form-check-label" for="chk<?php echo (int)$id; ?>"><?php echo e($label); ?></label>
                            </div>
                            <?php endforeach; ?>
                            <button type="submit" name="check_resume" class="btn btn-primary mt-2">Check My Resume</button>
                        </form>
                        <?php if ($score !== null): ?>
                        <div class="result-box">
                            <h3 class="h5">Your Score: <?php echo (int)$score; ?> / <?php echo (int)$total; ?> (<?php echo round(($score / $total) * 100); ?>%)</h3>
                            <div class="progress mb-3" style="height:10px"><div class="progress-bar bg-success" style="width:<?php echo round(($score / $total) * 100); ?>%"></div></div>
                            <p><strong><?php echo e($feedback); ?></strong></p>
                            <?php if (!empty($missing)): ?>
                            <p class="mb-1">Still to improve:</p>
                            <ul class="mb-0">
                                <?php foreach ($missing as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="cb-cta left">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h2>Ready To Build Your Resume?</h2>
                        <p>Use our Resume Builder to organize your education, skills and experience.</p>
                        <a href="resume-builder.php" class="btn btn-light btn-lg me-2 mb-2">Open Resume Builder</a>
                        <a href="resources.php" class="btn btn-light-glass btn-lg mb-2">Back To Resources</a>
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
