<?php header('Location: internships.php'); exit; ?>
<?php
require __DIR__ . '/includes/init.php';
?><!DOCTYPE html>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="utf-8"/>
<title>Internship Details - CareerBridge</title>
<link href="style.css" rel="stylesheet"/><link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet"/></head>
<body>
<header class="site-header"><div class="logo"><a aria-label="CareerBridge home" href="index.php"><img alt="CareerBridge Logo" height="70" src="images/logo.png" width="180"/></a></div><p class="tagline">Connect Your Skills With Your Future.</p><nav aria-label="Main navigation" class="main-nav"><a href="index.php">Home</a><a href="jobs.php">Jobs</a><a href="internships.php">Internships</a><a href="companies.php">Companies</a><a href="resources.php">Resources</a><a href="login.php">Login</a><a class="nav-signup" href="signup.php">Sign Up</a></nav></header>
<hr/>
<main>
<h1>Web Development Intern</h1>
<h2>ABC Technologies</h2>
<p><strong>Location:</strong> Lahore</p>
<p><strong>Internship Type:</strong> On-site</p>
<p><strong>Category:</strong> Web Development</p>
<p><strong>Duration:</strong> 3 Months</p>
<hr/>
<h2>Internship Description</h2>
<p>
        ABC Technologies is offering a Web Development Internship
        for students who want to gain practical experience in
        website development and modern web technologies.
    </p>
<h2>Responsibilities</h2>
<ul>
<li>Assist in developing web pages.</li>
<li>Write and organize HTML code.</li>
<li>Work with basic CSS and JavaScript.</li>
<li>Test websites and fix simple errors.</li>
<li>Work with the development team on projects.</li>
</ul>
<h2>Required Skills</h2>
<ul>
<li>Basic knowledge of HTML.</li>
<li>Basic knowledge of CSS.</li>
<li>Basic knowledge of JavaScript.</li>
<li>Problem-solving skills.</li>
<li>Willingness to learn new technologies.</li>
</ul>
<h2>What You Will Learn</h2>
<ul>
<li>Practical web development</li>
<li>Website structure and design</li>
<li>Team collaboration</li>
<li>Project development process</li>
<li>Basic professional skills</li>
</ul>
<h2>Internship Benefits</h2>
<ul>
<li>Practical experience</li>
<li>Certificate of completion</li>
<li>Professional learning environment</li>
<li>Opportunity to work on real projects</li>
</ul>
<hr/>
<h2>Apply for This Internship</h2>
<?php echo apply_block('internship', 'Web Development Intern', 'ABC Technologies', 'Lahore'); ?>
<p>
<a href="internships.php">← Back to Internships</a>
</p>
</main>
<footer class="site-footer"><div class="footer-content"><div class="footer-brand"><h3>CareerBridge</h3><p>Connect Your Skills With Your Future.</p></div><div class="footer-links"><a href="about.php">About Us</a><a href="contact.php">Contact Us</a></div><div class="social-links"><a aria-label="Instagram" href="#" title="Instagram"><i class="fa-brands fa-instagram"></i></a><a aria-label="WhatsApp" href="#" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><a aria-label="Facebook" href="#" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a aria-label="X" href="#" title="X"><i class="fa-brands fa-x-twitter"></i></a></div></div><hr/><p class="copyright">© 2026 CareerBridge. All Rights Reserved.</p></footer>
</body>
</html>