<?php
require __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('change-password.php');
}

$pending = $_SESSION['password_reset_pending'] ?? null;
$verified = $_SESSION['password_reset_verified'] ?? null;

if (is_array($pending) && time() - (int) ($pending['started'] ?? 0) > OTP_TTL_SECONDS) {
    unset($_SESSION['password_reset_pending'], $_SESSION['demo_reset_code']);
    $pending = null;
    flash('warning', 'Your reset code expired. Request a new one to continue.');
}
if (is_array($verified) && time() > (int) ($verified['expires'] ?? 0)) {
    unset($_SESSION['password_reset_verified']);
    $verified = null;
    flash('warning', 'Your password reset expired. Request a new code to continue.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel') {
        unset(
            $_SESSION['password_reset_pending'],
            $_SESSION['password_reset_verified'],
            $_SESSION['demo_reset_code']
        );
        redirect('reset-password.php');
    }

    if ($action === 'request') {
        unset(
            $_SESSION['password_reset_pending'],
            $_SESSION['password_reset_verified'],
            $_SESSION['demo_reset_code']
        );

        $username = isset($_POST['username']) && is_string($_POST['username'])
            ? trim($_POST['username'])
            : '';
        $channel = isset($_POST['channel']) && is_string($_POST['channel'])
            ? $_POST['channel']
            : '';
        $account = $username !== '' ? find_account($username) : null;

        if (!$account || !in_array($channel, ['email', 'phone'], true)) {
            flash('danger', 'We could not start the reset. Check your username and selected contact method.');
            redirect('reset-password.php');
        }

        $destination = (string) $account[$channel];
        if ($destination === '') {
            flash('danger', 'That contact method is not available for this account. Choose the other option.');
            redirect('reset-password.php');
        }
        if (OTP_DELIVERY !== 'demo') {
            flash('danger', 'Password-reset delivery is not configured. Set up an email or SMS provider first.');
            redirect('reset-password.php');
        }

        $code = send_login_code($account['role'], (int) $account['id'], $channel, $destination);
        $_SESSION['password_reset_pending'] = [
            'id' => (int) $account['id'],
            'role' => $account['role'],
            'username' => $account['username'],
            'channel' => $channel,
            'masked_destination' => $channel === 'email'
                ? mask_email($destination)
                : mask_phone($destination),
            'started' => time(),
        ];
        if ($code !== null) {
            $_SESSION['demo_reset_code'] = $code;
        }
        flash('success', 'A verification code was sent to '
            . $_SESSION['password_reset_pending']['masked_destination'] . '.');
        redirect('reset-password.php');
    }

    if ($action === 'verify') {
        $pending = $_SESSION['password_reset_pending'] ?? null;
        $code = isset($_POST['code']) && is_string($_POST['code']) ? trim($_POST['code']) : '';
        if (!is_array($pending) || !isset(ROLE_TABLES[$pending['role']])) {
            unset($_SESSION['password_reset_pending'], $_SESSION['demo_reset_code']);
            flash('danger', 'Request a password-reset code first.');
            redirect('reset-password.php');
        }
        if (!preg_match('/^[0-9]{6}$/', $code)) {
            flash('danger', 'Enter the six-digit verification code.');
            redirect('reset-password.php');
        }

        $result = check_login_code($pending['role'], (int) $pending['id'], $code);
        if ($result === 'ok') {
            session_regenerate_id(true);
            unset($_SESSION['password_reset_pending'], $_SESSION['demo_reset_code']);
            $_SESSION['password_reset_verified'] = [
                'id' => (int) $pending['id'],
                'role' => $pending['role'],
                'expires' => time() + OTP_TTL_SECONDS,
            ];
            redirect('reset-password.php');
        }

        $messages = [
            'wrong' => 'That code is not correct.',
            'expired' => 'That code expired. Cancel and request a new one.',
            'locked' => 'Too many wrong attempts. Cancel and request a new code.',
            'none' => 'Request a password-reset code first.',
        ];
        flash('danger', $messages[$result] ?? 'The code could not be checked.');
        redirect('reset-password.php');
    }

    if ($action === 'save') {
        $verified = $_SESSION['password_reset_verified'] ?? null;
        if (!is_array($verified) || !isset(ROLE_TABLES[$verified['role']])) {
            unset($_SESSION['password_reset_verified']);
            flash('danger', 'Verify your contact before choosing a new password.');
            redirect('reset-password.php');
        }

        $src = ROLE_TABLES[$verified['role']];
        $stmt = db()->prepare(
            'SELECT full_name, username, email FROM ' . $src['table'] . ' WHERE ' . $src['id'] . ' = ?'
        );
        $stmt->execute([(int) $verified['id']]);
        $account = $stmt->fetch();
        if (!$account) {
            unset($_SESSION['password_reset_verified']);
            flash('danger', 'That account is no longer available. Start the reset again.');
            redirect('reset-password.php');
        }

        $password = isset($_POST['new_password']) && is_string($_POST['new_password'])
            ? $_POST['new_password']
            : '';
        $confirmation = isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
            ? $_POST['confirm_password']
            : '';
        $problems = password_problems($password, [
            $account['full_name'],
            $account['username'],
            $account['email'],
        ]);

        if ($password !== $confirmation) {
            flash('danger', 'The new passwords do not match.');
            redirect('reset-password.php');
        }
        if ($problems) {
            flash('danger', 'Choose a stronger password. ' . implode(' ', $problems));
            redirect('reset-password.php');
        }

        db()->prepare(
            'UPDATE ' . $src['table'] . ' SET password_hash = ?, must_change_password = 0 WHERE ' . $src['id'] . ' = ?'
        )->execute([password_hash($password, PASSWORD_DEFAULT), (int) $verified['id']]);

        unset(
            $_SESSION['password_reset_pending'],
            $_SESSION['password_reset_verified'],
            $_SESSION['demo_reset_code']
        );
        flash('success', 'Your password was reset. Sign in with your new password.');
        redirect('login.php');
    }

    http_response_code(400);
    die('<p>Invalid password-reset action. <a href="reset-password.php">Start again</a></p>');
}

