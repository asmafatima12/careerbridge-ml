<?php
/*
 * CareerBridge - shared PHP helpers
 * Data is stored in MySQL (see database.sql, includes/db.php).
 * The logged-in user is kept in the PHP session.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null) { return $len === null ? substr($s, $start) : substr($s, $start, $len); }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return strlen($s); }
}

require_once __DIR__ . '/db.php';
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');

/* ---------- basic helpers ---------- */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function clean($value)
{
    return trim(strip_tags((string)$value));
}

/* ---------- flash messages ---------- */

function set_flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function redirect($url)
{
    $GLOBALS['CB_NO_FILTER'] = true;   // do not touch / consume flash on redirect response
    header('Location: ' . $url);
    exit;
}

/* ---------- CSRF ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check()
{
    $sent = (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) ? $_POST['csrf_token'] : '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        set_flash('error', 'Session expired. Please try again.');
        redirect('index.php');
    }
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- authentication ---------- */

function current_user()
{
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function dashboard_url($role = null)
{
    if ($role === null) {
        $u = current_user();
        $role = $u ? $u['role'] : 'student';
    }
    if ($role === 'recruiter') {
        $u = current_user();
        if ($u && !empty($u['id']) && !q_one('SELECT id FROM companies WHERE recruiter_id = ?', array((int)$u['id']))) {
            return 'company-profile.php';   // no saved company profile yet -> create form
        }
        return 'recruiter-dashboard.php';
    }
    return 'student-dashboard.php';
}

function require_role($role)
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME'])));
    }
    if ($user['role'] !== $role) {
        set_flash('error', 'This page is only for ' . $role . ' accounts.');
        redirect(dashboard_url($user['role']));
    }
}

function first_name($full)
{
    $parts = preg_split('/\s+/', trim($full));
    return $parts[0] !== '' ? $parts[0] : 'there';
}

/* ---------- applications / jobs helpers (MySQL) ---------- */

function map_job($r)
{
    return array(
        'id' => (string)$r['id'], 'kind' => $r['kind'], 'title' => $r['title'], 'company' => $r['company_name'],
        'company_id' => $r['company_id'], 'employment' => (string)$r['job_type'], 'category' => (string)$r['category'],
        'experience' => (string)$r['experience'], 'location' => $r['location'], 'work_mode' => (string)$r['work_mode'],
        'min_salary' => (string)$r['min_salary'], 'max_salary' => (string)$r['max_salary'],
        'salary_undisclosed' => (bool)$r['salary_undisclosed'], 'description' => $r['description'],
        'skills' => (string)$r['skills'], 'qualifications' => (string)$r['qualifications'],
        'deadline' => (string)$r['deadline'], 'vacancies' => (string)$r['vacancies'], 'duration' => (string)$r['duration'],
        'featured' => (bool)$r['is_featured'], 'owner' => isset($r['owner']) ? $r['owner'] : '', 'posted' => substr($r['created_at'], 0, 10),
    );
}

function find_job($id)
{
    $r = q_one('SELECT j.*, u.email AS owner FROM jobs j JOIN users u ON u.id = j.recruiter_id WHERE j.id = ?', array((int)$id));
    return $r ? map_job($r) : null;
}

function map_app($r)
{
    $r['user_email'] = $r['user_email'];
    $r['owner'] = isset($r['owner']) && $r['owner'] !== null ? $r['owner'] : '';
    $r['date'] = date('d M Y', strtotime($r['applied_at']));
    $r['id'] = (string)$r['id'];
    return $r;
}

$CB_APP_SQL = 'SELECT a.*, u.name, u.email AS user_email, r.email AS owner FROM applications a
    JOIN users u ON u.id = a.user_id LEFT JOIN users r ON r.id = a.recruiter_id ';

function student_applications($email)
{
    global $CB_APP_SQL;
    return array_map('map_app', q_all($CB_APP_SQL . 'WHERE u.email = ? ORDER BY a.id DESC', array(strtolower($email))));
}

