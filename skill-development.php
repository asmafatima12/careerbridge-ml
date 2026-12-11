<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Grow Skills Employers Value | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
<?php echo cb_content_page('Career Resource', 'Grow Skills Employers Value', 'Combine professional knowledge with communication, collaboration and problem-solving.', 'images/skill-development.jpeg', array(
    array('Professional foundations', 'Strengthen the fundamentals required for your target role before jumping between tools or courses.', 'fa-layer-group'),
    array('Hands-on practice', 'Take on small, complete tasks or projects and document how you did them.', 'fa-hammer'),
    array('Communication', 'Practise explaining ideas in simple language and writing clear notes and reports.', 'fa-comment-dots'),
    array('Problem-solving', 'Break large tasks into smaller steps, test assumptions and record what you learn.', 'fa-puzzle-piece'),
    array('Teamwork', 'Agree on responsibilities, share progress and communicate blockers early.', 'fa-people-group'),
    array('Learning plan', 'Choose one skill, set a weekly practice target and review progress every weekend.', 'fa-calendar-check'))); ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
