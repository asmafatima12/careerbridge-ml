<?php
require __DIR__ . '/includes/init.php';
if (current_user()) { redirect(dashboard_url()); }
if (!is_post() && isset($_GET['role']) && in_array($_GET['role'], array('student', 'recruiter'), true)) {
    fill_with(array('account-role' => $_GET['role']));
}
if (is_post()) {
    csrf_check();
    $name  = post('full-name');
    $email = strtolower(post('email'));
    $role  = post('account-role');
    $pass  = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $conf  = isset($_POST['confirm-password']) ? (string)$_POST['confirm-password'] : '';
    $error = '';
    if ($name === '' || mb_strlen($name) < 2) {
        $error = 'Please enter your full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($role, array('student', 'recruiter'), true)) {
        $error = 'Please choose an account type.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($pass !== $conf) {
        $error = 'Passwords do not match.';
    } else {
        if (q_one('SELECT id FROM users WHERE email = ?', array($email))) { $error = 'An account with this email already exists.'; }
    }
    if ($error === '') {
        q('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)', array($name, $email, password_hash($pass, PASSWORD_DEFAULT), $role));
        $uid = (int)db()->lastInsertId();
        if ($role === 'student') { q('INSERT INTO student_profiles (user_id, full_name) VALUES (?,?)', array($uid, $name)); }
        session_regenerate_id(true);
        $_SESSION['user'] = array('id' => $uid, 'name' => $name, 'email' => $email, 'role' => $role);
        set_flash('success', 'Account created. Welcome to CareerBridge, ' . first_name($name) . '!');
        redirect(dashboard_url($role));
    }
    set_flash('error', $error);
    fill_with($_POST);
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Sign Up | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('auth'); ?>
<main>
    <section class="cb-auth">
        <div class="container">
            <div class="row g-4 justify-content-center align-items-stretch">
                <div class="col-lg-7">
                    <div class="cb-card cb-card-body p-4 p-md-5">
                        <span class="cb-eyebrow">Join CareerBridge</span>
                        <h1 class="h2">Create your account</h1>
                        <p class="text-muted">Choose the account type that matches how you will use CareerBridge.</p>
                        <form id="signupForm" novalidate action="signup.php" method="post">
                            <div class="row g-3 cb-role-pick mb-4">
                                <div class="col-sm-6">
                                    <input type="radio" name="account-role" id="role-student" value="student" checked>
                                    <label for="role-student">
                                        <span class="cb-icon c2"><i class="fa-solid fa-graduation-cap"></i></span>
                                        <span><strong>Student / Job Seeker</strong><small>Find jobs, internships and track applications.</small></span>
                                    </label>
                                </div>
                                <div class="col-sm-6">
                                    <input type="radio" name="account-role" id="role-recruiter" value="recruiter">
                                    <label for="role-recruiter">
                                        <span class="cb-icon c5"><i class="fa-solid fa-building"></i></span>
                                        <span><strong>Recruiter / Employer</strong><small>Post openings and manage candidates.</small></span>
                                    </label>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="signup-name">Full name</label>
                                    <input class="form-control" id="signup-name" name="full-name" type="text" placeholder="Enter your full name" autocomplete="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="signup-email">Email address</label>
                                    <input class="form-control" id="signup-email" name="email" type="email" placeholder="name@example.com" autocomplete="email" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="signup-password">Password</label>
                                    <input class="form-control" id="signup-password" name="password" type="password" placeholder="Create a password" autocomplete="new-password" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="signup-confirm">Confirm password</label>
                                    <input class="form-control" id="signup-confirm" name="confirm-password" type="password" placeholder="Re-enter password" autocomplete="new-password" required>
                                </div>
                            </div>
                            <div class="form-check my-4">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">I agree to the terms and privacy policy.</label>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">Create Account</button>
                        </form>
                        <p class="text-center mt-4 mb-1">Already have an account? <a class="fw-semibold" href="login.php">Log in</a></p>
                        <p class="text-center small text-muted mb-0">Your account is created instantly and you are logged in automatically.</p>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <aside class="cb-auth-aside">
                        <img class="cb-photo mb-4" style="height:190px" src="images/career-future.jpeg" alt="Career growth">
                        <div class="cb-aside-icon"><i class="fa-solid fa-people-arrows-left-right"></i></div>
                        <h2>One platform. Two roles. Every field.</h2>
                        <p>Students and job seekers from any career explore opportunities and follow their applications. Recruiters from any industry publish openings and review the candidates who apply.</p>
                        <ul>
                            <li><i class="fa-solid fa-check"></i> Simple and consistent experience</li>
                            <li><i class="fa-solid fa-check"></i> Clear application status</li>
                            <li><i class="fa-solid fa-check"></i> Career-focused tools</li>
                        </ul>
                    </aside>
                </div>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
