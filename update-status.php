<?php
require __DIR__ . '/includes/init.php';
require_role('recruiter');

if (!is_post()) {
    redirect('manage-applicants.php');
}
csrf_check();

$user   = current_user();
$id     = post('id');
$status = post('status');

if (!in_array($status, array('Pending', 'Under Review', 'Shortlisted', 'Rejected', 'Interview'), true)) {
    set_flash('error', 'Invalid status.');
    redirect('manage-applicants.php');
}

$st = q('UPDATE applications SET status = ? WHERE id = ? AND (recruiter_id IS NULL OR recruiter_id = ?)',
    array($status, (int)$id, (int)$user['id']));
if ($st->rowCount() > 0 || q_one('SELECT id FROM applications WHERE id = ? AND status = ?', array((int)$id, $status))) {
    set_flash('success', 'Applicant marked as ' . $status . '. The student can see this in My Applications.');
} else {
    set_flash('error', 'Applicant not found.');
}
redirect('manage-applicants.php');