function has_applied($email, $title, $company)
{
    return (bool)q_one('SELECT a.id FROM applications a JOIN users u ON u.id = a.user_id
        WHERE u.email = ? AND a.title = ? AND a.company = ?', array(strtolower($email), $title, $company));
}

/* Applications a recruiter can see: their own jobs + the built-in demo cards (no recruiter) */
function recruiter_applications($email)
{
    global $CB_APP_SQL;
    return array_map('map_app', q_all($CB_APP_SQL . 'WHERE r.email = ? ORDER BY a.id DESC', array(strtolower($email))));
}

function recruiter_jobs($email)
{
    $rows = q_all('SELECT j.*, u.email AS owner FROM jobs j JOIN users u ON u.id = j.recruiter_id WHERE u.email = ?', array(strtolower($email)));
    return array_map('map_job', $rows);
}

function map_interview($r)
{
    return array('id' => (string)$r['id'], 'owner' => $r['owner'], 'candidate' => $r['candidate_name'], 'email' => $r['candidate_email'],
        'job' => $r['job_title'], 'type' => $r['type'], 'date' => $r['interview_date'], 'time' => substr($r['interview_time'], 0, 5),
        'duration' => (int)$r['duration'], 'interviewer' => $r['interviewer'], 'meeting_link' => (string)$r['meeting_link'],
        'location' => (string)$r['location'], 'notes' => (string)$r['notes']);
}

function recruiter_interviews($email)
{
    return array_map('map_interview', q_all('SELECT i.*, u.email AS owner FROM interviews i JOIN users u ON u.id = i.recruiter_id
        WHERE u.email = ? ORDER BY i.interview_date DESC, i.interview_time DESC', array(strtolower($email))));
}

/* Interviews scheduled for a student (shown on My Applications) */
function student_interviews($email)
{
    return array_map('map_interview', q_all('SELECT i.*, u.email AS owner FROM interviews i JOIN users u ON u.id = i.recruiter_id
        WHERE i.candidate_email = ? ORDER BY i.interview_date', array(strtolower($email))));
}

function company_by_recruiter($uid)
{
    return q_one('SELECT * FROM companies WHERE recruiter_id = ?', array((int)$uid));
}

/* Real (database) cards only. Empty database -> friendly message, otherwise search/filter applies. */
function cb_listing($cards, $unused, $cls, $params, $emptyMsg)
{
    if (trim($cards) === '') {
        return '<div class="col-12"><div class="empty-state"><i class="fa-regular fa-folder-open"></i><p class="mb-0 fw-semibold">' . e($emptyMsg) . '</p></div></div>';
    }
    return filter_params($cards, $cls, $params);
}

function company_cards()
{
    $html = '';
    $rows = q_all('SELECT c.*, (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.kind = "job") AS nj,
        (SELECT COUNT(*) FROM jobs j WHERE j.company_id = c.id AND j.kind = "internship") AS ni FROM companies c ORDER BY c.id DESC');
    foreach ($rows as $c) {
        $ini = strtoupper(substr($c['company_name'], 0, 2));
        $logo = $c['logo'] ? '<img class="cb-company-logo" src="' . e($c['logo']) . '" alt="' . e($c['company_name']) . '">'
            : '<div class="cb-company-initial">' . e($ini) . '</div>';
        $desc = e(mb_substr((string)$c['description'], 0, 130)) . (mb_strlen((string)$c['description']) > 130 ? '...' : '');
        $html .= '<article class="col-md-6 col-xl-4 company-card" data-cat="' . e($c['industry']) . '"><div class="cb-card cb-opp hover">'
            . '<div class="d-flex gap-3 align-items-center">' . $logo . '<div><h3 class="h5 m-0">' . e($c['company_name']) . '</h3>'
            . '<span class="cb-chip mt-2 mb-0">' . e($c['industry']) . '</span></div></div>'
            . '<p class="meta mt-3 mb-1"><i class="fa-solid fa-location-dot me-1"></i> ' . e($c['location']) . '</p>'
            . '<p class="desc">' . $desc . '</p>'
            . '<div class="d-flex justify-content-between align-items-center"><div><span class="cb-chip alt">' . (int)$c['nj'] . ' Jobs</span>'
            . '<span class="cb-chip amber">' . (int)$c['ni'] . ' Internships</span></div>'
            . '<a href="company-details.php?id=' . (int)$c['id'] . '" class="btn btn-primary btn-sm">View</a></div></div></article>';
    }
    return $html;
}

function status_label_student($status)
{
    if ($status === 'Interview') return 'Interview Scheduled';
    if ($status === 'Rejected') return 'Not selected';
    return $status;
}

function status_class_student($status)
{
    if ($status === 'Shortlisted') return 'cbx-status-shortlisted';
    if ($status === 'Interview') return 'cbx-status-interview';
    if ($status === 'Rejected') return 'cbx-status-rejected';
    return 'cbx-status-review';
}


/* The Apply button shown on job + internship detail pages -> opens the application form */
function apply_block($kind, $title, $company, $location, $opp_id = '')
{
    $user = current_user();
    $label = $kind === 'internship' ? 'Apply for This Internship' : 'Apply for This Job';
    $page = basename($_SERVER['SCRIPT_NAME']);
    $query = ($opp_id !== '') ? '?id=' . urlencode($opp_id) : '';
    $form = ($opp_id !== '') ? 'apply.php?id=' . urlencode($opp_id)
        : 'apply.php?' . http_build_query(array('kind' => $kind, 'title' => $title, 'company' => $company, 'location' => $location));

    if (!$user) {
        return '<a class="btn btn-primary btn-lg job-apply-btn" href="login.php?next=' . urlencode($page . $query) . '">'
            . e($label) . '</a><p class="login-note">Login as a student to apply.</p>';
    }
    if ($user['role'] !== 'student') {
        return '<p class="login-note">Recruiter accounts cannot apply. Please log in with a student account.</p>';
    }
    if (has_applied($user['email'], $title, $company)) {
        return '<p class="login-note"><strong>&#10004; You have already applied.</strong> '
            . '<a href="my-applications.php">View my applications</a></p>';
    }
    return '<a class="btn btn-primary btn-lg job-apply-btn" href="' . e($form) . '">' . e($label) . '</a>';
}

/* Cards for jobs / internships posted by recruiters (same markup as the static cards) */
function posted_cards($kind, $limit = 0)
{
    $html = '';
    $rows = q_all('SELECT j.*, u.email AS owner FROM jobs j JOIN users u ON u.id = j.recruiter_id WHERE j.kind = ? ORDER BY j.is_featured DESC, j.id DESC' . ($limit > 0 ? ' LIMIT ' . (int)$limit : ''), array($kind));
    foreach ($rows as $row) {
        $job = map_job($row);
        $meta = cb_cat_meta($job['category']);
        $skillList = array_filter(array_map('trim', preg_split('/[,\n]+/', $job['skills'])));
        $chips = '';
        foreach (array_slice($skillList, 0, 3) as $sk) {
            $chips .= '<span class="cb-chip">' . e($sk) . '</span>';
        }
        $desc = e(mb_substr($job['description'], 0, 120)) . (mb_strlen($job['description']) > 120 ? '...' : '');
        $link = 'opportunity.php?id=' . urlencode($job['id']);
        if ($kind === 'job') {
            $typeText = $job['employment'];
            $foot = (!$job['salary_undisclosed'] && ($job['min_salary'] !== '' || $job['max_salary'] !== ''))
                ? '<i class="fa-solid fa-money-bill-wave me-1"></i> PKR ' . e($job['min_salary']) . ($job['max_salary'] !== '' ? ' - ' . e($job['max_salary']) : '')
                : '<i class="fa-regular fa-clock me-1"></i> ' . e($job['experience'] !== '' ? $job['experience'] : 'Apply now');
            $cls = 'job-list-card';
        } else {
            $typeText = $job['employment'] !== '' ? $job['employment'] : 'Internship';
            $foot = '<i class="fa-regular fa-clock me-1"></i> ' . e($job['duration'] !== '' ? $job['duration'] : 'Flexible duration');
            $cls = 'internship-list-card';
        }
        $html .= '<article class="col-md-6 col-xl-4 ' . $cls . '" data-cat="' . e($job['category']) . '"><div class="cb-card cb-opp hover">'
            . ($job['featured'] ? '<span class="featured-ribbon"><i class="fa-solid fa-star"></i> Featured</span>' : '')
            . '<div class="d-flex align-items-center gap-3"><span class="cb-icon ' . $meta['cls'] . '"><i class="fa-solid ' . $meta['icon'] . '"></i></span>'
            . '<div><span class="cb-chip gray mb-1">' . e($typeText) . '</span><span class="cb-chip alt mb-1">' . e($job['work_mode']) . '</span></div></div>'
            . '<h3>' . e($job['title']) . '</h3><div class="company">' . e($job['company']) . '</div>'
            . '<div class="meta"><i class="fa-solid fa-location-dot me-1"></i> ' . e($job['location']) . '</div>'
            . '<p class="desc">' . $desc . '</p>'
            . '<div>' . $chips . '<span class="cb-chip amber">' . e($job['category']) . '</span></div>'
            . '<div class="d-flex justify-content-between align-items-center mt-2 pt-3 border-top"><span class="meta">' . $foot . '</span>'
            . '<a href="' . $link . '" class="btn btn-primary btn-sm">View Details</a></div></div></article>';
    }
    return $html;
}

/* ---------- search filtering (server side) ---------- */

/*
 * $html   : the cards markup
 * $cls    : css class of each <article>
 * $params : list of GET parameter names to use as filters
 * $map    : value => list of keywords (any keyword matching is enough)
 */
function filter_params($html, $cls, $params)
{
    $rules = array();
    foreach ($params as $p) {
        $val = isset($_GET[$p]) ? trim((string)$_GET[$p]) : '';
        if ($val === '' || stripos($val, 'all ') === 0) {
            continue;
        }
        if ($p === 'category' || $p === 'internship-category') {
            $rules[] = array('cat', cb_canon_cat($val));
        } elseif ($p === 'company-industry') {
            $rules[] = array('ind', cb_canon_cat($val, true));
        } else {
            $rules[] = array('txt', strtolower($val));
        }
    }
    if (!$rules) {
        return $html;
    }
    $count = 0;
    $out = preg_replace_callback(
        '#<article\b[^>]*class="[^"]*\b' . preg_quote($cls, '#') . '\b[^"]*"[^>]*>.*?</article>#is',
        function ($m) use ($rules, &$count) {
            $text = strtolower(html_entity_decode(strip_tags($m[0]), ENT_QUOTES, 'UTF-8'));
            $text = preg_replace('/\s+/', ' ', $text);
            $dataCat = '';
            if (preg_match('#data-cat="([^"]*)"#', $m[0], $c)) {
                $dataCat = $c[1];
            }
            foreach ($rules as $r) {
                if ($r[0] === 'cat' || $r[0] === 'ind') {
                    if (cb_canon_cat($dataCat, $r[0] === 'ind') !== $r[1]) {
                        return '';
                    }
                } elseif (strpos($text, $r[1]) === false) {
                    return '';
                }
            }
            $count++;
            return $m[0];
        },
        $html
    );
    if ($count === 0) {
        $out .= '<div class="col-12"><div class="empty-state"><i class="fa-solid fa-magnifying-glass"></i>'
            . '<p class="mb-0 fw-semibold">No results found. Try different search words or filters.</p></div></div>';
    }
    return $out;
}


/* ---------- categories (every career field) ---------- */

function cb_categories()
{
    return array(
        'IT & Software' => array('Software Development', 'Web Development', 'Data Science & AI', 'Cyber Security', 'UI/UX Design', 'IT Support & Networking'),
        'Business & Finance' => array('Accounting & Finance', 'Banking', 'Business & Management', 'Sales & Marketing', 'Digital Marketing', 'Human Resources', 'Customer Service', 'Administration & Office'),
        'Healthcare & Science' => array('Medical & Healthcare', 'Nursing', 'Pharmacy', 'Research & Laboratory'),
        'Engineering & Construction' => array('Civil Engineering', 'Mechanical Engineering', 'Electrical Engineering', 'Architecture & Interior'),
        'Education & Public Service' => array('Teaching & Training', 'NGO & Social Work', 'Government & Public Sector'),
        'Creative & Media' => array('Graphic Design', 'Content Writing & Media', 'Photography & Video'),
        'Other Fields' => array('Law & Legal', 'Hospitality & Tourism', 'Supply Chain & Logistics', 'Agriculture', 'Retail & E-commerce', 'Manufacturing', 'Other'),
    );
}

function cb_industries()
{
    return array('IT & Software', 'Banking & Finance', 'Healthcare & Pharma', 'Education & Training', 'Engineering & Construction',
        'Manufacturing & Industry', 'Retail & E-commerce', 'Marketing & Advertising', 'Media & Creative', 'Hospitality & Tourism',
        'Logistics & Transport', 'Agriculture & Food', 'Legal & Consulting', 'NGO & Government', 'Telecom & Energy', 'Other');
}

/* <option> list. $all = text of the "all" option (filters) or $placeholder for forms (value ""). $grouped = use <optgroup>. */
function cb_category_options($firstLabel, $firstIsAll = true)
{
    $out = '<option value="' . ($firstIsAll ? e($firstLabel) : '') . '">' . e($firstLabel) . '</option>';
    foreach (cb_categories() as $group => $items) {
        $out .= '<optgroup label="' . e($group) . '">';
        foreach ($items as $it) {
            $out .= '<option>' . e($it) . '</option>';
        }
        $out .= '</optgroup>';
    }
    return $out;
}

function cb_industry_options($firstLabel, $firstIsAll = true)
{
    $out = '<option value="' . ($firstIsAll ? e($firstLabel) : '') . '">' . e($firstLabel) . '</option>';
    foreach (cb_industries() as $it) {
        $out .= '<option>' . e($it) . '</option>';
    }
    return $out;
}

/* icon + colour class for a category (used on cards, tiles, details) */
function cb_cat_meta($cat)
{
    static $icons = array(
        'software development' => 'fa-code', 'web development' => 'fa-globe', 'data science & ai' => 'fa-brain', 'cyber security' => 'fa-shield-halved',
        'ui/ux design' => 'fa-pen-ruler', 'it support & networking' => 'fa-network-wired', 'accounting & finance' => 'fa-calculator',
        'banking' => 'fa-building-columns', 'business & management' => 'fa-briefcase', 'sales & marketing' => 'fa-bullhorn',
        'digital marketing' => 'fa-hashtag', 'human resources' => 'fa-people-group', 'customer service' => 'fa-headset',
        'administration & office' => 'fa-folder-open', 'medical & healthcare' => 'fa-stethoscope', 'nursing' => 'fa-user-nurse',
        'pharmacy' => 'fa-pills', 'research & laboratory' => 'fa-flask', 'civil engineering' => 'fa-helmet-safety',
        'mechanical engineering' => 'fa-gears', 'electrical engineering' => 'fa-bolt', 'architecture & interior' => 'fa-compass-drafting',
        'teaching & training' => 'fa-chalkboard-user', 'ngo & social work' => 'fa-hand-holding-heart', 'government & public sector' => 'fa-landmark',
        'graphic design' => 'fa-palette', 'content writing & media' => 'fa-pen-nib', 'photography & video' => 'fa-camera',
        'law & legal' => 'fa-scale-balanced', 'hospitality & tourism' => 'fa-concierge-bell', 'supply chain & logistics' => 'fa-truck-fast',
        'agriculture' => 'fa-seedling', 'retail & e-commerce' => 'fa-cart-shopping', 'manufacturing' => 'fa-industry', 'other' => 'fa-layer-group',
    );
    $key = cb_canon_cat($cat);
    $icon = isset($icons[$key]) ? $icons[$key] : 'fa-briefcase';
    $n = (abs(crc32($key)) % 9) + 1;
    return array('icon' => $icon, 'cls' => 'c' . $n);
}

/* normalise a category / industry so old saved values still match the new lists */
function cb_canon_cat($s, $industry = false)
{
    $s = strtolower(trim(html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8')));
    $s = preg_replace('#\s*/\s*#', '/', $s);
    $s = preg_replace('/\s+/', ' ', $s);
    if ($industry) {
        $alias = array('information technology' => 'it & software', 'software development' => 'it & software', 'artificial intelligence' => 'it & software',
            'finance and banking' => 'banking & finance', 'healthcare' => 'healthcare & pharma', 'education' => 'education & training',
            'e-commerce' => 'retail & e-commerce', 'marketing and advertising' => 'marketing & advertising', 'it and technology' => 'it & software',
            'design and digital media' => 'media & creative', 'data science' => 'it & software');
    } else {
        $alias = array('software engineering' => 'software development', 'artificial intelligence/ml' => 'data science & ai', 'data science' => 'data science & ai',
            'business and management' => 'business & management', 'ui / ux design' => 'ui/ux design');
    }
    return isset($alias[$s]) ? $alias[$s] : $s;
}

/* ---------- shared layout bits (Bootstrap 5) ---------- */

function cb_head($title, $extra = '')
{
    return '<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . '</title>'
        . '<link rel="icon" type="image/png" href="images/logo.png">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">'
        . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">'
        . '<link rel="stylesheet" href="style.css">'
        . '<script>document.documentElement.className+=" js";</script>' . $extra;
}

/* Inner-page hero: eyebrow, title, lead text, optional image + button */
function cb_page_hero($eyebrow, $title, $lead, $img = '', $imgAlt = '', $btnHtml = '')
{
    $col = $img !== '' ? 'col-lg-7' : 'col-lg-9';
    $h = '<section class="cb-page-hero"><div class="container"><div class="row align-items-center g-4"><div class="' . $col . '">'
        . '<span class="cb-eyebrow">' . $eyebrow . '</span><h1 class="mb-3">' . $title . '</h1><p class="lead mb-4">' . $lead . '</p>' . $btnHtml . '</div>';
    if ($img !== '') {
        $h .= '<div class="col-lg-5 d-none d-lg-block"><img src="' . e($img) . '" alt="' . e($imgAlt) . '"></div>';
    }
    return $h . '</div></div></section>';
}

function cb_section_title($eyebrow, $title, $text = '')
{
    return '<div class="cb-title"><span class="cb-eyebrow">' . $eyebrow . '</span><h2>' . $title . '</h2>' . ($text !== '' ? '<p>' . $text . '</p>' : '') . '</div>';
}

/* Portal page heading (dashboard sub pages) */
function cb_portal_head($eyebrow, $title, $text, $btnHtml = '', $img = '')
{
    if ($img !== '') {
        return '<section class="cb-portal-head"><div class="container"><div class="cb-banner"><div class="row align-items-center g-4"><div class="col-lg-7">'
            . '<span class="cb-eyebrow">' . $eyebrow . '</span><h1>' . $title . '</h1><p class="mb-3">' . $text . '</p>' . $btnHtml . '</div>'
            . '<div class="col-lg-5 d-none d-lg-block"><img class="cb-banner-img" src="' . e($img) . '" alt="' . e(strip_tags(html_entity_decode($title))) . '"></div></div></div></div></section>';
    }
    return '<section class="cb-portal-head"><div class="container"><div class="d-flex flex-wrap justify-content-between align-items-end gap-3"><div>'
        . '<span class="cb-eyebrow">' . $eyebrow . '</span><h1>' . $title . '</h1><p>' . $text . '</p></div>' . $btnHtml . '</div></div></section>';
}

function cb_content_page($tag, $title, $lead, $img, $cards)
{
    $o = cb_page_hero($tag, $title, $lead, $img, html_entity_decode($title), '<a class="btn btn-light-glass" href="resources.php"><i class="fa-solid fa-arrow-left me-2"></i>Back to Resources</a>');
    $o .= '<section class="cb-section"><div class="container"><div class="row g-4">';
    $i = 0;
    foreach ($cards as $c) {
        $o .= '<div class="col-md-6 col-lg-4"><article class="cb-card hover cb-card-body">'
            . '<span class="cb-icon c' . (($i % 9) + 1) . ' mb-3"><i class="fa-solid ' . (isset($c[2]) ? $c[2] : 'fa-lightbulb') . '"></i></span>'
            . (isset($c[3]) ? '<span class="cb-chip d-block" style="width:fit-content">' . e($c[3]) . '</span>' : '')
            . '<h3 class="h5">' . e($c[0]) . '</h3><p class="text-muted mb-0">' . e($c[1]) . '</p></article></div>';
        $i++;
    }
    $o .= '</div><div class="text-center mt-5 d-flex gap-2 justify-content-center flex-wrap">'
        . '<a class="btn btn-primary" href="student-dashboard.php">Student Dashboard</a><a class="btn btn-outline-primary" href="resources.php">All Resources</a></div></div></section>';
    return $o;
}

/* ---------- whole page post-processing ---------- */

function fill_with($data)
{
    $GLOBALS['CB_FILL'] = is_array($data) ? $data : array();
}

function cb_fill_forms($html, $data)
{
    // textarea
    $html = preg_replace_callback('#<textarea\b([^>]*)>(.*?)</textarea>#is', function ($m) use ($data) {
        if (preg_match('#\bname="([^"]+)"#', $m[1], $n) && isset($data[$n[1]]) && is_string($data[$n[1]])) {
            return '<textarea' . $m[1] . '>' . e($data[$n[1]]) . '</textarea>';
        }
        return $m[0];
    }, $html);

    // select
    $html = preg_replace_callback('#<select\b([^>]*)>(.*?)</select>#is', function ($m) use ($data) {
        if (!preg_match('#\bname="([^"]+)"#', $m[1], $n) || !isset($data[$n[1]]) || !is_string($data[$n[1]])) {
            return $m[0];
        }
        $wanted = $data[$n[1]];
        $options = preg_replace_callback('#<option\b([^>]*)>(.*?)</option>#is', function ($o) use ($wanted) {
            $attrs = $o[1];
            $text = trim(strip_tags($o[2]));
            if (preg_match('#\bvalue="([^"]*)"#', $attrs, $v)) {
                $optValue = html_entity_decode($v[1], ENT_QUOTES, 'UTF-8');
            } else {
                $optValue = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
            }
            $attrs = preg_replace('#\s+selected(="[^"]*")?#i', '', $attrs);
            if ($optValue === $wanted) {
                $attrs .= ' selected';
            }
            return '<option' . $attrs . '>' . $o[2] . '</option>';
        }, $m[2]);
        return '<select' . $m[1] . '>' . $options . '</select>';
    }, $html);

    // input
    $html = preg_replace_callback('#<input\b([^>]*?)(\s*/)?>#i', function ($m) use ($data) {
        $attrs = $m[1];
        $slash = isset($m[2]) ? $m[2] : '';
        if (!preg_match('#\bname="([^"]+)"#', $attrs, $n) || !isset($data[$n[1]]) || !is_string($data[$n[1]])) {
            return $m[0];
        }
        $name = $n[1];
        $type = 'text';
        if (preg_match('#\btype="([^"]+)"#i', $attrs, $t)) {
            $type = strtolower($t[1]);
        }
        if (in_array($type, array('password', 'file', 'submit', 'button', 'hidden', 'reset', 'image'), true)) {
            return $m[0];
        }
        if ($type === 'radio' || $type === 'checkbox') {
            $attrs = preg_replace('#\s+checked(="[^"]*")?#i', '', $attrs);
            $val = 'on';
            if (preg_match('#\bvalue="([^"]*)"#', $attrs, $v)) {
                $val = html_entity_decode($v[1], ENT_QUOTES, 'UTF-8');
            }
            if ($val === $data[$name]) {
                $attrs .= ' checked';
            }
            return '<input' . $attrs . $slash . '>';
        }
        $attrs = preg_replace('#\s+value="[^"]*"#i', '', $attrs);
        return '<input' . $attrs . ' value="' . e($data[$name]) . '"' . $slash . '>';
    }, $html);

    return $html;
}

/* ---------- Shared header / footer (same on every page) ---------- */

function cb_header($active = '')
{
    $u = current_user();
    $role = $u ? $u['role'] : '';
    $home = $role === 'recruiter' ? 'recruiter-dashboard.php' : ($role === 'student' ? 'student-dashboard.php' : 'index.php');
    $nav = '';
    $right = '';

    if ($role === 'recruiter') {
        $links = array('dashboard' => array('recruiter-dashboard.php', 'Dashboard'), 'profile' => array('company-profile.php', 'Company Profile'),
            'post' => array('post-job.php', 'Post Jobs/Internships'), 'manage' => array('manage-applicants.php', 'Manage Applications'),
            'interviews' => array('schedule-interview.php', 'Interview Details'));
    } elseif ($role === 'student') {
        $links = array('dashboard' => array('student-dashboard.php', 'Dashboard'), 'jobs' => array('jobs.php', 'Jobs'),
            'internships' => array('internships.php', 'Internships'), 'companies' => array('companies.php', 'Companies'),
            'resources' => array('resources.php', 'Resources'), 'applications' => array('my-applications.php', 'My Applications'));
    } else {
        $links = array();   // public pages: only logo + Login / Sign Up
    }
    foreach ($links as $key => $l) {
        $nav .= '<li class="nav-item"><a class="nav-link' . ($key === $active ? ' active' : '') . '" href="' . $l[0] . '">' . $l[1] . '</a></li>';
    }

    if ($role === '') {
        if ($active === 'auth') {
            $right = '<a class="btn btn-signup" href="index.php"><i class="fa-solid fa-house me-2"></i>Back to Home</a>';
        } else {
            $right = '<a class="btn btn-outline-primary" href="login.php">Login</a><a class="btn btn-signup" href="signup.php">Sign Up</a>';
        }
    } else {
        $right = '<a class="btn btn-logout" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a>';
    }

    $menu = '';
    if ($nav !== '') {
        $menu = '<ul class="navbar-nav ms-auto me-lg-3 mb-2 mb-lg-0 gap-lg-1">' . $nav . '</ul>';
    }
    $toggler = '';
    $collapseCls = 'collapse navbar-collapse';
    if ($nav !== '') {
        $toggler = '<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#cbNav" aria-controls="cbNav" aria-expanded="false" aria-label="Toggle navigation">'
            . '<i class="fa-solid fa-bars fs-4 text-dark"></i></button>';
        $rightWrap = '<div class="' . $collapseCls . '" id="cbNav">' . $menu
            . '<div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 cb-nav-actions">' . $right . '</div></div>';
    } else {
        // no page links: logo on the left, buttons on the right (always visible, also on mobile)
        $rightWrap = '<div class="d-flex align-items-center gap-2 ms-auto cb-nav-actions">' . $right . '</div>';
    }
    return '<header><nav class="navbar navbar-expand-lg sticky-top cb-navbar"><div class="container">'
        . '<a class="navbar-brand" href="' . $home . '"><img src="images/logo.png" alt="CareerBridge Logo"></a>'
        . $toggler . $rightWrap . '</div></nav></header>';
}

function cb_footer()
{
    // Slim footer: brand, About Us / Contact Us, social links, copyright
    return '<footer class="cb-footer cb-footer-slim"><div class="container">'
        . '<div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">'
        . '<div class="text-center text-md-start"><div class="brand">Career<span>Bridge</span></div><p class="small mb-0">Bridging talent and opportunities.</p></div>'
        . '<ul class="cb-footer-links d-flex align-items-center gap-4 mb-0"><li><a href="about.php">About Us</a></li><li><a href="contact.php">Contact Us</a></li></ul>'
        . '<div class="cb-social"><a href="#" title="Instagram" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>'
        . '<a href="#" title="WhatsApp" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>'
        . '<a href="#" title="Facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>'
        . '<a href="#" title="X" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a></div></div>'
        . '<hr><p class="text-center small mb-0">&copy; ' . date('Y') . ' CareerBridge. All Rights Reserved.</p></div></footer>'
        . '<div id="cbScrollBar" aria-hidden="true"></div>'
        . '<button type="button" id="backToTop" class="btn btn-primary" aria-label="Back to top" title="Back to top"><i class="fa-solid fa-arrow-up"></i></button>'
        . '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>'
        /* Task 9: jQuery (third-party library) - must load BEFORE script.js */
        . '<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>'
        /* Task 1: our own JavaScript file, linked on every page */
        . '<script src="script.js"></script>'
        . '<script>(function(){var els=document.querySelectorAll(".reveal");if(!("IntersectionObserver" in window)){els.forEach(function(e){e.classList.add("in")});return;}'
        . 'var io=new IntersectionObserver(function(en){en.forEach(function(x){if(x.isIntersecting){x.target.classList.add("in");io.unobserve(x.target);}});},{threshold:.12});'
        . 'els.forEach(function(e){io.observe(e)});})();</script>';
}

/* Student-side pages are not for recruiters: send them back to their own dashboard */
function block_recruiter()
{
    $u = current_user();
    if (!$u) {
        $next = basename($_SERVER['SCRIPT_NAME']);
        if (isset($_GET['id']) && preg_match('/^[A-Za-z0-9.]+$/', (string)$_GET['id'])) {
            $next .= '?id=' . $_GET['id'];
        }
        set_flash('error', 'Please log in or create a free account to explore CareerBridge.');
        redirect('login.php?next=' . urlencode($next));
    }
    if ($u['role'] === 'recruiter') {
        redirect('recruiter-dashboard.php');
    }
}

/* where a "get started" style button should lead for the current visitor */
function cb_cta_url()
{
    $u = current_user();
    if (!$u) {
        return 'signup.php';
    }
    return $u['role'] === 'recruiter' ? 'recruiter-dashboard.php' : 'jobs.php';
}

function cb_page_filter($html)
{
    if (!empty($GLOBALS['CB_NO_FILTER'])) {
        return $html;
    }
    // only touch HTML pages
    if (stripos($html, '<html') === false) {
        return $html;
    }

    $user = current_user();

    // 1. Navigation: Login / Sign Up  ->  Dashboard / Logout when logged in
    if ($user) {
        $dash = dashboard_url($user['role']);
        $html = preg_replace_callback('#<nav\b.*?</nav>#is', function ($m) use ($dash) {
            $nav = preg_replace('#<a\b[^>]*href="login\.php"[^>]*>\s*Login\s*</a>#i',
                '<a href="' . $dash . '">Dashboard</a>', $m[0]);
            $nav = preg_replace('#<a\b[^>]*href="signup\.php"[^>]*>\s*Sign Up\s*</a>#i',
                '<a class="nav-signup" href="logout.php">Logout</a>', $nav);
            return $nav;
        }, $html);
    }

    // 2. Form values (kept after errors / search)
    if (!empty($GLOBALS['CB_FILL'])) {
        $html = cb_fill_forms($html, $GLOBALS['CB_FILL']);
    }

    // 3. CSRF token inside every POST form
    $token = csrf_token();
    $html = preg_replace(
        '#(<form\b[^>]*method="post"[^>]*>)#i',
        '$1<input type="hidden" name="csrf_token" value="' . $token . '">',
        $html
    );

    // 4. Flash message
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $cls = ($f['type'] === 'success') ? 'alert-success' : 'alert-danger';
        $icon = ($f['type'] === 'success') ? 'fa-circle-check' : 'fa-circle-exclamation';
        $box = '<div class="container cb-flash"><div role="alert" class="alert ' . $cls . ' alert-dismissible fade show shadow-sm border-0 rounded-4 mb-0">'
            . '<i class="fa-solid ' . $icon . ' me-2"></i>' . e($f['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
        $count = 0;
        $html = preg_replace_callback('#<main\b[^>]*>#i', function ($m) use ($box) {
            return $m[0] . $box;
        }, $html, 1, $count);
        if ($count === 0) {
            $html = preg_replace_callback('#</header>#i', function ($m) use ($box) {
                return $m[0] . $box;
            }, $html, 1);
        }
    }

    return $html;
}

ob_start('cb_page_filter');

/* POST value helper (never throws "undefined index") */
function post($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? clean($_POST[$key]) : '';
}
