<?php
/*
 * CareerBridge ML helpers
 * - talks to the Node.js ML API (ml-service, http://127.0.0.1:3000)
 * - stores each student's latest resume analysis in the table ml_resumes (created automatically)
 */

define('ML_API_URL', 'http://127.0.0.1:3000');
define('ML_API_KEY', 'careerbridge-dev-key');   // must match ML_API_KEY of the Node service
define('ML_MAX_UPLOAD', 3 * 1024 * 1024);        // 3 MB
define('ML_MAX_JOBS', 300);

/* ---------- API call ---------- */

/* Returns array('ok' => bool, 'data' => array|null, 'error' => string) */
function ml_call($path, $payload = null, $timeout = 90)
{
    $json = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    $headers = array('Content-Type: application/json', 'x-api-key: ' . ML_API_KEY);
    $body = false;
    $code = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init(ML_API_URL . $path);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => $headers,
        ));
        if ($json !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(array('http' => array(
            'method' => $json === null ? 'GET' : 'POST', 'header' => implode("\r\n", $headers),
            'content' => $json === null ? '' : $json, 'timeout' => $timeout, 'ignore_errors' => true,
        )));
        $body = @file_get_contents(ML_API_URL . $path, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $code = (int)$m[1];
        }
    }

    if ($body === false || $code === 0) {
        return array('ok' => false, 'data' => null,
            'error' => 'The ML service is not running. Start it by double-clicking ml-service/start-ml.bat, then try again.');
    }
    $data = json_decode($body, true);
    if ($code >= 400 || !is_array($data)) {
        $msg = (is_array($data) && !empty($data['error'])) ? $data['error'] : 'The ML service returned an error (HTTP ' . $code . ').';
        return array('ok' => false, 'data' => null, 'error' => $msg);
    }
    return array('ok' => true, 'data' => $data, 'error' => '');
}

/* ---------- storage ---------- */

