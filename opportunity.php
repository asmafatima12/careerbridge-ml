<?php
require __DIR__ . '/includes/init.php';
require __DIR__ . '/includes/views.php';
block_recruiter();
$job = isset($_GET['id']) ? find_job($_GET['id']) : null;
if (!$job) {
    set_flash('error', 'Opportunity not found.');
    redirect('jobs.php');
}
$isJob = ($job['kind'] === 'job');
$skills = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $job['skills']))));
$quals  = array_values(array_filter(array_map('trim', preg_split('/\n+/', $job['qualifications']))));
$salary = $job['salary_undisclosed'] ? 'Not disclosed'
    : (($job['min_salary'] !== '' || $job['max_salary'] !== '')
        ? 'PKR ' . $job['min_salary'] . ' - ' . $job['max_salary'] : 'Not disclosed');

$sections = array(array('Description', 'text', $job['description']));
if ($skills) { $sections[] = array('Required Skills', 'chips', $skills); }
if ($quals)  { $sections[] = array('Qualifications', 'list', $quals); }

$summary = array(
    array('fa-briefcase', 'Type', $job['employment'] . ($job['work_mode'] !== '' ? ' (' . $job['work_mode'] . ')' : '')),
    array('fa-location-dot', 'Location', $job['location']),
    array('fa-layer-group', 'Career field', $job['category']),
    array('fa-user', 'Experience', $job['experience']),
    array('fa-building', 'Company', $job['company']),
    array('fa-money-bill', $isJob ? 'Salary' : 'Stipend', $salary),
);
if ($job['duration'] !== '') { $summary[] = array('fa-hourglass-half', 'Duration', $job['duration']); }
if ($job['vacancies'] !== '') { $summary[] = array('fa-users', 'Vacancies', $job['vacancies']); }
$summary[] = array('fa-calendar', 'Apply before', $job['deadline']);
?><!DOCTYPE html>
<html lang="en">
<head>
    <?php echo cb_head($job['title'] . ' - CareerBridge'); ?>
</head>
<body>
<?php echo cb_header($isJob ? 'jobs' : 'internships'); ?>
<main>
<?php echo cb_opportunity_view(array(
    'title' => $job['title'], 'company' => $job['company'], 'location' => $job['location'], 'category' => $job['category'],
    'chips' => array($isJob ? 'Job' : 'Internship', $job['employment'], $job['work_mode'], $job['category']),
    'sections' => $sections, 'summary' => $summary,
    'apply' => apply_block($job['kind'], $job['title'], $job['company'], $job['location'], $job['id']),
    'back' => array($isJob ? 'jobs.php' : 'internships.php', $isJob ? 'Back to Jobs' : 'Back to Internships'),
)); ?>
</main>
<?php echo cb_footer(); ?>
</body>
</html>
