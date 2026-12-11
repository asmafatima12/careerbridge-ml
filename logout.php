<?php
require __DIR__ . '/includes/init.php';
$_SESSION = array();
session_destroy();
session_start();
set_flash('success', 'You have been logged out.');
redirect('index.php');
