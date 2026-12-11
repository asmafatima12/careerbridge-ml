<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('CareerBridge Notes & Ideas | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
<?php echo cb_content_page('Career Resource', 'CareerBridge Notes &amp; Ideas', 'Short reads to help you explore opportunities, prepare applications and keep learning.', 'images/career-blog.jpeg', array(
    array('How to organise your job search', 'Keep a simple record of the role, company, date applied and next follow-up action.', 'fa-list-check', 'JOB SEARCH'),
    array('Turn your work into portfolio pieces', 'Explain the problem, your role, the tools used, key decisions and what you would improve.', 'fa-star', 'YOUR EXPERIENCE'),
    array('What to prepare before an interview', 'Review the job description, prepare examples and test your setup before the meeting.', 'fa-comments', 'FIRST INTERVIEW'))); ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
