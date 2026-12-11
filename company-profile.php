<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');
$ru = current_user();
$key = strtolower($ru['email']);
$row = company_by_recruiter($ru['id']);
$profile = $row ? array('companyName' => $row['company_name'], 'industry' => $row['industry'], 'companyEmail' => $row['email'],
    'companyPhone' => $row['phone'], 'companyWebsite' => $row['website'], 'companySize' => $row['company_size'], 'location' => $row['location'],
    'foundedYear' => $row['founded_year'], 'companyDescription' => $row['description'], 'logo' => $row['logo']) : array();
if (is_post()) {
    csrf_check();
    $fields = array('companyName','industry','companyEmail','companyPhone','companyWebsite','companySize','location','foundedYear');
    $new = array();
    foreach ($fields as $k) { $new[$k] = post($k); }
    $new['companyDescription'] = isset($_POST['companyDescription']) ? trim(strip_tags((string)$_POST['companyDescription'])) : '';
    $new['logo'] = isset($profile['logo']) ? $profile['logo'] : '';
    $error = '';
    if ($new['companyName'] === '') {
        $error = 'Company name is required.';
    } elseif ($new['companyEmail'] !== '' && !filter_var($new['companyEmail'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid company email address.';
    } elseif ($new['foundedYear'] !== '' && (!ctype_digit($new['foundedYear']) || (int)$new['foundedYear'] < 1800 || (int)$new['foundedYear'] > (int)date('Y'))) {
        $error = 'Please enter a valid founded year.';
    }
    if ($error === '' && isset($_FILES['companyLogo']) && $_FILES['companyLogo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['companyLogo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true) || $_FILES['companyLogo']['size'] > 2 * 1024 * 1024
            || @getimagesize($_FILES['companyLogo']['tmp_name']) === false) {
            $error = 'Logo must be a JPG, PNG or WEBP image under 2 MB.';
        } else {
            if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0777, true); }
            $fileName = 'logo_' . md5($key) . '.' . $ext;
            if (move_uploaded_file($_FILES['companyLogo']['tmp_name'], UPLOAD_DIR . $fileName)) {
                $new['logo'] = 'uploads/' . $fileName;
            } else {
                $error = 'Could not save the logo. Please try again.';
            }
        }
    }
    if ($error === '') {
        $row = company_by_recruiter($ru['id']);   // re-check saved record: update, never duplicate
        $p = array($new['companyName'], $new['logo'], $new['industry'], $new['location'], $new['companyWebsite'], $new['companyEmail'],
            $new['companyPhone'], $new['companyDescription'], $new['foundedYear'] === '' ? null : (int)$new['foundedYear'], $new['companySize']);
        if ($row) {
            q('UPDATE companies SET company_name=?, logo=?, industry=?, location=?, website=?, email=?, phone=?, description=?, founded_year=?, company_size=? WHERE recruiter_id=?', array_merge($p, array($ru['id'])));
        } else {
            q('INSERT INTO companies (company_name, logo, industry, location, website, email, phone, description, founded_year, company_size, recruiter_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)', array_merge($p, array($ru['id'])));
        }
        q('UPDATE jobs SET company_id = (SELECT id FROM companies WHERE recruiter_id = ?), company_name = ? WHERE recruiter_id = ?', array($ru['id'], $new['companyName'], $ru['id']));
        set_flash('success', $row ? 'Company profile updated successfully.' : 'Company profile created successfully.');
        redirect('company-profile.php');
    }
    set_flash('error', $error);
    fill_with($_POST);
} else {
    fill_with(isset($_GET['edit']) ? $profile : array());
}
$exists = (bool)$row;
$editing = !$exists || isset($_GET['edit']) || is_post();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Company Profile | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('profile'); ?>
<main>
    <?php echo cb_portal_head('Recruiter portal', 'Company Profile', 'Introduce your company to talented students, graduates and professionals looking for opportunities.', '', 'images/company-growth.jpeg'); ?>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-xl-8">
        <?php if (!$editing) { ?>
                <section class="cb-card cb-form-card">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <?php if ($row['logo']) { ?><img class="cb-company-logo" src="<?php echo e($row['logo']); ?>" alt="Logo"><?php } else { ?><span class="cb-icon cb-icon-lg c5"><i class="fa-solid fa-building"></i></span><?php } ?>
                        <div><h2 class="h3 mb-1"><?php echo e($row['company_name']); ?></h2><p class="text-muted mb-0">Your saved company profile, as students see it.</p></div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-industry"></i><div><strong>Industry</strong><p><?php echo e($row['industry']); ?></p></div></div></div>
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-location-dot"></i><div><strong>Location</strong><p><?php echo e($row['location']); ?></p></div></div></div>
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-globe"></i><div><strong>Website</strong><p><?php echo e($row['website']); ?></p></div></div></div>
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-envelope"></i><div><strong>Email / Phone</strong><p><?php echo e($row['email']); ?> &middot; <?php echo e($row['phone']); ?></p></div></div></div>
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-calendar"></i><div><strong>Founded</strong><p><?php echo e($row['founded_year']); ?></p></div></div></div>
                        <div class="col-md-6"><div class="cb-summary-item"><i class="fa-solid fa-users"></i><div><strong>Size</strong><p><?php echo e($row['company_size']); ?></p></div></div></div>
                    </div>
                    <h3 class="h6 text-uppercase text-muted">About</h3>
                    <p><?php echo nl2br(e($row['description'])); ?></p>
                    <a href="company-profile.php?edit=1" class="btn btn-primary"><i class="fa-solid fa-pen me-2"></i>Edit Profile</a>
                </section>
        <?php } else { ?>
                <section class="cb-card cb-form-card">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <span class="cb-icon c5"><i class="fa-solid fa-building"></i></span>
                        <div>
                            <h2 class="h4 mb-0"><?php echo $exists ? 'Edit Company Profile' : 'Create Company Profile'; ?></h2>
                            <p class="text-muted mb-0"><?php echo $exists ? 'Update your details below. Your existing profile will be updated.' : 'Fill in the details below to set up your profile.'; ?></p>
                        </div>
                    </div>
                    <form id="companyForm" novalidate action="company-profile.php" method="post" enctype="multipart/form-data">
                        <div class="row g-3 align-items-center p-3 mb-4 rounded-4" style="background:var(--cb-teal-soft)">
                            <div class="col-auto">
                                <?php if (!empty($profile['logo'])) { echo '<img class="cb-company-logo" src="' . e($profile['logo']) . '" alt="Company logo">'; } else { ?><span class="cb-icon cb-icon-lg c5"><i class="fa-solid fa-building"></i></span><?php } ?>
                            </div>
                            <div class="col">
                                <h3 class="h6 mb-1">Company Logo</h3>
                                <p class="small text-muted mb-2">Upload your company logo to build trust with applicants. Recommended: square image, PNG or JPG.</p>
                                <input type="file" class="form-control" id="companyLogo" name="companyLogo" accept="image/png, image/jpeg, image/webp">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="companyName">Company Name *</label>
                                <input type="text" class="form-control" id="companyName" name="companyName" placeholder="e.g. City Care Hospital, Bright Minds School" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="industry">Industry *</label>
                                <select class="form-select" id="industry" name="industry" required><?php echo cb_industry_options('Select industry', false); ?></select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="companyEmail">Official Email *</label>
                                <input type="email" class="form-control" id="companyEmail" name="companyEmail" placeholder="hr@company.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="companyPhone">Contact Number</label>
                                <input type="tel" class="form-control" id="companyPhone" name="companyPhone" placeholder="+92 300 1234567">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="companyWebsite">Company Website</label>
                                <input type="url" class="form-control" id="companyWebsite" name="companyWebsite" placeholder="https://www.company.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="companySize">Company Size</label>
                                <select class="form-select" id="companySize" name="companySize">
                                    <option value="">Select company size</option>
                                    <option>1–10 employees</option>
                                    <option>11–50 employees</option>
                                    <option>51–200 employees</option>
                                    <option>201–500 employees</option>
                                    <option>501–1000 employees</option>
                                    <option>1000+ employees</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="location">Company Location *</label>
                                <input type="text" class="form-control" id="location" name="location" placeholder="e.g. Lahore, Pakistan" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="foundedYear">Year Established</label>
                                <input type="number" class="form-control" id="foundedYear" name="foundedYear" placeholder="e.g. 2018" min="1800" max="2100">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="companyDescription">Company Description *</label>
                                <textarea class="form-control" id="companyDescription" name="companyDescription" rows="5" placeholder="Tell candidates about your company, its mission, work culture and opportunities..." required></textarea>
                                <div class="form-text">Write a clear introduction so candidates can understand your company.</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                            <a href="recruiter-dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i>Save Company Profile</button>
                        </div>
                    </form>
                </section>
        <?php } ?>

                <section class="cb-tip mt-4">
                    <span class="cb-icon c3"><i class="fa-solid fa-lightbulb"></i></span>
                    <div><h3 class="h6 mb-1">Make a great first impression</h3>
                        <p class="mb-0 text-muted small">A complete company profile helps candidates understand your organization before applying for a job or internship.</p></div>
                </section>
            </div>
            <div class="col-xl-4"><aside class="cb-card cb-side reveal"><img src="images/abc-company.jpeg" alt="Modern company office"><div class="cb-card-body"><h3 class="h5 mb-3">Why your profile matters</h3><ul><li><i class="fa-solid fa-circle-check"></i><span>Candidates check the company before they apply.</span></li><li><i class="fa-solid fa-circle-check"></i><span>A logo and description build trust.</span></li><li><i class="fa-solid fa-circle-check"></i><span>Your open jobs and internships appear on your profile.</span></li><li><i class="fa-solid fa-circle-check"></i><span>Keep email, phone and location up to date.</span></li></ul></div></aside></div>
        </div>
    </div>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
