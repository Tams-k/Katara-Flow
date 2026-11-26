<?php
require __DIR__ . '/includes/auth.php';
if (!empty($_SESSION['user_id'])) {
    redirect(home_for_role((string) $_SESSION['role']));
}
redirect('login.php');
