<?php
require __DIR__ . '/includes/init.php';
block_recruiter();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head('Prepare for Your Next Interview | CareerBridge'); ?>
</head>
<body>
<?php echo cb_header('resources'); ?>
<main>
<?php echo cb_content_page('Career Resource', 'Prepare for Your Next Interview', 'Build confidence with a little preparation, clear examples and thoughtful questions.', 'images/interview-tips.jpeg', array(
    array('Research the organisation', 'Understand its work, products, values and the role you applied for.', 'fa-magnifying-glass'),
    array('Practise your introduction', 'Prepare a concise introduction covering your education, skills and relevant experience.', 'fa-user'),
    array('Use specific examples', 'Explain the situation, your task, the action you took and the result.', 'fa-lightbulb'),
    array('Prepare questions', 'Ask about team collaboration, learning opportunities and the role\'s priorities.', 'fa-circle-question'),
    array('For online interviews', 'Test your microphone, camera, internet connection and meeting link ahead of time.', 'fa-video'),
    array('Follow up professionally', 'Thank the interviewer and keep your message brief, polite and relevant.', 'fa-envelope'))); ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