function ml_ensure_tables()
{
    static $done = false;
    if ($done) { return; }
    q('CREATE TABLE IF NOT EXISTS ml_resumes (
        user_id INT UNSIGNED NOT NULL PRIMARY KEY,
        source VARCHAR(20) NOT NULL,
        file_name VARCHAR(190) NULL,
        resume_text MEDIUMTEXT NOT NULL,
        analysis_json MEDIUMTEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB');
    $done = true;
}

function ml_save_resume($uid, $source, $fileName, $text, $analysis)
{
    q('INSERT INTO ml_resumes (user_id, source, file_name, resume_text, analysis_json) VALUES (?,?,?,?,?)
       ON DUPLICATE KEY UPDATE source = VALUES(source), file_name = VALUES(file_name),
       resume_text = VALUES(resume_text), analysis_json = VALUES(analysis_json)',
        array((int)$uid, $source, $fileName, $text, json_encode($analysis, JSON_UNESCAPED_UNICODE)));
}

/* Returns array('text' =>, 'analysis' =>, 'source' =>, 'file_name' =>, 'updated_at' =>) or null */
function ml_get_resume($uid)
{
    $r = q_one('SELECT * FROM ml_resumes WHERE user_id = ?', array((int)$uid));
    if (!$r) { return null; }
    $a = json_decode($r['analysis_json'], true);
    return array('text' => $r['resume_text'], 'analysis' => is_array($a) ? $a : array(),
        'source' => $r['source'], 'file_name' => $r['file_name'], 'updated_at' => $r['updated_at']);
}

/* ---------- resume text sources ---------- */

/* Plain text version of a resume made with the Resume Builder ($_SESSION['resume']) */
function ml_builder_text($r)
{
    $t = $r['full_name'] . "\n";
    if (!empty($r['job_title'])) { $t .= $r['job_title'] . "\n"; }
    $t .= implode(' | ', array_filter(array($r['email'], $r['phone'], $r['city'], $r['linkedin']))) . "\n\n";
    if (!empty($r['summary'])) { $t .= "PROFESSIONAL SUMMARY\n" . $r['summary'] . "\n\n"; }
    if (!empty($r['education'])) {
        $t .= "EDUCATION\n";
        foreach ($r['education'] as $ed) { $t .= '- ' . $ed['degree'] . ', ' . $ed['institute'] . ' (' . $ed['years'] . ")\n"; }
        $t .= "\n";
    }
    if (!empty($r['experience'])) {
        $t .= "EXPERIENCE\n";
        foreach ($r['experience'] as $ex) {
            $t .= '- ' . $ex['role'] . ', ' . $ex['company'] . ' (' . $ex['years'] . ")\n";
            if ($ex['details'] !== '') { $t .= '  ' . $ex['details'] . "\n"; }
        }
        $t .= "\n";
    }
    if (!empty($r['projects'])) {
        $t .= "PROJECTS\n";
        foreach ($r['projects'] as $p) { $t .= '- ' . $p['name'] . ': ' . $p['description'] . "\n"; }
        $t .= "\n";
    }
    if (!empty($r['skills'])) { $t .= "SKILLS\n" . implode(', ', $r['skills']) . "\n\n"; }
    if (!empty($r['certifications'])) { $t .= "CERTIFICATIONS\n- " . implode("\n- ", $r['certifications']) . "\n\n"; }
    if (!empty($r['languages'])) { $t .= "LANGUAGES\n" . $r['languages'] . "\n"; }
    return $t;
}

/* Reads an uploaded PDF / DOCX / TXT and returns array('text', 'name', 'error') */
function ml_text_from_upload($f)
{
    $out = array('text' => '', 'name' => '', 'error' => '');
    if (!$f || !isset($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        $out['error'] = 'Please choose a resume file (PDF, DOCX or TXT).';
        return $out;
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > ML_MAX_UPLOAD) {
        $out['error'] = 'The file is too large. The maximum size is 3 MB.';
        return $out;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $out['error'] = 'The file could not be uploaded. Please try again.';
        return $out;
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('pdf', 'docx', 'txt'), true)) {
        $out['error'] = 'Only PDF, DOCX or TXT files are supported.';
        return $out;
    }
    $bytes = file_get_contents($f['tmp_name']);
    if (($ext === 'pdf' && substr($bytes, 0, 4) !== '%PDF') || ($ext === 'docx' && substr($bytes, 0, 2) !== 'PK')) {
        $out['error'] = 'This file does not look like a valid ' . strtoupper($ext) . ' document.';
        return $out;
    }
    $r = ml_call('/extract-text', array('filename' => 'resume.' . $ext, 'data_base64' => base64_encode($bytes)));
    if (!$r['ok']) {
        $out['error'] = $r['error'];
        return $out;
    }
    $out['text'] = $r['data']['text'];
    $out['name'] = mb_substr(preg_replace('/[^A-Za-z0-9._ -]+/', '', basename($f['name'])), 0, 120);
    return $out;
}

/* ---------- jobs ---------- */

/* Jobs from the database in the format the ML API expects. Returns array(payloadList, metaById). */
function ml_load_jobs($kind = '')
{
    $sql = 'SELECT id, kind, title, company_name, location, job_type, description, skills, qualifications, experience FROM jobs';
    $params = array();
    if ($kind === 'job' || $kind === 'internship') {
        $sql .= ' WHERE kind = ?';
        $params[] = $kind;
    }
    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT ' . (int)ML_MAX_JOBS;
    $payload = array();
    $meta = array();
    foreach (q_all($sql, $params) as $r) {
        $id = (string)$r['id'];
        $payload[] = array('id' => $id, 'title' => $r['title'], 'description' => (string)$r['description'],
            'skills' => (string)$r['skills'], 'qualifications' => (string)$r['qualifications'], 'experience' => (string)$r['experience']);
        $meta[$id] = $r;
    }
    return array($payload, $meta);
}

/* ---------- small view helpers ---------- */

function ml_styles()
{
    return '<style>
.ml-chip{display:inline-block;font-size:.8rem;font-weight:600;padding:.3rem .75rem;border-radius:999px;margin:0 .35rem .4rem 0;background:#eef2ff;color:#4338ca}
.ml-chip.have{background:#dcfce7;color:#166534}.ml-chip.miss{background:#fee2e2;color:#991b1b}.ml-chip.soft{background:#fff7e0;color:#b45309}
.ml-ring{--p:0;--c:#16a34a;width:78px;height:78px;border-radius:50%;display:grid;place-items:center;position:relative;flex:0 0 78px;font-weight:700;
 background:conic-gradient(var(--c) calc(var(--p)*1%),#e5e7eb 0)}
.ml-ring::before{content:"";position:absolute;inset:7px;background:#fff;border-radius:50%}
.ml-ring span{position:relative;font-size:1.05rem;color:#1d2a3b}
.ml-ring.moderate{--c:#f59e0b}.ml-ring.low{--c:#94a3b8}.ml-ring.lg{width:112px;height:112px;flex-basis:112px}.ml-ring.lg span{font-size:1.5rem}
.ml-bar{height:8px;border-radius:99px;background:#e5e7eb;overflow:hidden}.ml-bar>i{display:block;height:100%;background:#14b8a6;border-radius:99px}
.ml-level{font-size:.75rem;font-weight:700;padding:.22rem .65rem;border-radius:999px;white-space:nowrap}
.ml-level.high{background:#dcfce7;color:#166534}.ml-level.moderate{background:#fef3c7;color:#92400e}.ml-level.low{background:#f1f5f9;color:#475569}
.ml-muted{color:#64748b;font-size:.85rem}
.ml-card{padding:1.4rem}
</style>';
}

function ml_level_class($level)
{
    $l = strtolower((string)$level);
    return in_array($l, array('high', 'moderate', 'low'), true) ? $l : 'low';
}

function ml_ring($score, $level, $big = false)
{
    $s = max(0, min(100, (int)$score));
    return '<div class="ml-ring ' . ml_level_class($level) . ($big ? ' lg' : '') . '" style="--p:' . $s . '"><span>' . $s . '%</span></div>';
}

function ml_bar($pct)
{
    return '<div class="ml-bar"><i style="width:' . max(0, min(100, (int)$pct)) . '%"></i></div>';
}

/* The four parts of a match score */
function ml_breakdown_html($b)
{
    $rows = array(
        array('Skills match', $b['skills'], 40), array('Text similarity', $b['text'], 20),
        array('Category fit (neural network)', $b['category'], 20), array('Education & experience', $b['eduExp'], 20),
    );
    $h = '';
    foreach ($rows as $r) {
        $h .= '<div class="mb-2"><div class="d-flex justify-content-between small"><span>' . e($r[0]) . ' <span class="ml-muted">(' . (int)$r[2] . '%)</span></span><strong>'
            . ($r[1] === null ? 'n/a' : (int)$r[1] . '%') . '</strong></div>' . ml_bar($r[1] === null ? 0 : $r[1]) . '</div>';
    }
    return $h;
}
