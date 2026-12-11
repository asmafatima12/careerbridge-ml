<?php header('Location: jobs.php'); exit; ?>
<?php
require __DIR__ . '/includes/init.php';
?><!DOCTYPE html>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>UI/UX Designer - CareerBridge</title>
<link href="style.css" rel="stylesheet"/>
<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet"/>
</head>
<body>
<!-- ================= HEADER ================= -->
<header class="site-header"><div class="logo"><a aria-label="CareerBridge home" href="index.php"><img alt="CareerBridge Logo" height="70" src="images/logo.png" width="180"/></a></div><p class="tagline">Connect Your Skills With Your Future.</p><nav aria-label="Main navigation" class="main-nav"><a href="index.php">Home</a><a href="jobs.php">Jobs</a><a href="internships.php">Internships</a><a href="companies.php">Companies</a><a href="resources.php">Resources</a><a href="login.php">Login</a><a class="nav-signup" href="signup.php">Sign Up</a></nav></header>
<!-- ================= JOB DETAILS ================= -->
<main class="job-details-page">
<!-- Job Header -->
<section class="job-details-hero">
<div class="job-details-hero-content">
<span class="job-details-label">
                    Full Time
                </span>
<h1>
                    UI/UX Designer
                </h1>
<p class="job-company">
<i class="fa-solid fa-building"></i>
                    Creative Studio
                </p>
<p class="job-location">
<i class="fa-solid fa-location-dot"></i>
                    Karachi, Pakistan
                </p>
</div>
<div class="job-details-hero-image">
<img alt="UI UX Designer Job" src="images/uiux-job.jpeg"/>
</div>
</section>
<!-- Job Main Content -->
<section class="job-details-section">
<div class="job-details-container">
<!-- Left Content -->
<div class="job-details-content">
<h2>Job Description</h2>
<p>
                        Creative Studio is looking for a talented and
                        creative UI/UX Designer to join its design team.
                        The selected candidate will create attractive,
                        simple and user-friendly digital experiences.
                    </p>
<p>
                        The ideal candidate should understand user
                        needs and be able to transform ideas into
                        effective interface designs.
                    </p>
<h2>Responsibilities</h2>
<ul class="details-list">
<li>
                            Design user-friendly website and application interfaces.
                        </li>
<li>
                            Create wireframes and interactive prototypes.
                        </li>
<li>
                            Conduct basic user research and understand user needs.
                        </li>
<li>
                            Work with developers to implement designs.
                        </li>
<li>
                            Improve existing designs based on user feedback.
                        </li>
</ul>
<h2>Required Skills</h2>
<div class="skills-list">
<span>Figma</span>
<span>UI Design</span>
<span>UX Design</span>
<span>Wireframing</span>
<span>Prototyping</span>
<span>User Research</span>
</div>
<h2>Benefits</h2>
<ul class="details-list">
<li>
                            Creative working environment
                        </li>
<li>
                            Opportunity to work on real projects
                        </li>
<li>
                            Professional development
                        </li>
<li>
                            Collaboration with developers
                        </li>
<li>
                            Career growth opportunities
                        </li>
</ul>
</div>
<!-- Right Sidebar -->
<aside class="job-details-sidebar">
<div class="job-summary">
<h2>Job Summary</h2>
<div class="summary-item">
<i class="fa-solid fa-briefcase"></i>
<div>
<strong>Job Type</strong>
<p>Full Time</p>
</div>
</div>
<div class="summary-item">
<i class="fa-solid fa-location-dot"></i>
<div>
<strong>Location</strong>
<p>Karachi</p>
</div>
</div>
<div class="summary-item">
<i class="fa-solid fa-palette"></i>
<div>
<strong>Department</strong>
<p>Design</p>
</div>
</div>
<div class="summary-item">
<i class="fa-solid fa-building"></i>
<div>
<strong>Company</strong>
<p>Creative Studio</p>
</div>
</div>
<?php echo apply_block('job', 'UI/UX Designer', 'Creative Studio', 'Karachi, Pakistan'); ?>
</div>
<div class="job-back">
<a href="jobs.php">
<i class="fa-solid fa-arrow-left"></i>

                            Back to Jobs

                        </a>
</div>
</aside>
</div>
</section>
<!-- Call To Action -->
<section class="job-details-cta">
<h2>
                Ready to Take the Next Step?
            </h2>
<p>
                Explore more opportunities and find the right job
                for your career.
            </p>
<a class="btn btn-secondary" href="jobs.php">
                Explore More Jobs
            </a>
</section>
</main>
<!-- ================= FOOTER ================= -->
<footer class="site-footer"><div class="footer-content"><div class="footer-brand"><h3>CareerBridge</h3><p>Connect Your Skills With Your Future.</p></div><div class="footer-links"><a href="about.php">About Us</a><a href="contact.php">Contact Us</a></div><div class="social-links"><a aria-label="Instagram" href="#" title="Instagram"><i class="fa-brands fa-instagram"></i></a><a aria-label="WhatsApp" href="#" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a><a aria-label="Facebook" href="#" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a aria-label="X" href="#" title="X"><i class="fa-brands fa-x-twitter"></i></a></div></div><hr/><p class="copyright">© 2026 CareerBridge. All Rights Reserved.</p></footer>
</body>
</html>