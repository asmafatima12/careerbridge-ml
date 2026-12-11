<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');
$ru = current_user();
$co = company_by_recruiter($ru['id']);
if (!$co) {
    set_flash('error', 'Please create your company profile before posting a job or internship.');
    redirect('company-profile.php');
}
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$ej = null;
if ($editId) {
    $ej = q_one('SELECT * FROM jobs WHERE id = ? AND recruiter_id = ?', array($editId, $ru['id']));
    if (!$ej) {
        set_flash('error', 'That listing was not found in your account.');
        redirect('recruiter-dashboard.php');
    }
}
$profile = $co ? array('companyName' => $co['company_name'], 'location' => $co['location']) : array();
if (is_post()) {
    csrf_check();
    $f = array();
    foreach (array('jobTitle','companyName','opportunityType','employmentType','category','experience','location','workMode','minSalary','maxSalary','deadline','vacancies','duration') as $k) {
        $f[$k] = post($k);
    }
    foreach (array('description','skills','qualifications') as $k) {
        $f[$k] = isset($_POST[$k]) ? trim(strip_tags((string)$_POST[$k])) : '';
    }
    $undisclosed = isset($_POST['salaryUndisclosed']);
    $error = '';
    if ($f['jobTitle'] === '' || $f['companyName'] === '' || $f['location'] === '' || $f['description'] === '') {
        $error = 'Please fill in the title, company, location and description.';
    } elseif (!in_array($f['opportunityType'], array('job', 'internship'), true)) {
        $error = 'Please select the opportunity type.';
    } elseif ($f['employmentType'] === '' || $f['category'] === '' || $f['experience'] === '' || $f['workMode'] === '') {
        $error = 'Please complete all required dropdown fields.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['deadline']) || $f['deadline'] < date('Y-m-d')) {
        $error = 'Please select today or a future application deadline.';
    } elseif (!$undisclosed && $f['minSalary'] !== '' && $f['maxSalary'] !== '' && (float)$f['minSalary'] > (float)$f['maxSalary']) {
        $error = 'Minimum salary cannot be higher than maximum salary.';
    }
    if ($error === '') {
        if ($ej) {
            q('UPDATE jobs SET kind=?, title=?, description=?, location=?, job_type=?, work_mode=?, category=?, skills=?, experience=?, qualifications=?,
                min_salary=?, max_salary=?, salary_undisclosed=?, duration=?, vacancies=?, deadline=?, is_featured=? WHERE id=? AND recruiter_id=?', array(
                $f['opportunityType'], $f['jobTitle'], $f['description'], $f['location'], $f['employmentType'], $f['workMode'], $f['category'],
                $f['skills'], $f['experience'], $f['qualifications'], $f['minSalary'], $f['maxSalary'], $undisclosed ? 1 : 0, $f['duration'],
                $f['vacancies'], $f['deadline'], isset($_POST['featured']) ? 1 : 0, $ej['id'], $ru['id']));
            q('UPDATE applications SET title = ?, location = ?, kind = ? WHERE job_id = ?', array($f['jobTitle'], $f['location'], $f['opportunityType'], $ej['id']));
            set_flash('success', 'Your ' . $f['opportunityType'] . ' "' . $f['jobTitle'] . '" has been updated.');
            redirect('recruiter-dashboard.php');
        }
        q('INSERT INTO jobs (company_id, recruiter_id, kind, title, company_name, description, location, job_type, work_mode, category,
            skills, experience, qualifications, min_salary, max_salary, salary_undisclosed, duration, vacancies, deadline, is_featured)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array(
            $co['id'], $ru['id'], $f['opportunityType'], $f['jobTitle'], $co['company_name'], $f['description'], $f['location'],
            $f['employmentType'], $f['workMode'], $f['category'], $f['skills'], $f['experience'], $f['qualifications'],
            $f['minSalary'], $f['maxSalary'], $undisclosed ? 1 : 0, $f['duration'], $f['vacancies'], $f['deadline'], isset($_POST['featured']) ? 1 : 0));
        set_flash('success', 'Your ' . $f['opportunityType'] . ' "' . $f['jobTitle'] . '" has been published.');
        redirect('recruiter-dashboard.php');
    }
    set_flash('error', $error);
    fill_with($_POST);
} elseif ($ej) {
    fill_with(array('jobTitle' => $ej['title'], 'companyName' => $ej['company_name'], 'opportunityType' => $ej['kind'],
        'employmentType' => (string)$ej['job_type'], 'category' => (string)$ej['category'], 'experience' => (string)$ej['experience'],
        'location' => $ej['location'], 'workMode' => (string)$ej['work_mode'], 'minSalary' => (string)$ej['min_salary'],
        'maxSalary' => (string)$ej['max_salary'], 'deadline' => (string)$ej['deadline'], 'vacancies' => (string)$ej['vacancies'],
        'duration' => (string)$ej['duration'], 'description' => $ej['description'], 'skills' => (string)$ej['skills'],
        'qualifications' => (string)$ej['qualifications'], 'salaryUndisclosed' => $ej['salary_undisclosed'] ? 'on' : '',
        'featured' => $ej['is_featured'] ? '1' : ''));
} else {
    $pre = array();
    if (!empty($profile['companyName'])) $pre['companyName'] = $profile['companyName'];
    if (!empty($profile['location'])) $pre['location'] = $profile['location'];
    fill_with($pre);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head(($ej ? 'Edit Listing' : 'Post a Job') . ' | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('post'); ?>
<main>
    <?php echo cb_portal_head('Recruiter portal', $ej ? 'Edit Your Listing' : 'Post a Job or Internship',
        'Share a new opportunity from any industry and connect with talented students, graduates and professionals.', '', 'images/companies-hero.jpeg'); ?>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-xl-8">
                <section class="cb-card cb-form-card">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="cb-icon c6"><i class="fa-solid fa-briefcase"></i></span>
                        <div><h2 class="h4 mb-0">Opportunity Details</h2><p class="text-muted mb-0">Fields marked with * are required.</p></div>
                    </div>
                    <form action="post-job.php<?php echo $ej ? '?edit=' . (int)$ej['id'] : ''; ?>" method="post" id="postJobForm">

                        <h3 class="cb-form-title"><i class="fa-regular fa-clipboard"></i> Basic Information</h3>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="jobTitle">Job / Internship Title *</label>
                                <input type="text" class="form-control" id="jobTitle" name="jobTitle" placeholder="e.g. Marketing Executive, Staff Nurse, Site Engineer" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="companyName">Company Name *</label>
                                <input type="text" class="form-control" id="companyName" name="companyName" placeholder="Enter company name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="opportunityType">Opportunity Type *</label>
                                <select class="form-select" id="opportunityType" name="opportunityType" required>
                                    <option value="">Select type</option>
                                    <option value="job">Job</option>
                                    <option value="internship">Internship</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="employmentType">Employment Type *</label>
                                <select class="form-select" id="employmentType" name="employmentType" required>
                                    <option value="">Select employment type</option>
                                    <option>Full-time</option>
                                    <option>Part-time</option>
                                    <option>Contract</option>
                                    <option>Temporary</option>
                                    <option>Paid Internship</option>
                                    <option>Unpaid Internship</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="category">Career Field / Category *</label>
                                <select class="form-select" id="category" name="category" required><?php echo cb_category_options('Select category', false); ?></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="experience">Experience Required *</label>
                                <select class="form-select" id="experience" name="experience" required>
                                    <option value="">Select experience</option>
                                    <option>Fresh Graduate / No Experience</option>
                                    <option>Less than 1 year</option>
                                    <option>1–2 years</option>
                                    <option>3–5 years</option>
                                    <option>5+ years</option>
                                </select>
                            </div>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-location-dot"></i> Location &amp; Work Mode</h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="location">Location *</label>
                                <input type="text" class="form-control" id="location" name="location" placeholder="e.g. Lahore, Pakistan" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="workMode">Work Mode *</label>
                                <select class="form-select" id="workMode" name="workMode" required>
                                    <option value="">Select work mode</option>
                                    <option>On-site</option>
                                    <option>Remote</option>
                                    <option>Hybrid</option>
                                </select>
                            </div>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-money-bill-wave"></i> Compensation</h3>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="minSalary">Minimum Monthly Pay (PKR)</label>
                                <input type="number" class="form-control" id="minSalary" name="minSalary" min="0" placeholder="e.g. 30000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="maxSalary">Maximum Monthly Pay (PKR)</label>
                                <input type="number" class="form-control" id="maxSalary" name="maxSalary" min="0" placeholder="e.g. 60000">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="salaryUndisclosed" name="salaryUndisclosed">
                                    <label class="form-check-label" for="salaryUndisclosed">Do not display the salary / stipend</label>
                                </div>
                            </div>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-solid fa-align-left"></i> Description &amp; Requirements</h3>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="description">Opportunity Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="6" placeholder="Describe the role, daily responsibilities and what the candidate will learn or do..." required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="skills">Required Skills *</label>
                                <textarea class="form-control" id="skills" name="skills" rows="3" placeholder="e.g. MS Excel, communication, patient care, AutoCAD, teaching" required></textarea>
                                <div class="form-text">Separate skills with commas.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="qualifications">Education / Qualifications</label>
                                <textarea class="form-control" id="qualifications" name="qualifications" rows="3" placeholder="e.g. Bachelor's degree in a relevant field (one point per line)"></textarea>
                            </div>
                        </div>

                        <h3 class="cb-form-title"><i class="fa-regular fa-calendar"></i> Application Deadline</h3>
                        <div class="row g-3">
                            <div class="col-md-6 col-xl-3">
                                <label class="form-label" for="deadline">Last Date to Apply *</label>
                                <input type="date" class="form-control" id="deadline" name="deadline" required>
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <label class="form-label" for="vacancies">Number of Vacancies</label>
                                <input type="number" class="form-control" id="vacancies" name="vacancies" min="1" placeholder="e.g. 3">
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <label class="form-label" for="duration">Duration (internships)</label>
                                <input type="text" class="form-control" id="duration" name="duration" placeholder="e.g. 3 months">
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <label class="form-label d-block" for="featured">Featured listing</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="featured" name="featured" value="1">
                                    <label class="form-check-label" for="featured">Show in Featured</label>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-5">
                            <a href="recruiter-dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="reset" class="btn btn-outline-primary"><i class="fa-solid fa-rotate-left me-2"></i>Clear Form</button>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-2"></i><?php echo $ej ? 'Save Changes' : 'Publish Opportunity'; ?></button>
                        </div>
                    </form>
                </section>
            </div>
            <div class="col-xl-4"><aside class="cb-card cb-side reveal"><img src="images/career-advice.jpeg" alt="Hiring conversation"><div class="cb-card-body"><h3 class="h5 mb-3">Tips for a great posting</h3><ul><li><i class="fa-solid fa-circle-check"></i><span>Use a clear title that candidates search for, like "Staff Nurse" or "Accounts Officer".</span></li><li><i class="fa-solid fa-circle-check"></i><span>Pick the right career field so the right people find you.</span></li><li><i class="fa-solid fa-circle-check"></i><span>List real responsibilities and the skills you need.</span></li><li><i class="fa-solid fa-circle-check"></i><span>Mention pay when you can. Posts with pay get more applicants.</span></li><li><i class="fa-solid fa-circle-check"></i><span>Set a realistic deadline and number of vacancies.</span></li></ul></div></aside></div>
        </div>
    </div>
</main>
<?php echo cb_footer(); ?>
<script>
    const deadlineInput = document.getElementById("deadline");
    const today = new Date();
    const localToday = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().split("T")[0];
    deadlineInput.min = localToday;
    document.getElementById("postJobForm").addEventListener("submit", function(event) {
        if (deadlineInput.value < localToday) {
            event.preventDefault();
            alert("Please select today or a future application deadline.");
        }
    });
</script>
</body>
</html>
