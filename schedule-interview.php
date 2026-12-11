<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');
$ru = current_user();
$rApps = recruiter_applications($ru['email']);
$candNames = array();
foreach ($rApps as $a) { $candNames[$a['name']] = true; }
$staticJobs = array('Frontend Developer', 'Web Development Intern', 'UI/UX Designer');
$jobOpts = array();
foreach (recruiter_jobs($ru['email']) as $j) { $jobOpts[$j['title']] = true; }
foreach ($rApps as $a) { $jobOpts[$a['title']] = true; }
foreach ($staticJobs as $t) { unset($jobOpts[$t]); }
// Coming from "Schedule Interview" button on Manage Applicants: pre-fill candidate info
if (!is_post() && isset($_GET['application_id'])) {
    $pre = null;
    foreach ($rApps as $a) {
        if ((string)$a['id'] === (string)(int)$_GET['application_id']) { $pre = $a; break; }
    }
    if (!$pre) {
        set_flash('error', 'Applicant not found.');
        redirect('manage-applicants.php');
    }
    if ($pre['status'] !== 'Shortlisted') {
        set_flash('error', 'Please shortlist this candidate first, then you can schedule the interview.');
        redirect('manage-applicants.php');
    }
    $candNames[$pre['name']] = true;
    $jobOpts[$pre['title']] = true;
    fill_with(array('candidateName' => $pre['name'], 'candidateEmail' => $pre['user_email'], 'interviewJob' => $pre['title']));
}
if (is_post()) {
    csrf_check();
    $f = array();
    foreach (array('candidateName','candidateEmail','interviewJob','interviewType','interviewDate','interviewTime','interviewDuration','interviewerName','meetingLink','interviewLocation') as $k) {
        $f[$k] = post($k);
    }
    $f['interviewNotes'] = isset($_POST['interviewNotes']) ? trim(strip_tags((string)$_POST['interviewNotes'])) : '';
    $error = '';
    if ($f['candidateName'] === '' || $f['interviewJob'] === '' || $f['interviewerName'] === '') {
        $error = 'Please select the candidate, opportunity and enter the interviewer name.';
    } elseif (!filter_var($f['candidateEmail'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid candidate email address.';
    } elseif (!in_array($f['interviewType'], array('Online', 'In-Person'), true)) {
        $error = 'Please select the interview type.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['interviewDate']) || $f['interviewDate'] < date('Y-m-d')) {
        $error = 'Please select today or a future date.';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $f['interviewTime'])) {
        $error = 'Please select the interview time.';
    } elseif ($f['interviewType'] === 'Online' && !filter_var($f['meetingLink'], FILTER_VALIDATE_URL)) {
        $error = 'Please enter a valid online meeting link.';
    } elseif ($f['interviewType'] === 'In-Person' && $f['interviewLocation'] === '') {
        $error = 'Please enter the interview location.';
    }
    if ($error === '') {
        $app = q_one('SELECT a.id FROM applications a JOIN users u ON u.id = a.user_id
            WHERE LOWER(u.name) = ? AND a.title = ? AND (a.recruiter_id IS NULL OR a.recruiter_id = ?)',
            array(strtolower($f['candidateName']), $f['interviewJob'], $ru['id']));
        q('INSERT INTO interviews (recruiter_id, application_id, candidate_name, candidate_email, job_title, type, interview_date, interview_time,
            duration, interviewer, meeting_link, location, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', array(
            $ru['id'], $app ? $app['id'] : null, $f['candidateName'], strtolower($f['candidateEmail']), $f['interviewJob'], $f['interviewType'],
            $f['interviewDate'], $f['interviewTime'], (int)$f['interviewDuration'], $f['interviewerName'], $f['meetingLink'],
            $f['interviewLocation'], $f['interviewNotes']));
        if ($app) { q("UPDATE applications SET status = 'Interview' WHERE id = ?", array($app['id'])); }
        set_flash('success', 'Interview scheduled for ' . $f['candidateName'] . '.');
        redirect('schedule-interview.php');
    }
    set_flash('error', $error);
    fill_with($_POST);
}
$ivList = recruiter_interviews($ru['email']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Schedule Interview | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('interviews'); ?>
<main>
    <?php echo cb_portal_head('Recruiter portal', 'Schedule Interviews', 'Plan interviews, coordinate with candidates and take the next step toward finding the right talent.', '', 'images/interview-tips.jpeg'); ?>

    <div class="container pb-5">
        <section class="row g-3 mb-4">
            <div class="col-md-4"><article class="cb-card cb-stat-tile"><span class="cb-icon c5"><i class="fa-solid fa-calendar-days"></i></span><div><p>Total Scheduled</p><h2 id="totalScheduled">0</h2></div></article></div>
            <div class="col-md-4"><article class="cb-card cb-stat-tile"><span class="cb-icon c1"><i class="fa-solid fa-video"></i></span><div><p>Online Interviews</p><h2 id="onlineCount">0</h2></div></article></div>
            <div class="col-md-4"><article class="cb-card cb-stat-tile"><span class="cb-icon c9"><i class="fa-solid fa-building"></i></span><div><p>In-Person Interviews</p><h2 id="inPersonCount">0</h2></div></article></div>
        </section>

        <div class="row g-4">
            <!-- Form -->
            <div class="col-xl-7">
                <section class="cb-card cb-form-card">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="cb-icon c2"><i class="fa-solid fa-calendar-plus"></i></span>
                        <div><h2 class="h4 mb-0">Schedule a New Interview</h2><p class="text-muted mb-0">Enter the details below to arrange an interview.</p></div>
                    </div>
                    <form id="interviewForm" method="post" action="schedule-interview.php" data-server="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="candidateName">Candidate Name *</label>
                                <select class="form-select" id="candidateName" name="candidateName" required>
                                    <option value="">Select candidate</option>
                                    <?php foreach (array_keys($candNames) as $cn) { echo '<option value="' . e($cn) . '">' . e($cn) . '</option>'; } ?>
                                    <option value="Ayesha Malik">Ayesha Malik</option>
                                    <option value="Sana Iqbal">Sana Iqbal</option>
                                    <option value="Hassan Ahmed">Hassan Ahmed</option>
                                    <option value="Ali Raza">Ali Raza</option>
                                    <option value="Usman Tariq">Usman Tariq</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="candidateEmail">Candidate Email *</label>
                                <input type="email" class="form-control" id="candidateEmail" name="candidateEmail" placeholder="candidate@example.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="interviewJob">Job / Internship *</label>
                                <select class="form-select" id="interviewJob" name="interviewJob" required>
                                    <option value="">Select opportunity</option>
                                    <?php foreach (array_keys($jobOpts) as $jt) { echo '<option>' . e($jt) . '</option>'; } ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="interviewType">Interview Type *</label>
                                <select class="form-select" id="interviewType" name="interviewType" required>
                                    <option value="">Select interview type</option>
                                    <option value="Online">Online</option>
                                    <option value="In-Person">In-Person</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="interviewDate">Interview Date *</label>
                                <input type="date" class="form-control" id="interviewDate" name="interviewDate" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="interviewTime">Interview Time *</label>
                                <input type="time" class="form-control" id="interviewTime" name="interviewTime" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="interviewDuration">Duration *</label>
                                <select class="form-select" id="interviewDuration" name="interviewDuration" required>
                                    <option value="15">15 minutes</option>
                                    <option value="30" selected>30 minutes</option>
                                    <option value="45">45 minutes</option>
                                    <option value="60">60 minutes</option>
                                    <option value="90">90 minutes</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="interviewerName">Interviewer Name *</label>
                                <input type="text" class="form-control" id="interviewerName" name="interviewerName" placeholder="Enter interviewer name" required>
                            </div>
                            <div class="col-12" id="meetingLinkField">
                                <label class="form-label" for="meetingLink">Meeting Link *</label>
                                <input type="url" class="form-control" id="meetingLink" name="meetingLink" placeholder="https://meet.google.com/...">
                                <div class="form-text">Enter a valid online meeting link.</div>
                            </div>
                            <div class="col-12" id="locationField" hidden>
                                <label class="form-label" for="interviewLocation">Interview Location *</label>
                                <input type="text" class="form-control" id="interviewLocation" name="interviewLocation" placeholder="Office address or meeting room">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="interviewNotes">Interview Notes</label>
                                <textarea class="form-control" id="interviewNotes" name="interviewNotes" rows="4" placeholder="Interview agenda, preparation instructions, or additional details..."></textarea>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                            <button type="reset" class="btn btn-outline-secondary"><i class="fa-solid fa-rotate-left me-2"></i>Clear Form</button>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-check me-2"></i>Schedule Interview</button>
                        </div>
                    </form>
                </section>
            </div>

            <!-- Upcoming -->
            <div class="col-xl-5">
                <section class="cb-card cb-form-card">
                    <h2 class="h4 mb-1">Upcoming Interviews</h2>
                    <p class="text-muted mb-4">Keep track of your scheduled candidate meetings.</p>
                    <div id="interviewList">
                        <?php foreach ($ivList as $iv) { $online = ($iv['type'] === 'Online'); ?>
                        <article class="cb-card cb-applicant schedule-interview-card" data-type="<?php echo e($iv['type']); ?>">
                            <div class="d-flex gap-3">
                                <div class="cb-date-box"><i class="fa-regular fa-calendar"></i><?php echo e(date('d M Y', strtotime($iv['date']))); ?></div>
                                <div class="flex-grow-1">
                                    <h3 class="h6 mb-2"><?php echo e($iv['candidate']); ?></h3>
                                    <p><i class="fa-solid fa-briefcase"></i> <?php echo e($iv['job']); ?></p>
                                    <p><i class="fa-regular fa-clock"></i> <?php echo e(date('h:i A', strtotime($iv['time']))); ?> &middot; <?php echo (int)$iv['duration']; ?> minutes</p>
                                    <span class="cb-chip <?php echo $online ? 'alt' : 'amber'; ?>"><i class="fa-solid <?php echo $online ? 'fa-video' : 'fa-building'; ?> me-1"></i><?php echo e($iv['type']); ?></span>
                                    <p class="small"><?php echo $online ? 'Meeting: ' . e($iv['meeting_link']) : 'Location: ' . e($iv['location']); ?></p>
                                    <p class="small">Interviewer: <?php echo e($iv['interviewer']); ?></p>
                                    <?php if ($iv['notes'] !== '') { ?><p class="small">Notes: <?php echo e($iv['notes']); ?></p><?php } ?>
                                    <form method="post" action="cancel-interview.php" class="mt-2" onsubmit="return confirm('Cancel this interview?');">
                                        <input type="hidden" name="id" value="<?php echo e($iv['id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                        <?php } ?>
                    </div>
                    <div class="empty-state" id="emptyInterviews" hidden><i class="fa-regular fa-calendar"></i>No interviews scheduled yet. Use the form to schedule one.</div>
                </section>
            </div>
        </div>

        <section class="cb-tip mt-4">
            <span class="cb-icon c3"><i class="fa-solid fa-circle-info"></i></span>
            <p class="mb-0"><strong>Reminder:</strong> Confirm the interview details and share the meeting link or location with the candidate before the interview.</p>
        </section>
    </div>
</main>
<?php echo cb_footer(); ?>
<script>
    const interviewForm = document.getElementById("interviewForm");
    const interviewType = document.getElementById("interviewType");
    const meetingLink = document.getElementById("meetingLink");
    const interviewLocation = document.getElementById("interviewLocation");
    const meetingLinkField = document.getElementById("meetingLinkField");
    const locationField = document.getElementById("locationField");
    const interviewList = document.getElementById("interviewList");
    const today = new Date();
    const localToday = [today.getFullYear(), String(today.getMonth() + 1).padStart(2, "0"), String(today.getDate()).padStart(2, "0")].join("-");
    const dateInput = document.getElementById("interviewDate");
    dateInput.min = localToday;

    function updateInterviewMode() {
        const isOnline = interviewType.value === "Online";
        const isInPerson = interviewType.value === "In-Person";
        meetingLinkField.hidden = !isOnline;
        locationField.hidden = !isInPerson;
        meetingLink.required = isOnline;
        interviewLocation.required = isInPerson;
    }
    function updateInterviewStatistics() {
        const cards = Array.from(interviewList.querySelectorAll(".schedule-interview-card"));
        document.getElementById("totalScheduled").textContent = cards.length;
        document.getElementById("onlineCount").textContent = cards.filter(c => c.dataset.type === "Online").length;
        document.getElementById("inPersonCount").textContent = cards.filter(c => c.dataset.type === "In-Person").length;
        document.getElementById("emptyInterviews").hidden = cards.length !== 0;
    }
    interviewType.addEventListener("change", updateInterviewMode);
    interviewForm.addEventListener("reset", () => setTimeout(() => { updateInterviewMode(); dateInput.min = localToday; }, 0));
    interviewForm.addEventListener("submit", function(event) {
        if (!interviewForm.reportValidity()) { event.preventDefault(); }
    });
    updateInterviewMode();
    updateInterviewStatistics();
</script>
</body>
</html>
