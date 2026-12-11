<?php
/* MySQL connection (PDO). Change these 4 values to match your XAMPP/WAMP setup. */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'careerbridge_ml');
define('DB_USER', 'root');
define('DB_PASS', '');

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ));
        } catch (PDOException $ex) {
            http_response_code(500);
            exit('Database connection failed. Import database.sql in phpMyAdmin and check includes/db.php settings.');
        }
    }
    return $pdo;
}

function q($sql, $params = array())
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_all($sql, $params = array()) { return q($sql, $params)->fetchAll(); }
function q_one($sql, $params = array()) { $r = q($sql, $params)->fetch(); return $r ? $r : null; }
