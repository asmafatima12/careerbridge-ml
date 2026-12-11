<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
fill_with($_GET);
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Internships - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('internships'); ?>

<main>
    <?php echo cb_page_hero('Start your career journey', 'Find Your Perfect Internship',
        'Gain practical experience, develop your skills and take your first step toward a successful career in any field.',
        'images/internships-hero.jpeg', 'Students starting their internship journey',
        '<a href="#internship-list" class="btn btn-primary btn-lg">Explore Internships</a>'); ?>

    <section class="cb-overlap">
        <div class="container">
            <form class="cb-card cb-card-body" method="get" action="internships.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="internship-title">Internship Title</label>
                        <input type="text" class="form-control" id="internship-title" name="internship-title" placeholder="e.g. Marketing, Nursing, Design">
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label" for="internship-location">Location</label>
                        <input type="text" class="form-control" id="internship-location" name="internship-location" placeholder="e.g. Lahore">
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label" for="internship-type">Internship Type</label>
                        <select class="form-select" id="internship-type" name="internship-type">
                            <option>All Types</option>
                            <option>On-site</option>
                            <option>Remote</option>
                            <option>Hybrid</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="internship-category">Career Field</label>
                        <select class="form-select" id="internship-category" name="internship-category"><?php echo cb_category_options('All Categories'); ?></select>
                    </div>
                    <div class="col-xl-2 d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2"></i>Search</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <section class="cb-section" id="internship-list">
        <div class="container">
            <?php echo cb_section_title('Latest internships', 'Available Internships', 'Internships designed to help you gain practical knowledge and real experience.'); ?>
            <div class="row g-4">
<?php ob_start(); ?>
<?php echo cb_listing(posted_cards('internship'), ob_get_clean(), 'internship-list-card', array('internship-title','internship-location','internship-type','internship-category'), 'No internships available yet.'); ?>
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="cb-cta left">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h2>Ready To Gain Real-World Experience?</h2>
                        <p>Explore internships, develop your skills and take the next step toward your dream career.</p>
                        <a href="signup.php" class="btn btn-light btn-lg">Create Your Account</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block"><img src="images/internship-growth.jpeg" alt="Career growth and learning"></div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php echo cb_footer(); ?>
</body>
</html>
