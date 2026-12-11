<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
fill_with($_GET);
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Jobs - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('jobs'); ?>

<main>
    <?php echo cb_page_hero('Career opportunities', 'Find Your Dream Job', 'Explore job openings in every field and find a position that matches your skills, interests and career goals.',
        'images/job-hero.jpeg', 'People working in a professional environment'); ?>

    <!-- Search & filter -->
    <section class="cb-overlap">
        <div class="container">
            <form class="cb-card cb-card-body" method="get" action="jobs.php">
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="job-title">Job Title</label>
                        <input type="text" class="form-control" id="job-title" name="job-title" placeholder="e.g. Accountant, Teacher, Developer">
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label" for="location">Location</label>
                        <input type="text" class="form-control" id="location" name="location" placeholder="e.g. Lahore">
                    </div>
                    <div class="col-md-6 col-xl-2">
                        <label class="form-label" for="job-type">Job Type</label>
                        <select class="form-select" id="job-type" name="job-type">
                            <option>All Types</option>
                            <option>Full-time</option>
                            <option>Part-time</option>
                            <option>Contract</option>
                            <option>Temporary</option>
                            <option>Remote</option>
                            <option>Hybrid</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label" for="category">Career Field</label>
                        <select class="form-select" id="category" name="category"><?php echo cb_category_options('All Categories'); ?></select>
                    </div>
                    <div class="col-xl-2 d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2"></i>Search Jobs</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Listings -->
    <section class="cb-section">
        <div class="container">
            <?php echo cb_section_title('Latest opportunities', 'Available Jobs', 'Openings from companies looking for talented people in every industry.'); ?>
            <div class="row g-4">
<?php ob_start(); ?>
<?php echo cb_listing(posted_cards('job'), ob_get_clean(), 'job-list-card', array('job-title','location','job-type','category'), 'No jobs available yet.'); ?>
            </div>
        </div>
    </section>
</main>

<?php echo cb_footer(); ?>
</body>
</html>
