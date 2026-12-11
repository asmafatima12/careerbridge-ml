<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');

if (!is_post()) {
    redirect('schedule-interview.php');
}
csrf_check();

$user = current_user();
$id = post('id');
q('DELETE FROM interviews WHERE id = ? AND recruiter_id = ?', array((int)$id, (int)$user['id']));
set_flash('success', 'Interview cancelled.');
redirect('schedule-interview.php');
