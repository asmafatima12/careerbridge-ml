<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
$co = isset($_GET['id']) ? q_one('SELECT * FROM companies WHERE id = ?', array((int)$_GET['id'])) : null;
$coJobs = $co ? q_all('SELECT * FROM jobs WHERE company_id = ? ORDER BY is_featured DESC, id DESC', array($co['id'])) : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Company Details | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('companies'); ?>
<main>
<?php if ($co) { ?>
    <section class="cb-detail-hero">
        <div class="container">
            <a class="btn btn-light-glass btn-sm mb-4" href="companies.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to Companies</a>
            <div class="d-flex flex-wrap align-items-center gap-4">
                <?php if ($co['logo']) { ?><img class="cb-company-logo" style="width:110px;height:110px" src="<?php echo e($co['logo']); ?>" alt="<?php echo e($co['company_name']); ?>"><?php } else { ?><div class="cb-company-initial" style="width:110px;height:110px;font-size:2rem"><?php echo e(strtoupper(substr($co['company_name'], 0, 2))); ?></div><?php } ?>
                <div>
                    <span class="cb-chip"><?php echo e($co['industry']); ?></span>
                    <h1 class="mb-2"><?php echo e($co['company_name']); ?></h1>
                    <p class="mb-0"><i class="fa-solid fa-location-dot me-2"></i><?php echo e($co['location']); ?></p>
                </div>
            </div>
        </div>
    </section>
    <section class="cb-section pt-4">
        <div class="container">
            <div class="row g-4" style="margin-top:-2.4rem">
                <div class="col-lg-8">
                    <div class="cb-card cb-card-body cb-detail-body p-4 p-md-5">
                        <h2>About</h2>
                        <p><?php echo nl2br(e($co['description'])); ?></p>
                        <h2>Open Positions</h2>
                        <?php foreach ($coJobs as $j) { $mj = cb_cat_meta($j['category']); ?>
                        <a href="opportunity.php?id=<?php echo (int)$j['id']; ?>" class="cb-cat mb-3">
                            <span class="cb-icon <?php echo $mj['cls']; ?>"><i class="fa-solid <?php echo $mj['icon']; ?>"></i></span>
                            <span><?php echo e($j['title']); ?><small><?php echo $j['kind'] === 'job' ? 'Job' : 'Internship'; ?> &middot; <?php echo e($j['location']); ?><?php echo $j['is_featured'] ? ' &middot; Featured' : ''; ?></small></span>
                        </a>
                        <?php } ?>
                        <?php if (!$coJobs) { ?><p class="text-muted">No open jobs or internships right now.</p><?php } ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <aside class="cb-card cb-summary">
                        <h2 class="h5 mb-2">Company Details</h2>
                        <div class="cb-summary-item"><i class="fa-solid fa-industry"></i><div><strong>Industry</strong><p><?php echo e($co['industry']); ?></p></div></div>
                        <div class="cb-summary-item"><i class="fa-solid fa-users"></i><div><strong>Size</strong><p><?php echo e($co['company_size']); ?></p></div></div>
                        <div class="cb-summary-item"><i class="fa-solid fa-calendar"></i><div><strong>Founded</strong><p><?php echo e($co['founded_year']); ?></p></div></div>
                        <div class="cb-summary-item"><i class="fa-solid fa-globe"></i><div><strong>Website</strong><p><?php echo e($co['website']); ?></p></div></div>
                        <div class="cb-summary-item"><i class="fa-solid fa-envelope"></i><div><strong>Email</strong><p><?php echo e($co['email']); ?></p></div></div>
                        <div class="cb-summary-item"><i class="fa-solid fa-phone"></i><div><strong>Phone</strong><p><?php echo e($co['phone']); ?></p></div></div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
<?php } else { ?>
    <?php echo cb_page_hero('Company profile', 'Explore a Company', 'Learn about the organisations on CareerBridge and explore their opportunities.',
        'images/companies-hero.jpeg', 'Explore a Company', '<a class="btn btn-light-glass" href="companies.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to Companies</a>'); ?>
    <section class="cb-section"><div class="container"><div class="empty-state"><i class="fa-regular fa-building"></i><p class="fw-semibold">Company not found.</p>
        <a class="btn btn-primary" href="companies.php">Browse Companies</a></div></div></section>
<?php } ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
