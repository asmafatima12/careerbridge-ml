<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');
$ru = current_user();
$rApps = recruiter_applications($ru['email']);
$jobTitles = array();
foreach ($rApps as $a) { $jobTitles[$a['title']] = true; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Manage Applicants | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('manage'); ?>
<main>
    <?php echo cb_portal_head('Recruiter portal', 'Manage Applicants', 'Review candidates, explore their skills and experience, and find the right talent for your team.',
        '<a href="post-job.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2"></i>Post New Opportunity</a>', 'images/about-team.jpeg'); ?>

    <div class="container pb-5">
        <!-- Statistics -->
        <section class="row g-3 mb-4">
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c5"><i class="fa-solid fa-users"></i></span><div><p>Total Applicants</p><h2 id="totalApplicants">0</h2></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c2"><i class="fa-solid fa-user-check"></i></span><div><p>Shortlisted</p><h2 id="shortlistedCount">0</h2></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c9"><i class="fa-solid fa-clock"></i></span><div><p>Under Review</p><h2 id="reviewCount">0</h2></div></article></div>
            <div class="col-6 col-xl-3"><article class="cb-card cb-stat-tile"><span class="cb-icon c1"><i class="fa-solid fa-calendar-check"></i></span><div><p>Interview Stage</p><h2 id="interviewCount">0</h2></div></article></div>
        </section>

        <!-- Applicants -->
        <section class="cb-card cb-card-body">
            <div class="mb-3"><h2 class="h4 mb-1">Candidate Applications</h2><p class="text-muted mb-0">Review applications submitted for your opportunities.</p></div>

            <div class="row g-2 mb-4">
                <div class="col-lg-6">
                    <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="search" class="form-control" id="applicantSearch" placeholder="Search by name, email or skill..." aria-label="Search applicants"></div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <select class="form-select" id="jobFilter" aria-label="Filter by opportunity">
                        <option value="all">All Opportunities</option>
                        <?php foreach (array_keys($jobTitles) as $t) { echo '<option value="' . e($t) . '">' . e($t) . '</option>'; } ?>
                    </select>
                </div>
                <div class="col-md-6 col-lg-3">
                    <select class="form-select" id="statusFilter" aria-label="Filter by status">
                        <option value="all">All Statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Under Review">Under Review</option>
                        <option value="Shortlisted">Shortlisted</option>
                        <option value="Interview">Interview</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
            </div>

            <div id="applicantsList">
                <?php foreach ($rApps as $a) {
                    $words = preg_split('/\s+/', trim($a['name']));
                    $ini = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                    $cls = strtolower(str_replace(' ', '-', $a['status']));
                ?>
                <article class="cb-card cb-applicant manage-applicant-card"
                         data-name="<?php echo e($a['name']); ?>"
                         data-email="<?php echo e($a['user_email']); ?>"
                         data-skills="<?php echo e($a['skills']); ?>"
                         data-job="<?php echo e($a['title']); ?>"
                         data-status="<?php echo e($a['status']); ?>">
                    <div class="d-flex gap-3">
                        <div class="cb-avatar manage-applicant-avatar"><?php echo e($ini); ?></div>
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <h3 class="h5 mb-0"><?php echo e($a['name']); ?></h3>
                                <span class="cb-status manage-applicant-status status-<?php echo e($cls); ?>"><?php echo e($a['status']); ?></span>
                            </div>
                            <div class="row">
                                <div class="col-lg-6">
                                    <p><i class="fa-regular fa-envelope"></i> <?php echo e($a['user_email']); ?></p>
                                    <p><i class="fa-solid fa-phone"></i> <?php echo e($a['phone']); ?></p>
                                    <p><i class="fa-solid fa-briefcase"></i> <?php echo e($a['title']); ?> &middot; <?php echo e($a['company']); ?></p>
                                    <p><i class="fa-regular fa-calendar"></i> Applied on <?php echo e($a['date']); ?></p>
                                </div>
                                <div class="col-lg-6">
                                    <p><i class="fa-solid fa-screwdriver-wrench"></i> <?php echo e($a['skills']); ?></p>
                                    <p><i class="fa-solid fa-graduation-cap"></i> <?php echo e($a['education']); ?></p>
                                    <?php if ($a['experience'] !== '' && $a['experience'] !== null) { ?><p><i class="fa-solid fa-business-time"></i> <?php echo e($a['experience']); ?></p><?php } ?>
                                    <?php if (!empty($a['resume'])) { ?><p><a href="<?php echo e($a['resume']); ?>" target="_blank"><i class="fa-solid fa-file-lines"></i> View resume</a></p><?php } ?>
                                </div>
                            </div>
                            <form method="post" action="update-status.php" class="d-flex flex-wrap gap-2 mt-2">
                                <input type="hidden" name="id" value="<?php echo e($a['id']); ?>">
                                <button type="submit" name="status" value="Under Review" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-eye me-1"></i> Review</button>
                                <button type="submit" name="status" value="Shortlisted" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-check me-1"></i> Shortlist</button>
                                <button type="submit" name="status" value="Rejected" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-xmark me-1"></i> Reject</button>
                                <?php if ($a['status'] === 'Shortlisted') { ?>
                                <a href="schedule-interview.php?application_id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-success"><i class="fa-solid fa-calendar-plus me-1"></i> Schedule Interview</a>
                                <?php } else { ?>
                                <button type="button" class="btn btn-sm btn-outline-success schedule-locked" data-status="<?php echo e($a['status']); ?>"><i class="fa-solid fa-calendar-plus me-1"></i> Schedule Interview</button>
                                <?php } ?>
                            </form>
                        </div>
                    </div>
                </article>
                <?php } ?>
                <?php if (!$rApps) { ?>
                <div class="empty-state"><i class="fa-regular fa-folder-open"></i><p class="fw-semibold mb-0">No applications received yet. When candidates apply, they will appear here.</p></div>
                <?php } ?>
            </div>
            <p class="empty-state" id="noApplicantsMessage" hidden>No applicants match your search. Try another keyword or filter.</p>
        </section>

        <section class="cb-tip mt-4">
            <span class="cb-icon c3"><i class="fa-solid fa-circle-info"></i></span>
            <p class="mb-0"><strong>Recruiter tip:</strong> Review each candidate's skills and experience before making a hiring decision.</p>
        </section>
    </div>
</main>
<?php echo cb_footer(); ?>
<script>
    const applicantCards = Array.from(document.querySelectorAll(".manage-applicant-card"));
    const searchInput = document.getElementById("applicantSearch");
    const jobFilter = document.getElementById("jobFilter");
    const statusFilter = document.getElementById("statusFilter");

    function refreshApplicants() {
        const search = searchInput.value.toLowerCase().trim();
        const selectedJob = jobFilter.value;
        const selectedStatus = statusFilter.value;
        let visibleCount = 0;
        applicantCards.forEach(card => {
            const searchableText = [card.dataset.name, card.dataset.email, card.dataset.skills, card.dataset.job].join(" ").toLowerCase();
            const visible = searchableText.includes(search)
                && (selectedJob === "all" || card.dataset.job === selectedJob)
                && (selectedStatus === "all" || card.dataset.status === selectedStatus);
            card.hidden = !visible;
            if (visible) visibleCount++;
        });
        document.getElementById("noApplicantsMessage").hidden = visibleCount !== 0 || applicantCards.length === 0;
    }

    function updateStatistics() {
        const countStatus = status => applicantCards.filter(card => card.dataset.status === status).length;
        document.getElementById("totalApplicants").textContent = applicantCards.length;
        document.getElementById("shortlistedCount").textContent = countStatus("Shortlisted");
        document.getElementById("reviewCount").textContent = countStatus("Under Review");
        document.getElementById("interviewCount").textContent = countStatus("Interview");
    }

    document.querySelectorAll(".schedule-locked").forEach(btn => {
        btn.addEventListener("click", () => {
            alert(btn.dataset.status === "Interview"
                ? "An interview has already been scheduled for this candidate."
                : "Please shortlist this candidate first, then you can schedule the interview.");
        });
    });

    searchInput.addEventListener("input", refreshApplicants);
    jobFilter.addEventListener("change", refreshApplicants);
    statusFilter.addEventListener("change", refreshApplicants);
    updateStatistics();
</script>
</body>
</html>
