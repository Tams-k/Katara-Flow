<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/password_policy.php';
require_once __DIR__ . '/verify.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// The four actors, each stored in its own table.
const ROLE_TABLES = [
    'admin'    => ['table' => 'system_administrator', 'id' => 'admin_id',        'label' => 'system administrator'],
    'office'   => ['table' => 'office_administrator', 'id' => 'office_admin_id', 'label' => 'office administrator'],
    'staff'    => ['table' => 'ncwsc_staff',          'id' => 'staff_id',        'label' => 'NCWSC staff'],
    'resident' => ['table' => 'resident',             'id' => 'resident_id',     'label' => 'resident'],
];

// Safe output: always wrap user data in e() before printing it in HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

// Flash messages: saved in the session, shown once on the next page.
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function render_flashes(): void
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    foreach ($items as $item) {
        echo '<div class="alert alert-' . e($item[0]) . '" role="alert">' . e($item[1]) . '</div>' . "\n";
    }
}

function home_for_role(string $role): string
{
    $map = [
        'resident' => 'resident-dashboard.php',
        'staff'    => 'NCWSC-report-queue.php',
        'office'   => 'office-queue.php',
        'admin'    => 'admin-panel.php',
    ];
    return $map[$role] ?? 'login.php';
}

// Call at the top of a page. $roles = one role, a list of roles, or null for any signed-in person.
function require_login($roles = null): array
{
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }
    if ($roles !== null && !in_array($_SESSION['role'] ?? '', (array) $roles, true)) {
        http_response_code(403);
        die('<p>403 - You do not have access to this page. <a href="index.php">Go back</a></p>');
    }
    // a person with a temporary password must choose their own before doing anything else
    if (!empty($_SESSION['must_change']) && basename($_SERVER['SCRIPT_NAME']) !== 'change-password.php') {
        redirect('change-password.php');
    }
    return [
        'id'   => (int) $_SESSION['user_id'],
        'name' => (string) $_SESSION['full_name'],
        'role' => (string) $_SESSION['role'],
    ];
}

// Finds an account by username in any of the four tables. Returns the row plus its role, or null.
function find_account(string $username): ?array
{
    foreach (ROLE_TABLES as $role => $src) {
        $stmt = db()->prepare(
            'SELECT ' . $src['id'] . ' AS id, full_name, username, email, phone, password_hash, must_change_password
             FROM ' . $src['table'] . ' WHERE username = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        if ($row) {
            $row['role'] = $role;
            return $row;
        }
    }
    return null;
}

// Finishes a sign-in (after the password and, when enabled, the verification code were accepted).
function complete_login(array $account): void
{
    session_regenerate_id(true);
    unset($_SESSION['pending'], $_SESSION['demo_code']);
    $_SESSION['user_id']       = (int) $account['id'];
    $_SESSION['full_name']     = $account['full_name'];
    $_SESSION['role']          = $account['role'];
    $_SESSION['must_change']   = ((int) $account['must_change_password']) === 1;
    $_SESSION['last_activity'] = time();
    redirect($_SESSION['must_change'] ? 'change-password.php' : home_for_role($account['role']));
}

// Hidden token in every form, so other websites cannot submit forms for the user.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        die('<p>Invalid form token. Go back, refresh the page and try again.</p>');
    }
}

// "In Progress" -> "InProgress" (matches the CSS class names status-InProgress etc.)
function status_class(string $status): string
{
    return str_replace(' ', '', $status);
}

// A username must be unique across all four actor tables, because one login form serves them all.
function username_exists(string $username): bool
{
    foreach (ROLE_TABLES as $src) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM ' . $src['table'] . ' WHERE username = ?');
        $stmt->execute([$username]);
        if ((int) $stmt->fetchColumn() > 0) {
            return true;
        }
    }
    return false;
}

// Idle sign-out: after IDLE_TIMEOUT_SECONDS without any request, the session ends.
if (!empty($_SESSION['user_id'])) {
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > IDLE_TIMEOUT_SECONDS) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('warning', 'You were signed out because of inactivity. Please sign in again.');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}
