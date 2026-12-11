<?php
require __DIR__ . '/includes/init.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('About Us - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header(''); ?>
<main>
    <?php echo cb_page_hero('About CareerBridge', 'Connecting Talent With Opportunity.',
        'CareerBridge is a career platform designed to help students, graduates and professionals from every field discover opportunities and develop the skills they need for their future.',
        'images/about-hero.jpeg', 'Professionals working together'); ?>

    <section class="cb-section">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="cb-eyebrow">Who we are</span>
                    <h2>About CareerBridge</h2>
                    <p class="text-muted">CareerBridge is created to make the career discovery process easier and more accessible. We bring jobs, internships, companies and career resources together in one platform, for every profession.</p>
                    <p class="text-muted">Whether you are looking for your first internship, searching for a new job or developing professional skills, CareerBridge helps you take the next step with confidence. Employers from any industry can find the right people too.</p>
                </div>
                <div class="col-lg-6"><img class="img-fluid rounded-4 shadow" src="images/about-team.jpeg" alt="CareerBridge team"></div>
            </div>
        </div>
    </section>

    <section class="cb-section cb-section-white">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6"><article class="cb-card cb-card-body p-4"><span class="cb-icon cb-icon-lg c6 mb-3"><i class="fa-solid fa-bullseye"></i></span><h2 class="h4">Our Mission</h2>
                    <p class="text-muted mb-0">Our mission is to connect people with meaningful career opportunities while providing useful resources that support professional growth.</p></article></div>
                <div class="col-md-6"><article class="cb-card cb-card-body p-4"><span class="cb-icon cb-icon-lg c5 mb-3"><i class="fa-solid fa-rocket"></i></span><h2 class="h4">Our Vision</h2>
                    <p class="text-muted mb-0">Our vision is to create a simple and trusted platform where individuals can discover opportunities and build successful careers.</p></article></div>
            </div>
        </div>
    </section>

    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('What we offer', 'Everything You Need For Your Career Journey', 'CareerBridge brings essential career tools and opportunities together in one convenient place.'); ?>
            <div class="row g-4">
                <div class="col-sm-6 col-lg-3"><article class="cb-card cb-card-body text-center"><span class="cb-icon cb-icon-lg c1 mb-3"><i class="fa-solid fa-briefcase"></i></span><h3 class="h5">Job Opportunities</h3><p class="text-muted mb-0">Explore job opportunities from different companies and industries.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="cb-card cb-card-body text-center"><span class="cb-icon cb-icon-lg c2 mb-3"><i class="fa-solid fa-user-graduate"></i></span><h3 class="h5">Internships</h3><p class="text-muted mb-0">Discover internships that help students gain practical experience.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="cb-card cb-card-body text-center"><span class="cb-icon cb-icon-lg c9 mb-3"><i class="fa-solid fa-building"></i></span><h3 class="h5">Company Profiles</h3><p class="text-muted mb-0">Learn about companies and explore their available career opportunities.</p></article></div>
                <div class="col-sm-6 col-lg-3"><article class="cb-card cb-card-body text-center"><span class="cb-icon cb-icon-lg c4 mb-3"><i class="fa-solid fa-book-open"></i></span><h3 class="h5">Career Resources</h3><p class="text-muted mb-0">Access guides and useful resources for resumes, interviews and skill development.</p></article></div>
            </div>
        </div>
    </section>

    <section class="cb-section cb-section-white">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="cb-eyebrow">Why CareerBridge</span>
                    <h2>Your Career Journey, All In One Place.</h2>
                    <p class="text-muted">CareerBridge brings opportunities and career guidance together so you can spend less time searching and more time preparing for your future.</p>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i>Easy access to jobs and internships in every field</li>
                        <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i>Career resources for professional growth</li>
                        <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i>Company information in one place</li>
                        <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i>Simple and user-friendly experience</li>
                    </ul>
                </div>
                <div class="col-lg-6"><img class="img-fluid rounded-4 shadow" src="images/career-future.jpeg" alt="Professional career growth"></div>
            </div>
        </div>
    </section>

<?php
$cbS = array(
    'Students' => (int)q_one("SELECT COUNT(*) c FROM users WHERE role='student'")['c'],
    'Recruiters' => (int)q_one("SELECT COUNT(*) c FROM users WHERE role='recruiter'")['c'],
    'Companies' => (int)q_one("SELECT COUNT(*) c FROM companies")['c'],
    'Jobs Posted' => (int)q_one("SELECT COUNT(*) c FROM jobs WHERE kind='job'")['c'],
    'Internships' => (int)q_one("SELECT COUNT(*) c FROM jobs WHERE kind='internship'")['c'],
    'Applications' => (int)q_one("SELECT COUNT(*) c FROM applications")['c'],
);
?>
    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('CareerBridge in numbers', 'Our Growing Community'); ?>
            <div class="cb-card"><div class="row g-0 text-center">
                <?php foreach ($cbS as $label => $n) { echo '<div class="col-6 col-md-4 col-xl-2"><div class="cb-stat"><strong>' . $n . '</strong><span>' . e($label) . '</span></div></div>'; } ?>
            </div></div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="cb-cta">
                <h2>Ready To Start Your Career Journey?</h2>
                <p>Join CareerBridge and take your next step, whether you are a student, a job seeker or a recruiter.</p>
                <a href="<?php echo cb_cta_url(); ?>" class="btn btn-light btn-lg"><?php echo current_user() ? 'Explore Opportunities' : 'Create Free Account'; ?></a>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
