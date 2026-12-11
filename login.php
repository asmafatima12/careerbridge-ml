<?php
require __DIR__ . '/includes/init.php';
if (current_user()) { redirect(dashboard_url()); }
if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $pass  = isset($_POST['password']) ? (string)$_POST['password'] : '';
    $found = q_one('SELECT * FROM users WHERE email = ?', array($email));
    if ($found && password_verify($pass, $found['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = array('id' => (int)$found['id'], 'name' => $found['name'], 'email' => $found['email'], 'role' => $found['role']);
        set_flash('success', 'Welcome back, ' . first_name($found['name']) . '!');
        $next = isset($_GET['next']) ? (string)$_GET['next'] : '';
        if (preg_match('/^[a-z\-]+\.php(\?id=[A-Za-z0-9.]+)?$/', $next) && file_exists(__DIR__ . '/' . strtok($next, '?'))) {
            redirect($next);
        }
        redirect(dashboard_url($found['role']));
    }
    set_flash('error', 'Incorrect email or password.');
    fill_with($_POST);
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Login | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('auth'); ?>
<main>
    <section class="cb-auth">
        <div class="container">
            <div class="row g-4 justify-content-center align-items-stretch">
                <div class="col-lg-6 col-xl-5">
                    <div class="cb-card cb-card-body p-4 p-md-5">
                        <span class="cb-eyebrow">Welcome back</span>
                        <h1 class="h2">Log in to CareerBridge</h1>
                        <p class="text-muted">Use the account you created to continue.</p>
                        <form id="loginForm" novalidate action="login.php<?php echo isset($_GET['next']) ? '?next=' . urlencode((string)$_GET['next']) : ''; ?>" method="post">
                            <div class="mb-3">
                                <label class="form-label" for="login-email">Email address</label>
                                <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                                    <input class="form-control" id="login-email" name="email" type="email" placeholder="name@example.com" autocomplete="email" required></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="login-password">Password</label>
                                <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                                    <input class="form-control" id="login-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required></div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
                                <a href="#" aria-label="Forgot password">Forgot password?</a>
                            </div>
                            <button class="btn btn-primary btn-lg w-100" type="submit">Log In</button>
                        </form>
                        <p class="text-center mt-4 mb-1">Don't have an account? <a class="fw-semibold" href="signup.php">Create one</a></p>
                        <p class="text-center small text-muted mb-0">After login, CareerBridge opens the correct dashboard for your role.</p>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <aside class="cb-auth-aside">
                        <img class="cb-photo mb-4" style="height:190px" src="images/career-banner.jpeg" alt="Career growth">
                        <div class="cb-aside-icon"><i class="fa-solid fa-briefcase"></i></div>
                        <h2>Your next opportunity starts here.</h2>
                        <p>Find opportunities in your field, build your resume, or connect with candidates through one consistent CareerBridge experience.</p>
                        <ul>
                            <li><i class="fa-solid fa-check"></i> Explore jobs and internships</li>
                            <li><i class="fa-solid fa-check"></i> Manage hiring activities</li>
                            <li><i class="fa-solid fa-check"></i> Keep everything organised</li>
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
