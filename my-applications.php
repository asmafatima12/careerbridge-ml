<?php
require __DIR__ . '/includes/init.php';
require_role('student');
fill_with($_GET);
$su = current_user();
$allApps = student_applications($su['email']);
$total = count($allApps); $review = 0; $interviews = 0; $short = 0; $rej = 0;
$ivs = student_interviews($su['email']);
foreach ($allApps as $a) {
    if ($a['status'] === 'Under Review' || $a['status'] === 'Pending') $review++;
    if ($a['status'] === 'Shortlisted') $short++;
    if ($a['status'] === 'Rejected') $rej++;
    if ($a['status'] === 'Interview') $interviews++;
}
$filter = isset($_GET['status']) ? (string)$_GET['status'] : '';
$filterMap = array('Applied' => 'Pending', 'Pending' => 'Pending', 'Under Review' => 'Under Review', 'Shortlisted' => 'Shortlisted',
                   'Interview Scheduled' => 'Interview', 'Rejected' => 'Rejected', 'Hired' => 'Hired');
$shown = array();
foreach ($allApps as $a) {
    if ($filter === '' || !isset($filterMap[$filter]) || $a['status'] === $filterMap[$filter]) $shown[] = $a;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('My Applications | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('applications'); ?>
<main>
    <?php echo cb_portal_head('Student portal', 'My Applications', 'Track the progress of the jobs and internships you have applied for.',
        '<a href="jobs.php" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2"></i>Explore Jobs</a>'); ?>
    <div class="container pb-5">
        <section class="row g-3 mb-4">
            <div class="col-6 col-lg"><article class="cb-card cb-stat-tile"><span class="cb-icon c5"><i class="fa-solid fa-paper-plane"></i></span><div><p>Total</p><strong><?php echo sprintf('%02d', $total); ?></strong></div></article></div>
            <div class="col-6 col-lg"><article class="cb-card cb-stat-tile"><span class="cb-icon c3"><i class="fa-solid fa-hourglass-half"></i></span><div><p>Pending / Review</p><strong><?php echo sprintf('%02d', $review); ?></strong></div></article></div>
            <div class="col-6 col-lg"><article class="cb-card cb-stat-tile"><span class="cb-icon c2"><i class="fa-solid fa-star"></i></span><div><p>Shortlisted</p><strong><?php echo sprintf('%02d', $short); ?></strong></div></article></div>
            <div class="col-6 col-lg"><article class="cb-card cb-stat-tile"><span class="cb-icon c7"><i class="fa-solid fa-circle-xmark"></i></span><div><p>Rejected</p><strong><?php echo sprintf('%02d', $rej); ?></strong></div></article></div>
            <div class="col-12 col-lg"><article class="cb-card cb-stat-tile"><span class="cb-icon c8"><i class="fa-solid fa-calendar-check"></i></span><div><p>Interviews</p><strong><?php echo sprintf('%02d', $interviews); ?></strong></div></article></div>
        </section>

        <section class="cb-card overflow-hidden">
            <div class="p-4 d-flex flex-wrap justify-content-between align-items-end gap-3">
                <div><h2 class="h4 mb-1">Your applications</h2><p class="text-muted mb-0">Your submitted applications and their current status.</p></div>
                <div style="min-width:230px"><label class="form-label" for="student-status-filter">Filter by status</label>
                    <select class="form-select" id="student-status-filter" name="status" onchange="window.location='my-applications.php?status='+encodeURIComponent(this.value)">
                        <option>All applications</option><option>Applied</option><option>Under Review</option><option>Shortlisted</option><option>Interview Scheduled</option><option>Rejected</option><option>Hired</option>
                    </select></div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover cb-table">
                    <thead><tr><th>Opportunity</th><th>Company</th><th>Date applied</th><th>Status</th><th>Next step</th></tr></thead>
                    <tbody>
            <?php foreach ($shown as $a) { ?>
                    <tr>
                        <td><strong><?php echo e($a['title']); ?></strong><small><?php echo $a['kind'] === 'internship' ? 'Internship' : 'Job'; ?> &middot; <?php echo e($a['location']); ?></small></td>
                        <td><?php echo e($a['company']); ?></td>
                        <td><?php echo e($a['date']); ?></td>
                        <td><span class="cb-status <?php echo status_class_student($a['status']); ?>"><?php echo e(status_label_student($a['status'])); ?></span></td>
                        <td><?php
                if ($a['status'] === 'Shortlisted') echo 'Check your email';
                elseif ($a['status'] === 'Interview') { $m = array(); foreach ($ivs as $iv) { if ($iv['job'] === $a['title']) { $m = $iv; } } echo $m ? e($m['date'] . ' ' . $m['time'] . ' · ' . $m['type'] . ' · ' . ($m['type'] === 'Online' ? $m['meeting_link'] : $m['location'])) : 'Interview scheduled'; }
                elseif ($a['status'] === 'Rejected') echo 'Explore other roles';
                else echo 'Wait for update'; ?></td>
                    </tr>
            <?php } ?>
            <?php if (!$shown) { ?>
                    <tr><td colspan="5"><div class="empty-state py-4"><i class="fa-regular fa-folder-open"></i>No applications yet. <a href="jobs.php">Explore jobs</a> or <a href="internships.php">internships</a> and apply.</div></td></tr>
            <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
