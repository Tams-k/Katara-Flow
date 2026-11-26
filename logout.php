<?php
require __DIR__ . '/includes/auth.php';
$idle = isset($_GET['idle']);
$_SESSION = [];
session_destroy();
if ($idle) {
    // the browser sent us here because the page sat unused for too long
    session_start();
    flash('warning', 'You were signed out because of inactivity. Please sign in again.');
}
redirect('login.php');
