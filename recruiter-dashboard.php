<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');
$ru = current_user();
$rApps = recruiter_applications($ru['email']);
$rShort = 0;
foreach ($rApps as $a) { if ($a['status'] === 'Shortlisted') $rShort++; }
$rVals = array(count(recruiter_jobs($ru['email'])), count($rApps), $rShort, count(recruiter_interviews($ru['email'])));
$rI = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Recruiter Dashboard | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('dashboard'); ?>
<main>
    <div class="container py-4">
        <section class="cb-welcome mb-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="cb-eyebrow" style="background:rgba(255,255,255,.14);color:#a7f3e8"><i class="fa-solid fa-briefcase me-1"></i> Recruiter portal</span>
                    <h1 class="mb-2"><span class="js-time-greeting">Welcome</span>, <?php echo e(first_name($ru['name'])); ?>!</h1>
                    <p class="mb-4">Find talented candidates for any role, manage your postings, review applications and build your dream team with CareerBridge.</p>
                    <a href="post-job.php" class="btn btn-light btn-lg"><i class="fa-solid fa-plus me-2"></i>Post a New Job</a>
                </div>
                <div class="col-lg-4 d-none d-lg-block"><img class="cb-welcome-img" src="images/about-team.jpeg" alt="Hiring team"></div>
            </div>
        </section>

        <section class="row g-3 mb-5">
            <div class="col-6 col-xl-3"><div class="cb-card cb-stat-tile"><span class="cb-icon c5"><i class="fa-solid fa-briefcase"></i></span><div><p>Active Job Posts</p><h2><?php echo $rVals[$rI++]; ?></h2><small>Currently published jobs</small></div></div></div>
            <div class="col-6 col-xl-3"><div class="cb-card cb-stat-tile"><span class="cb-icon c1"><i class="fa-solid fa-file-lines"></i></span><div><p>Total Applications</p><h2><?php echo $rVals[$rI++]; ?></h2><small>Applications received</small></div></div></div>
            <div class="col-6 col-xl-3"><div class="cb-card cb-stat-tile"><span class="cb-icon c9"><i class="fa-solid fa-star"></i></span><div><p>Shortlisted</p><h2><?php echo $rVals[$rI++]; ?></h2><small>Potential candidates</small></div></div></div>
            <div class="col-6 col-xl-3"><div class="cb-card cb-stat-tile"><span class="cb-icon c2"><i class="fa-solid fa-calendar-check"></i></span><div><p>Scheduled Interviews</p><h2><?php echo $rVals[$rI++]; ?></h2><small>Upcoming interviews</small></div></div></div>
        </section>

        <section class="mb-5">
            <div class="mb-4"><h2 class="h3 mb-1">Manage Your Hiring</h2><p class="text-muted mb-0">Everything you need to find and hire the right talent.</p></div>
            <div class="row g-4">
                <div class="col-md-6 col-xl-3"><a href="company-profile.php" class="cb-card cb-feature"><span class="cb-icon c5"><i class="fa-solid fa-building"></i></span><h3>Company Profile</h3><p>Add your company details, logo, description and contact information.</p><span class="cb-link">Manage Profile <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-3"><a href="post-job.php" class="cb-card cb-feature"><span class="cb-icon c2"><i class="fa-solid fa-circle-plus"></i></span><h3>Post Jobs &amp; Internships</h3><p>Publish new opportunities with details, skills, requirements and deadlines.</p><span class="cb-link">Create a Post <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-3"><a href="manage-applicants.php" class="cb-card cb-feature"><span class="cb-icon c1"><i class="fa-solid fa-user-group"></i></span><h3>Manage Applicants</h3><p>Review applications, view resumes and shortlist or reject candidates.</p><span class="cb-link">View Applicants <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
                <div class="col-md-6 col-xl-3"><a href="schedule-interview.php" class="cb-card cb-feature"><span class="cb-icon c9"><i class="fa-solid fa-calendar-days"></i></span><h3>Interview Scheduling</h3><p>Arrange interview dates, times, modes and candidate details.</p><span class="cb-link">Schedule Interview <i class="fa-solid fa-arrow-right ms-1"></i></span></a></div>
            </div>
        </section>

        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                <div><h2 class="h3 mb-1">Your Recent Job Posts</h2><p class="text-muted mb-0">Keep track of your published opportunities.</p></div>
                <a href="post-job.php" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-plus me-1"></i>Add New Post</a>
            </div>
            <div class="cb-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover cb-table">
                        <thead><tr><th>Job Title</th><th>Type</th><th>Applicants</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
<?php
$myJobs = recruiter_jobs($ru['email']);
usort($myJobs, function ($x, $y) { return (int)$y['id'] - (int)$x['id']; });
foreach (array_slice($myJobs, 0, 10) as $mj) {
    $cnt = (int)q_one('SELECT COUNT(*) c FROM applications WHERE job_id = ?', array((int)$mj['id']))['c'];
    $closed = $mj['deadline'] !== '' && $mj['deadline'] < date('Y-m-d');
?>
                            <tr>
                                <td><strong><?php echo e($mj['title']); ?></strong><small><?php echo e($mj['category']); ?></small></td>
                                <td><?php echo $mj['kind'] === 'internship' ? 'Internship' : e($mj['employment']); ?></td>
                                <td><?php echo $cnt; ?></td>
                                <td><span class="job-status <?php echo $closed ? 'review' : 'published'; ?>"><?php echo $closed ? 'Closed' : 'Published'; ?></span></td>
                                <td class="text-nowrap">
                                    <a href="manage-applicants.php" class="btn btn-sm btn-outline-primary">View</a>
                                    <a href="post-job.php?edit=<?php echo (int)$mj['id']; ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                </td>
                            </tr>
<?php } ?>
<?php if (!$myJobs) { ?>
                            <tr><td colspan="5"><div class="empty-state py-4"><i class="fa-regular fa-folder-open"></i>You have not posted any job or internship yet.</div></td></tr>
<?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="mb-5">
            <div class="mb-4"><span class="cb-eyebrow">Hire smarter</span><h2 class="h3 mb-1">Build the Team You Need</h2><p class="text-muted mb-0">From healthcare to finance, education to engineering, find candidates across every field.</p></div>
            <div class="row g-4">
                <div class="col-md-4"><div class="cb-photo-card" style="height:240px"><img src="images/companies-hero.jpeg" alt="Team meeting"><div class="cap">Collaborative teams<small>Hire people who work well together</small></div></div></div>
                <div class="col-md-4"><div class="cb-photo-card" style="height:240px"><img src="images/career-advice.jpeg" alt="Interview discussion"><div class="cap">Meaningful interviews<small>Meet candidates and find the right fit</small></div></div></div>
                <div class="col-md-4"><div class="cb-photo-card" style="height:240px"><img src="images/company-growth.jpeg" alt="Growing company"><div class="cap">Grow your company<small>Every great business starts with great people</small></div></div></div>
            </div>
        </section>

        <section class="cb-cta left">
            <div class="row align-items-center g-3">
                <div class="col-lg-8"><h2 class="h3">Ready to find your next great hire?</h2><p class="mb-0">Post an opportunity and connect with talented students, graduates and professionals.</p></div>
                <div class="col-lg-4 text-lg-end"><a href="post-job.php" class="btn btn-light btn-lg">Post an Opportunity <i class="fa-solid fa-arrow-right ms-2"></i></a></div>
            </div>
        </section>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
