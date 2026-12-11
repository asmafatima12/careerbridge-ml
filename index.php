<?php
require __DIR__ . '/includes/init.php';
if (current_user()) { redirect(dashboard_url()); }

/* live numbers for the home page */
$homeStats = array(
    'Opportunities' => (int)q_one('SELECT COUNT(*) c FROM jobs')['c'],
    'Companies'     => (int)q_one('SELECT COUNT(*) c FROM companies')['c'],
    'Job Seekers'   => (int)q_one("SELECT COUNT(*) c FROM users WHERE role='student'")['c'],
    'Recruiters'    => (int)q_one("SELECT COUNT(*) c FROM users WHERE role='recruiter'")['c'],
);
$popular = array('Software Development', 'Accounting & Finance', 'Medical & Healthcare', 'Nursing', 'Teaching & Training', 'Sales & Marketing', 'Graphic Design',
    'Civil Engineering', 'Human Resources', 'Customer Service', 'Law & Legal', 'Hospitality & Tourism', 'Supply Chain & Logistics', 'Agriculture');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('CareerBridge - Jobs & Internships in Every Field'); ?>
</head>
<body>
<?php echo cb_header('home'); ?>

<main>
    <!-- HERO -->
    <section class="cb-hero">
        <div class="container position-relative" style="z-index:2">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="cb-eyebrow">Welcome to CareerBridge</span>
                    <h1 class="mb-3">Where Every Talent Meets <span>Opportunity.</span></h1>
                    <p class="lead mb-4">One place for jobs, internships and hiring in every field and every career, from healthcare and finance to teaching, engineering, design and technology.</p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a class="btn btn-light btn-lg" href="signup.php?role=student"><i class="fa-solid fa-graduation-cap me-2"></i>I'm a Student</a>
                        <a class="btn btn-light-glass btn-lg" href="signup.php?role=recruiter"><i class="fa-solid fa-building me-2"></i>I'm a Recruiter</a>
                    </div>
                    <p class="mb-3" style="color:rgba(255,255,255,.85)">Already have an account? <a class="fw-semibold text-white text-decoration-underline" href="login.php">Log in</a></p>
                    <div class="cb-hero-points d-flex flex-wrap">
                        <span><i class="fa-solid fa-circle-check"></i> All career fields</span>
                        <span><i class="fa-solid fa-circle-check"></i> Free to join</span>
                        <span><i class="fa-solid fa-circle-check"></i> Student &amp; recruiter dashboards</span>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="cb-hero-wrap">
                        <img class="cb-hero-img" src="images/home-hero.jpeg" alt="Students exploring career opportunities">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- STATS -->
    <section class="cb-overlap">
        <div class="container">
            <div class="cb-card reveal"><div class="row g-0 text-center">
                <?php foreach ($homeStats as $label => $n) { ?>
                <div class="col-6 col-md-3"><div class="cb-stat"><strong><?php echo (int)$n; ?></strong><span><?php echo e($label); ?></span></div></div>
                <?php } ?>
            </div></div>
        </div>
    </section>

    <!-- FIELDS -->
    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('Every career, one platform', 'Opportunities in Every Field', 'No matter what you studied or practise, and no matter what industry you hire in, CareerBridge has a place for you.'); ?>
            <div class="cb-fields reveal">
                <?php foreach ($popular as $cat) { $m = cb_cat_meta($cat); ?>
                <span class="cb-field"><span class="cb-icon <?php echo $m['cls']; ?>"><i class="fa-solid <?php echo $m['icon']; ?>"></i></span><?php echo e($cat); ?></span>
                <?php } ?>
                <span class="cb-field"><span class="cb-icon c8"><i class="fa-solid fa-ellipsis"></i></span>and many more</span>
            </div>
            <!-- Task 4 (mouseover / mouseout / click): script.js writes into these two elements -->
            <p id="fieldHint" class="cb-field-hint text-center" aria-live="polite">Hover over a career field to preview it, click to select it.</p>
            <p id="fieldSelected" class="cb-field-selected text-center" aria-live="polite"></p>
        </div>
    </section>

    <!-- QUICK START (Tasks 3, 5, 6, 8): all behaviour is in script.js -->
    <section class="cb-section" id="quickStart">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6 reveal">
                    <span class="cb-eyebrow">Try it now</span>
                    <h2 id="timeGreeting" class="mb-2">Welcome to CareerBridge!</h2>
                    <p class="text-muted mb-4">Tell us a little about yourself and we will suggest the best place to start. Nothing is saved or sent.</p>
                    <form id="userForm" class="cb-card cb-card-body" novalidate>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="name">Enter your name</label>
                                <input type="text" class="form-control" id="name" placeholder="e.g. ayesha khan" maxlength="40" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="interest">Career field</label>
                                <select class="form-select" id="interest"><option value="">Choose a field</option></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="level">Experience level</label>
                                <select class="form-select" id="level">
                                    <option value="">Choose a level</option>
                                    <option value="beginner">Beginner (student / fresher)</option>
                                    <option value="intermediate">Intermediate (1-3 years)</option>
                                    <option value="expert">Experienced (3+ years)</option>
                                </select>
                            </div>
                            <div class="col-12 d-grid d-sm-block">
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Show My Start Point</button>
                            </div>
                        </div>
                    </form>
                    <p id="greeting" class="cb-greeting mt-3 mb-0" aria-live="polite"></p>
                </div>
                <div class="col-lg-6 reveal d1">
                    <div class="cb-card cb-card-body">
                        <h3 class="h5 mb-1">Your career journey</h3>
                        <p class="text-muted small mb-4">The rocket moves to the stage that matches your experience level.</p>
                        <div class="cb-journey" id="journeyTrack">
                            <span class="cb-journey-rocket" id="journeyRocket"><i class="fa-solid fa-rocket"></i></span>
                        </div>
                        <div class="cb-journey-labels"><span>Beginner</span><span>Growing</span><span>Career-ready</span></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- STUDENTS -->
    <section class="cb-section cb-section-white" id="students">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6 order-lg-2">
                    <div class="cb-photo-frame reveal"><img class="cb-photo" style="height:430px" src="images/internships-hero.jpeg" alt="Student ready to start a career"></div>
                </div>
                <div class="col-lg-6 order-lg-1 reveal">
                    <span class="cb-eyebrow"><i class="fa-solid fa-graduation-cap me-1"></i> For students &amp; job seekers</span>
                    <h2 class="mb-3">Find the opportunity that fits your future</h2>
                    <p class="text-muted mb-4">Create a free student account and your personal dashboard opens up. Here is what you can do:</p>
                    <div class="cb-doitem"><span class="cb-icon c1"><i class="fa-solid fa-briefcase"></i></span><div><strong>Search jobs in your field</strong><span class="t">Filter by career field, city and job type.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c2"><i class="fa-solid fa-user-graduate"></i></span><div><strong>Apply for internships</strong><span class="t">Gain real experience and start building your career.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c9"><i class="fa-solid fa-building"></i></span><div><strong>Explore companies</strong><span class="t">Learn about employers before you apply.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c4"><i class="fa-solid fa-file-circle-check"></i></span><div><strong>Track your applications</strong><span class="t">See shortlisted, interview and rejected statuses.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c6"><i class="fa-solid fa-file-pen"></i></span><div><strong>Build your resume &amp; prepare</strong><span class="t">Resume builder, interview tips and skill guides.</span></div></div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a class="btn btn-primary btn-lg" href="signup.php?role=student">Sign Up as Student</a>
                        <a class="btn btn-outline-primary btn-lg" href="login.php">Student Login</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- RECRUITERS -->
    <section class="cb-section" id="recruiters">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <div class="cb-photo-frame reveal"><img class="cb-photo" style="height:430px" src="images/about-team.jpeg" alt="Recruiters and hiring team"></div>
                </div>
                <div class="col-lg-6 reveal">
                    <span class="cb-eyebrow"><i class="fa-solid fa-building me-1"></i> For recruiters &amp; employers</span>
                    <h2 class="mb-3">Hire the right people for any role</h2>
                    <p class="text-muted mb-4">Create a free recruiter account to open your hiring dashboard. Here is what you can do:</p>
                    <div class="cb-doitem"><span class="cb-icon c5"><i class="fa-solid fa-id-card"></i></span><div><strong>Create your company profile</strong><span class="t">Present your organisation with logo, details and culture.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c3"><i class="fa-solid fa-bullhorn"></i></span><div><strong>Post jobs and internships</strong><span class="t">Hire for any field: healthcare, finance, education, engineering and more.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c1"><i class="fa-solid fa-user-group"></i></span><div><strong>Review applicants</strong><span class="t">Read profiles, open resumes, shortlist or reject candidates.</span></div></div>
                    <div class="cb-doitem"><span class="cb-icon c2"><i class="fa-solid fa-calendar-check"></i></span><div><strong>Schedule interviews</strong><span class="t">Plan online or in-person interviews in one place.</span></div></div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <a class="btn btn-navy btn-lg" href="signup.php?role=recruiter">Sign Up as Recruiter</a>
                        <a class="btn btn-outline-primary btn-lg" href="login.php">Recruiter Login</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- HOW IT WORKS -->
    <section class="cb-section cb-section-white">
        <div class="container">
            <?php echo cb_section_title('How it works', 'Simple Steps, Whoever You Are'); ?>
            <div class="row g-4">
                <div class="col-lg-6 reveal">
                    <h3 class="h5 mb-3"><i class="fa-solid fa-graduation-cap text-success me-2"></i>Students &amp; job seekers</h3>
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">1</span><span class="cb-icon c1"><i class="fa-solid fa-user-plus"></i></span><h4 class="h6">Sign up free</h4><p class="small text-muted mb-0">Choose Student and join in a minute.</p></div></div>
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">2</span><span class="cb-icon c2"><i class="fa-solid fa-magnifying-glass"></i></span><h4 class="h6">Find your field</h4><p class="small text-muted mb-0">Search jobs and internships.</p></div></div>
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">3</span><span class="cb-icon c3"><i class="fa-solid fa-paper-plane"></i></span><h4 class="h6">Apply &amp; track</h4><p class="small text-muted mb-0">Follow every application.</p></div></div>
                    </div>
                </div>
                <div class="col-lg-6 reveal d1">
                    <h3 class="h5 mb-3"><i class="fa-solid fa-building text-primary me-2"></i>Recruiters &amp; employers</h3>
                    <div class="row g-3">
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">1</span><span class="cb-icon c5"><i class="fa-solid fa-id-card"></i></span><h4 class="h6">Company profile</h4><p class="small text-muted mb-0">Sign up as Recruiter.</p></div></div>
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">2</span><span class="cb-icon c4"><i class="fa-solid fa-bullhorn"></i></span><h4 class="h6">Post openings</h4><p class="small text-muted mb-0">Jobs or internships, any field.</p></div></div>
                        <div class="col-sm-4"><div class="cb-card cb-step"><span class="num">3</span><span class="cb-icon c6"><i class="fa-solid fa-user-check"></i></span><h4 class="h6">Review &amp; hire</h4><p class="small text-muted mb-0">Shortlist and interview.</p></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- PHOTO BAND -->
    <section class="cb-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4 reveal"><div class="cb-photo-card" style="height:260px"><img src="images/company-growth.jpeg" alt="Teams collaborating"><div class="cap">Teams that grow together<small>Employers from every industry</small></div></div></div>
                <div class="col-md-4 reveal d1"><div class="cb-photo-card" style="height:260px"><img src="images/career-advice.jpeg" alt="Career conversation"><div class="cap">Guidance that matters<small>Resources for every career</small></div></div></div>
                <div class="col-md-4 reveal d2"><div class="cb-photo-card" style="height:260px"><img src="images/resources-hero.jpeg" alt="Students learning together"><div class="cap">Learn, apply, grow<small>Your journey starts here</small></div></div></div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="pb-5">
        <div class="container">
            <div class="cb-cta reveal">
                <h2>Ready to take the next step?</h2>
                <p>Join CareerBridge today, whether you are looking for your first internship, a career change or your next great hire.</p>
                <a class="btn btn-light btn-lg me-2 mb-2" href="signup.php">Create Free Account</a>
                <a class="btn btn-light-glass btn-lg mb-2" href="login.php">Login</a>
            </div>
        </div>
    </section>
</main>

<?php echo cb_footer(); ?>
<script>
    /* Task 1 - inline JavaScript: welcome alert when the page loads (shown once per browser session) */
    try {
        if (!sessionStorage.getItem('cbWelcomed')) {
            sessionStorage.setItem('cbWelcomed', '1');
            alert('Welcome to CareerBridge!');
        }
    } catch (err) { /* storage blocked: skip the alert */ }
</script>
</body>
</html>
