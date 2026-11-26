<?php
// Run once: http://localhost/katara-flow/setup.php
// Builds the database from db.sql and adds the starter admin and staff accounts.
// Opening it again does NOT delete anything. To wipe everything and start fresh on purpose,
// open: http://localhost/katara-flow/setup.php?reset=1
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/password_policy.php';

$need = ['system_administrator', 'office_administrator', 'ncwsc_staff', 'resident', 'locations', 'reports',
    'assignments', 'status_logs', 'notifications', 'login_verifications'];
$log = [];
$ok = true;

try {
    // 1. Connect to MySQL itself (the application database may not exist yet)
    $pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $log[] = 'Connected to MySQL.';

    // 2. Is the database already built with all 10 tables?
    $ready = false;
    $found = $pdo->query("SHOW DATABASES LIKE '" . DB_NAME . "'")->fetchColumn();
    if ($found !== false) {
        $pdo->exec('USE `' . DB_NAME . '`');
        $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $ready = count(array_diff($need, $have)) === 0;
    }
    $reset = isset($_GET['reset']);

    // 3. Build (or rebuild) it from db.sql only when needed
    if (!$ready || $reset) {
        $sql = file_get_contents(__DIR__ . '/db.sql');
        if ($sql === false) {
            throw new RuntimeException('Could not read db.sql. It must be in the same folder as setup.php.');
        }
        $pdo->exec($sql);
        $pdo->exec('USE `' . DB_NAME . '`');
        $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_diff($need, $have);
        if ($missing) {
            throw new RuntimeException('These tables were not created: ' . implode(', ', $missing)
                . '. Import db.sql in phpMyAdmin to see the exact SQL error.');
        }
        $log[] = 'Database "' . DB_NAME . '" built with all 10 tables.';
    } else {
        $log[] = 'Database is already built, so nothing was changed. (To wipe it and start fresh, open setup.php?reset=1)';
    }

    // 4. Starter accounts (only if there is no administrator yet).
    $count = (int) $pdo->query('SELECT COUNT(*) FROM system_administrator')->fetchColumn();
    if ($count === 0) {
        $adminPassword = generate_temp_password();
        $officePassword = generate_temp_password();
        $staffPassword = generate_temp_password();
        $pdo->prepare('INSERT INTO system_administrator (full_name, username, email, phone, password_hash) VALUES (?, ?, ?, ?, ?)')
            ->execute(['System Administrator', 'admin', 'admin@katara.local', '+254700000000',
                password_hash($adminPassword, PASSWORD_DEFAULT)]);
        $adminId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO office_administrator (admin_id, full_name, username, email, phone, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$adminId, 'Office Administrator', 'office', 'office@ncwsc.go.ke', '+254722222222',
                password_hash($officePassword, PASSWORD_DEFAULT)]);
        $pdo->prepare('INSERT INTO ncwsc_staff (admin_id, full_name, username, email, phone, password_hash) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$adminId, 'NCWSC Field Officer', 'staff', 'staff@ncwsc.go.ke', '+254711111111',
                password_hash($staffPassword, PASSWORD_DEFAULT)]);
        $log[] = 'Created starter accounts. Save these generated passwords now; setup will not show them again.';
        $log[] = 'System administrator: admin / ' . $adminPassword;
        $log[] = 'Office administrator: office / ' . $officePassword;
        $log[] = 'NCWSC staff: staff / ' . $staffPassword;
    } else {
        $log[] = 'An administrator already exists, so no starter accounts were added.';
    }
} catch (Throwable $e) {
    $ok = false;
    $log[] = 'PROBLEM: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Katara Flow - Setup</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
  <h4>Katara Flow setup</h4>
  <ul>
    <?php foreach ($log as $line): ?>
      <li><?php echo htmlspecialchars($line); ?></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($ok): ?>
    <p class="text-success fw-semibold">Setup finished.</p>
    <a class="btn btn-primary" href="login.php">Go to the login page</a>
  <?php else: ?>
    <p class="text-danger fw-semibold">Setup did not finish. Fix the problem above and refresh this page.</p>
  <?php endif; ?>
</body>
</html>
