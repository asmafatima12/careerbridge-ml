<?php
require __DIR__ . '/includes/init.php';
require_role('student');
$su = current_user();
$mine = student_applications($su['email']);
$cnt = array('sent' => count($mine), 'short' => 0, 'int' => 0);
foreach ($mine as $a) {
    if ($a['status'] === 'Shortlisted') $cnt['short']++;
    if ($a['status'] === 'Interview') $cnt['int']++;
}
$statVals = array($cnt['sent'], $cnt['short'], $cnt['int'], 0);
$statI = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Student Dashboard | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('dashboard'); ?>
<main>
    <div class="container py-4">
        <!-- Welcome -->
        <section class="cb-welcome mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="cb-eyebrow" style="background:rgba(255,255,255,.14);color:#a7f3e8"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Your career journey starts here</span>
                    <h1 class="mb-2"><span class="js-time-greeting">Welcome</span>, <?php echo e(first_name($su['name'])); ?>!</h1>
                    <p class="mb-4">Discover opportunities in your field, build your skills, and take the next step toward your dream career.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="jobs.php" class="btn btn-light btn-lg"><i class="fa-solid fa-magnifying-glass me-2"></i>Explore Opportunities</a>
                        <a href="my-applications.php" class="btn btn-light-glass btn-lg">My Applications <i class="fa-solid fa-arrow-right ms-2"></i></a>
                    </div>
                </div>
                <div class="col-lg-4 d-none d-lg-block"><img class="cb-welcome-img" src="images/internships-hero.jpeg" alt="Student starting a career"></div>
            </div>
        </section>

        <!-- Stats -->
        <section class="row g-3 mb-5">
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c5"><i class="fa-solid fa-paper-plane"></i></span><div><p>Applications Sent</p><h2><?php echo $statVals[$statI++]; ?></h2><small>Track your progress</small></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c2"><i class="fa-solid fa-user-check"></i></span><div><p>Shortlisted</p><h2><?php echo $statVals[$statI++]; ?></h2><small>Potential opportunities</small></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c9"><i class="fa-solid fa-calendar-check"></i></span><div><p>Interviews</p><h2><?php echo $statVals[$statI++]; ?></h2><small>Upcoming interviews</small></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c1"><i class="fa-solid fa-bookmark"></i></span><div><p>Saved Opportunities</p><h2><?php echo $statVals[$statI++]; ?></h2><small>Keep track of favorites</small></div></article></div>
        </section>

        <!-- Explore -->
        <section class="mb-5">
            <div class="mb-4"><span class="cb-eyebrow">Your career space</span><h2 class="h3 mb-1">Explore CareerBridge</h2><p class="text-muted mb-0">Everything you need to move forward in your career.</p></div>
            <div class="row g-4">
                <div class="col-md-6 col-xl-4"><a href="jobs.php" class="cb-card cb-feature"><span class="cb-icon c5"><i class="fa-solid fa-briefcase"></i></span><h3>Find Jobs</h3><p>Explore job opportunities that match your skills and career goals.</p><span class="cb-link">Browse Jobs <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="internships.php" class="cb-card cb-feature"><span class="cb-icon c1"><i class="fa-solid fa-user-graduate"></i></span><h3>Find Internships</h3><p>Gain practical experience and start building your professional career.</p><span class="cb-link">Explore Internships <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="companies.php" class="cb-card cb-feature"><span class="cb-icon c9"><i class="fa-solid fa-building"></i></span><h3>Explore Companies</h3><p>Discover organizations and learn more about potential employers.</p><span class="cb-link">View Companies <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="resources.php" class="cb-card cb-feature"><span class="cb-icon c2"><i class="fa-solid fa-book-open"></i></span><h3>Career Resources</h3><p>Improve your resume, interview skills, and professional knowledge.</p><span class="cb-link">Explore Resources <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="my-applications.php" class="cb-card cb-feature"><span class="cb-icon c4"><i class="fa-solid fa-file-circle-check"></i></span><h3>My Applications</h3><p>Keep track of your submitted applications and their current status.</p><span class="cb-link">Track Applications <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="resume-builder.php" class="cb-card cb-feature"><span class="cb-icon c6"><i class="fa-solid fa-file-pen"></i></span><h3>Resume Builder</h3><p>Turn your education, skills and experience into a clean resume.</p><span class="cb-link">Build Resume <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="ml-analysis.php" class="cb-card cb-feature"><span class="cb-icon c8"><i class="fa-solid fa-wand-magic-sparkles"></i></span><h3>AI Resume Analysis</h3><p>Upload your resume and see your skills, strengths and how to improve it.</p><span class="cb-link">Analyse Resume <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="ml-recommendations.php" class="cb-card cb-feature"><span class="cb-icon c2"><i class="fa-solid fa-bullseye"></i></span><h3>Recommended For You</h3><p>Jobs and internships ranked by how well they match your resume.</p><span class="cb-link">See Matches <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-4"><a href="ml-recommendations.php" class="cb-card cb-feature"><span class="cb-icon c3"><i class="fa-solid fa-chart-simple"></i></span><h3>Skill Gap</h3><p>Find out which skills you are missing for a job and how long they take to learn.</p><span class="cb-link">Check Skill Gap <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
            </div>
        </section>

        <!-- Tip (Task 2: change text on click, Task 9: jQuery hide/show) -->
        <div class="d-flex justify-content-end mb-2">
            <button type="button" id="toggleTipBox" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-eye-slash me-1"></i><span>Hide tip</span></button>
        </div>
        <section class="cb-tip" id="tipBox">
            <span class="cb-icon cb-icon-lg c3"><i class="fa-solid fa-lightbulb"></i></span>
            <div class="flex-grow-1"><span class="cb-chip amber">Career tip</span><h3 class="h5 mb-1" id="tipTitle">Small steps lead to big opportunities.</h3>
                <p class="mb-0 text-muted" id="tipText">Keep your resume updated, apply for relevant positions, and continue developing skills employers value.</p></div>
            <div class="d-flex flex-column gap-2">
                <button type="button" id="changeTipBtn" class="btn btn-primary"><i class="fa-solid fa-rotate me-2"></i>Change Tip</button>
                <a href="resources.php" class="btn btn-outline-primary">Learn More <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
        </section>

        <!-- Job-search checklist (Task 2 add/remove elements, Task 6 arrays + objects). The <li> items are created by script.js -->
        <section class="cb-card cb-card-body mt-4" id="todoApp" data-user="<?php echo (int)$su['id']; ?>">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div><span class="cb-eyebrow mb-1">My checklist</span><h2 class="h4 mb-0">Job-search to-do list</h2></div>
                <span class="cb-chip mb-0" id="todoCount">0 tasks</span>
            </div>
            <form id="todoForm" class="row g-2 mb-3" novalidate>
                <div class="col-md"><label class="visually-hidden" for="todoInput">New task</label>
                    <input type="text" class="form-control" id="todoInput" maxlength="80" placeholder="e.g. Update LinkedIn profile"></div>
                <div class="col-md-auto d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary" data-act="push"><i class="fa-solid fa-plus me-1"></i>Add (end)</button>
                    <button type="button" class="btn btn-outline-primary" data-act="unshift">Add (top)</button>
                </div>
            </form>
            <ul class="list-unstyled cb-todo mb-3" id="todoList"></ul>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-act="pop">Remove last</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-act="shift">Remove first</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-act="clearDone">Clear completed</button>
            </div>
        </section>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
