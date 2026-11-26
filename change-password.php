<?php
require __DIR__ . '/includes/auth.php';
$user   = require_login();                      // any signed-in role
$src    = ROLE_TABLES[$user['role']];
$forced = !empty($_SESSION['must_change']);     // true when the person is using a temporary password

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = db()->prepare(
        'SELECT full_name, username, email, password_hash FROM ' . $src['table'] . ' WHERE ' . $src['id'] . ' = ?');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        flash('danger', 'Your current password is not correct.');
    } elseif ($new !== $confirm) {
        flash('danger', 'The new passwords do not match.');
    } elseif ($new === $current) {
        flash('danger', 'The new password must be different from the current one.');
    } else {
        $problems = password_problems($new, [$row['full_name'], $row['username'], $row['email']]);
        if ($problems) {
            flash('danger', 'Choose a stronger password. ' . implode(' ', $problems));
        } else {
            db()->prepare(
                'UPDATE ' . $src['table'] . ' SET password_hash = ?, must_change_password = 0 WHERE ' . $src['id'] . ' = ?'
            )->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            $_SESSION['must_change'] = false;
            flash('success', 'Your password was changed.');
            redirect(home_for_role($user['role']));
        }
    }
    redirect('change-password.php');
}

$pageTitle  = 'Katara Flow - Change password';
$headerName = $user['name'];
$headerRole = $src['label'];
require __DIR__ . '/includes/header.php';
?>
<div class="p-4">
    <?php render_flashes(); ?>
    <div class="row justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold"><i class="bi bi-key"></i> Change password</div>
          <div class="card-body">
            <?php if ($forced): ?>
            <div class="alert alert-warning small">You are using a temporary password. Please choose your own password to continue.</div>
            <?php endif; ?>
            <form action="change-password.php" method="post">
              <?php echo csrf_field(); ?>
              <div class="mb-3">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control" id="current_password" name="current_password" type="password" required>
              </div>
              <div class="mb-3">
                <label class="form-label" for="new_password">New password</label>
                <input class="form-control" id="new_password" name="new_password" type="password" data-password-check required>
              </div>
              <div class="mb-3">
                <label class="form-label" for="confirm_password">Confirm new password</label>
                <input class="form-control" id="confirm_password" name="confirm_password" type="password" required>
              </div>
              <button class="btn btn-kf" type="submit">Save new password</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php
$pageScripts = ['js/password.js'];
require __DIR__ . '/includes/footer.php';
?>
