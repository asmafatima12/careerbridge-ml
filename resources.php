<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Resources - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
    <?php echo cb_page_hero('Learn • Grow • Succeed', 'Resources For Your Career Growth',
        'Improve your professional skills, prepare for opportunities and get useful guidance to build a successful career in any field.',
        'images/resources-hero.jpeg', 'Students learning and developing career skills',
        '<a href="#resource-list" class="btn btn-primary btn-lg">Explore Resources</a>'); ?>

    <section class="cb-section" id="resource-list">
        <div class="container">
            <?php echo cb_section_title('Build your future', 'Everything You Need To Move Forward', 'From creating a strong resume to preparing for interviews, CareerBridge provides useful resources for every stage of your career journey.'); ?>
            <div class="row g-4">
                <?php
                $resList = array(
                    array('01', 'resume-guide.jpeg', 'Resume Guide', 'Learn how to create a clear, professional and job-ready resume that highlights your skills and experience.', 'resume-guide.php', 'Read Guide'),
                    array('02', 'resume-builder.jpeg', 'Resume Builder', 'Organize your education, skills and experience into a professional resume structure.', 'resume-builder.php', 'Build Your Resume'),
                    array('03', 'interview-tips.jpeg', 'Interview Tips', 'Prepare for interviews with useful tips about communication, confidence and common interview questions.', 'interview-tips.php', 'Prepare For Interviews'),
                    array('04', 'career-advice.jpeg', 'Career Advice', 'Explore practical career advice to help you make better decisions and develop professionally.', 'career-advice.php', 'Explore Advice'),
                    array('05', 'skill-development.jpeg', 'Skill Development', 'Discover important technical and professional skills that can help you grow in today\'s job market.', 'skill-development.php', 'Develop Your Skills'),
                    array('06', 'career-blog.jpeg', 'Career Blog', 'Read useful articles, career insights and professional tips to stay informed and motivated.', 'career-blog.php', 'Read Career Blog'),
                );
                foreach ($resList as $r) { ?>
                <div class="col-md-6 col-lg-4">
                    <article class="cb-card resource-card hover">
                        <img src="images/<?php echo $r[1]; ?>" alt="<?php echo e($r[2]); ?>">
                        <div class="cb-card-body">
                            <span class="resource-num"><?php echo $r[0]; ?></span>
                            <h2 class="h5"><?php echo e($r[2]); ?></h2>
                            <p class="text-muted"><?php echo e($r[3]); ?></p>
                            <a href="<?php echo $r[4]; ?>" class="cb-link"><?php echo e($r[5]); ?> <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                    </article>
                </div>
                <?php } ?>
            </div>
        </div>
    </section>

    <section class="pb-5">
        <div class="container">
            <div class="cb-cta left">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <h2>Keep Learning. Keep Growing.</h2>
                        <p>Your career journey starts with learning. Explore CareerBridge resources and prepare yourself for new opportunities.</p>
                        <a href="signup.php" class="btn btn-light btn-lg">Join CareerBridge</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block"><img src="images/resources-growth.jpeg" alt="Career learning and professional growth"></div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
