<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
fill_with($_GET);
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Companies - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('companies'); ?>

<main>
    <?php echo cb_page_hero('Discover employers', 'Explore Companies Across Every Industry',
        'Learn about organisations, see what they do and discover the jobs and internships they offer.',
        'images/companies-hero.jpeg', 'Professionals in a company office',
        '<a href="#company-list" class="btn btn-primary btn-lg">Browse Companies</a>'); ?>

    <section class="cb-overlap">
        <div class="container">
            <form class="cb-card cb-card-body" method="get" action="companies.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl-4">
                        <label class="form-label" for="company-name">Company Name</label>
                        <input type="text" class="form-control" id="company-name" name="company-name" placeholder="e.g. ABC Hospital, XYZ Traders">
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="company-location">Location</label>
                        <input type="text" class="form-control" id="company-location" name="company-location" placeholder="e.g. Lahore">
                    </div>
                    <div class="col-md-8 col-xl-3">
                        <label class="form-label" for="company-industry">Industry</label>
                        <select class="form-select" id="company-industry" name="company-industry"><?php echo cb_industry_options('All Industries'); ?></select>
                    </div>
                    <div class="col-md-4 col-xl-2 d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2"></i>Search</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="cb-section" id="company-list">
        <div class="container">
            <?php echo cb_section_title('Featured companies', 'Explore Companies', 'Learn about organisations and discover opportunities that match your career goals.'); ?>
            <div class="row g-4">
<?php ob_start(); ?>
<?php echo cb_listing(company_cards(), ob_get_clean(), 'company-card', array('company-name','company-location','company-industry'), 'No companies available yet.'); ?>
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="cb-cta left">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h2>Find A Company That Matches Your Goals</h2>
                        <p>Explore organisations, discover opportunities and take the next step in your career journey.</p>
                        <a href="jobs.php" class="btn btn-light btn-lg">Explore Job Opportunities</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block"><img src="images/company-growth.jpeg" alt="Professional team and career growth"></div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php echo cb_footer(); ?>
</body>
</html>
