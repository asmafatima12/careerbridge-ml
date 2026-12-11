<?php
require __DIR__ . '/includes/init.php';
$cu = current_user();
if (is_post()) {
    csrf_check();
    $n = post('full-name'); $em = post('email'); $sub = post('subject');
    $msg = isset($_POST['message']) ? trim(strip_tags((string)$_POST['message'])) : '';
    if ($n === '' || $sub === '' || $msg === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Please fill in all fields with a valid email address.');
        fill_with($_POST);
    } else {
        q('INSERT INTO messages (name, email, subject, message) VALUES (?,?,?,?)', array($n, $em, $sub, $msg));
        set_flash('success', 'Thank you, ' . first_name($n) . '! Your message has been sent. We will get back to you soon.');
        redirect('contact.php');
    }
} elseif ($cu) {
    fill_with(array('full-name' => $cu['name'], 'email' => $cu['email']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Contact Us - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header(''); ?>
<main>
    <?php echo cb_page_hero('Get in touch', "We'd Love To Hear From You.", 'Have a question, suggestion or need help? Send us a message and our team will be happy to hear from you.',
        'images/contact-hero.jpeg', 'CareerBridge team communication'); ?>

    <section class="cb-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <span class="cb-eyebrow">Contact CareerBridge</span>
                    <h2>Let's Start A Conversation</h2>
                    <p class="text-muted mb-4">Whether you need assistance, want to share feedback or have a question about CareerBridge, feel free to contact us.</p>
                    <div class="cb-contact-item"><span class="cb-icon c1"><i class="fa-solid fa-envelope"></i></span><div><h3 class="h6 mb-0">Email Us</h3><p class="mb-0 text-muted">support@careerbridge.com</p></div></div>
                    <div class="cb-contact-item"><span class="cb-icon c4"><i class="fa-solid fa-location-dot"></i></span><div><h3 class="h6 mb-0">Location</h3><p class="mb-0 text-muted">Lahore, Pakistan</p></div></div>
                    <div class="cb-contact-item"><span class="cb-icon c3"><i class="fa-solid fa-clock"></i></span><div><h3 class="h6 mb-0">Response Time</h3><p class="mb-0 text-muted">We aim to respond within 1–2 business days.</p></div></div>
                    <p class="text-muted">Follow CareerBridge and stay connected with career opportunities and updates.</p>
                </div>
                <div class="col-lg-7">
                    <div class="cb-card cb-form-card">
                        <h2 class="h4">Send Us A Message</h2>
                        <p class="text-muted mb-4">Fill out the form below and we'll get back to you soon.</p>
                        <form id="contactForm" novalidate method="post" action="contact.php">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="contact-name">Full Name</label>
                                    <input type="text" class="form-control" id="contact-name" name="full-name" placeholder="Enter your full name" required></div>
                                <div class="col-md-6"><label class="form-label" for="contact-email">Email Address</label>
                                    <input type="email" class="form-control" id="contact-email" name="email" placeholder="name@example.com" required></div>
                                <div class="col-12"><label class="form-label" for="contact-subject">Subject</label>
                                    <input type="text" class="form-control" id="contact-subject" name="subject" placeholder="How can we help?" required></div>
                                <div class="col-12"><label class="form-label" for="contact-message">Message</label>
                                    <textarea class="form-control" id="contact-message" name="message" rows="5" maxlength="1000" placeholder="Write your message here..." required></textarea>
                                    <div class="form-text text-end"><span id="messageCounter">0 / 1000</span></div></div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg mt-4"><i class="fa-solid fa-paper-plane me-2"></i>Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="pb-4">
        <div class="container">
            <div class="cb-card cb-card-body cb-map">
                <h2 class="h4">Find Us</h2>
                <p class="text-muted">CareerBridge Head Office, Lahore, Punjab, Pakistan</p>
                <iframe title="CareerBridge location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=Lahore,+Punjab,+Pakistan&amp;output=embed"></iframe>
            </div>
        </div>
    </section>

    <section class="cb-section">
        <div class="container">
            <div class="cb-cta">
                <h2>Explore Career Opportunities</h2>
                <p>Looking for your next opportunity or your next hire? CareerBridge is built for both.</p>
                <?php if (current_user()) { ?>
                <a href="<?php echo cb_cta_url(); ?>" class="btn btn-light btn-lg me-2 mb-2">Go to Opportunities</a>
                <?php } else { ?>
                <a href="signup.php" class="btn btn-light btn-lg me-2 mb-2">Create Free Account</a>
                <a href="login.php" class="btn btn-light-glass btn-lg mb-2">Login</a>
                <?php } ?>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