$pending = $_SESSION['password_reset_pending'] ?? null;
$verified = $_SESSION['password_reset_verified'] ?? null;
$pageTitle = 'Katara Flow - Reset password';
$bodyClass = 'auth-page';
$showHeader = false;
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout">
  <section class="auth-card">
    <div class="auth-brand">
      <img src="img/katara_flow_name_white.png" alt="Katara Flow">
    </div>

    <h1>Reset your password</h1>
    <p class="auth-description">Verify your registered email or phone to choose a new password.</p>

    <?php render_flashes(); ?>

    <?php if (is_array($verified)): ?>
      <form action="reset-password.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save">
        <div class="mb-3">
          <label class="form-label" for="new_password">New password</label>
          <input class="form-control" id="new_password" name="new_password" type="password" autocomplete="new-password" data-password-check required>
        </div>
        <div class="mb-3">
          <label class="form-label" for="confirm_password">Confirm new password</label>
          <input class="form-control" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn-kf w-100" type="submit">Save new password</button>
      </form>
      <form action="reset-password.php" method="post" class="mt-3">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="cancel">
        <button class="btn btn-link w-100" type="submit">Cancel</button>
      </form>
    <?php elseif (is_array($pending)): ?>
      <p class="text-center">Enter the six-digit code sent to <?php echo e($pending['masked_destination']); ?>.</p>
      <?php if (!empty($_SESSION['demo_reset_code'])): ?>
        <div class="alert alert-info">
          <strong>Demo mode:</strong> your verification code is
          <strong class="fs-5"><?php echo e($_SESSION['demo_reset_code']); ?></strong>
        </div>
      <?php endif; ?>
      <form action="reset-password.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="verify">
        <div class="mb-3">
          <label class="form-label" for="code">Verification code</label>
          <input class="form-control" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
        </div>
        <button class="btn btn-kf w-100" type="submit">Verify code</button>
      </form>
      <form action="reset-password.php" method="post" class="mt-3">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="cancel">
        <button class="btn btn-link w-100" type="submit">Cancel and start over</button>
      </form>
    <?php else: ?>
      <form action="reset-password.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="request">
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control" id="username" name="username" type="text" autocomplete="username" required>
        </div>
        <fieldset class="mb-3">
          <legend class="form-label">Send code to</legend>
          <div class="form-check">
            <input class="form-check-input" id="channel-email" name="channel" type="radio" value="email" checked required>
            <label class="form-check-label" for="channel-email">Registered email</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" id="channel-phone" name="channel" type="radio" value="phone">
            <label class="form-check-label" for="channel-phone">Registered phone</label>
          </div>
        </fieldset>
        <button class="btn btn-kf w-100" type="submit">Send verification code</button>
      </form>
    <?php endif; ?>

    <p class="auth-footer"><a href="login.php">Back to sign in</a></p>
  </section>
</main>
<?php
$pageScripts = ['js/password.js'];
require __DIR__ . '/includes/footer.php';
?>
