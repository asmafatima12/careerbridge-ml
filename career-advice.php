<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Make Your Next Career Move | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
<?php echo cb_content_page('Career Resource', 'Make Your Next Career Move', 'Simple guidance to help you make thoughtful choices as you learn, build experience and apply for opportunities.', 'images/career-advice.jpeg', array(
    array('Set a clear short-term goal', 'Choose one role or skill to focus on over the next few weeks.', 'fa-bullseye'),
    array('Build proof of your skills', 'Keep samples of your work, projects or achievements and explain your contribution clearly.', 'fa-folder-open'),
    array('Learn consistently', 'Short, regular practice sessions often work better than occasional long sessions.', 'fa-book-open'),
    array('Network respectfully', 'Ask specific questions, share your interests and follow up politely.', 'fa-handshake'),
    array('Apply strategically', 'Tailor your resume to suitable openings instead of sending the same version everywhere.', 'fa-paper-plane'),
    array('Review and improve', 'Use feedback from applications and interviews to identify the next skill to strengthen.', 'fa-rotate'))); ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
