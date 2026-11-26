<?php
// Step 2 of sign-in: the person chooses email or phone, receives a code and types it here.
require __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect(home_for_role((string) $_SESSION['role']));
}

$pending = $_SESSION['pending'] ?? null;
if (!$pending || time() - (int) $pending['started'] > 600) {
    unset($_SESSION['pending'], $_SESSION['demo_code']);
    flash('warning', 'Your sign-in expired. Please sign in again.');
    redirect('login.php');
}
$account = $pending['account'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel') {
        unset($_SESSION['pending'], $_SESSION['demo_code']);
        redirect('login.php');
    }

    if ($action === 'send') {
        $channel = $_POST['channel'] ?? '';
        if ($channel === 'email' && $account['email'] !== '') {
            $destination = $account['email'];
        } elseif ($channel === 'phone' && $account['phone'] !== '') {
            $destination = $account['phone'];
        } else {
            flash('danger', 'Please choose where to send the code.');
            redirect('verify-login.php');
        }
        try {
            $code = send_login_code($account['role'], (int) $account['id'], $channel, $destination);
            $_SESSION['pending']['sent'] = true;
            $_SESSION['pending']['channel'] = $channel;
            $_SESSION['pending']['destination'] = $destination;
            if ($code !== null) {
                $_SESSION['demo_code'] = $code;
            }
            flash('success', 'A verification code was sent to '
                . ($channel === 'email' ? mask_email($destination) : mask_phone($destination)) . '.');
        } catch (Throwable $e) {
            flash('danger', 'The code could not be sent. Please try again or choose the other option.');
        }
        redirect('verify-login.php');
    }

    if ($action === 'verify') {
        $result = check_login_code($account['role'], (int) $account['id'], trim($_POST['code'] ?? ''));
        if ($result === 'ok') {
            complete_login($account);
        }
        $messages = [
            'wrong'   => 'That code is not correct.',
            'expired' => 'That code has expired. Please request a new one.',
            'locked'  => 'Too many wrong attempts. Please request a new code.',
            'none'    => 'Please request a code first.',
        ];
        flash('danger', $messages[$result] ?? 'The code could not be checked.');
        redirect('verify-login.php');
    }
}

$sent = !empty($pending['sent']);
$pageTitle  = 'Katara Flow - Verify sign-in';
$bodyClass  = 'auth-page';
$showHeader = false;
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout">
    <section class="auth-card">
      <div class="auth-brand">
        <img src="img/katara_flow_name_white.png" alt="Katara Flow">
      </div>

      <h1>Verify it&rsquo;s you</h1>
      <p class="auth-description">For your safety, we send a one-time code before you can sign in.</p>

      <?php render_flashes(); ?>

      <?php if (!$sent): ?>
      <form action="verify-login.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="send">
        <p class="form-label mb-2">Send the code to:</p>
        <?php if ($account['email'] !== ''): ?>
        <div class="form-check mb-2">
          <input class="form-check-input" type="radio" name="channel" id="ch-email" value="email" checked>
          <label class="form-check-label" for="ch-email">My email (<?php echo e(mask_email($account['email'])); ?>)</label>
        </div>
        <?php endif; ?>
        <?php if ($account['phone'] !== ''): ?>
        <div class="form-check mb-3">
          <input class="form-check-input" type="radio" name="channel" id="ch-phone" value="phone"<?php echo $account['email'] === '' ? ' checked' : ''; ?>>
          <label class="form-check-label" for="ch-phone">My phone (<?php echo e(mask_phone($account['phone'])); ?>)</label>
        </div>
        <?php endif; ?>
        <button class="btn btn-kf w-100" type="submit">Send code</button>
      </form>
      <?php else: ?>
      <?php if (!empty($_SESSION['demo_code'])): ?>
      <div class="alert alert-info">
        <strong>Demo mode:</strong> a live system would send this code by email or SMS.<br>
        Your code: <strong class="fs-5"><?php echo e($_SESSION['demo_code']); ?></strong>
      </div>
      <?php endif; ?>
      <form action="verify-login.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="verify">
        <div class="mb-3">
          <label class="form-label" for="code">6-digit code</label>
          <input class="form-control" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
        </div>
        <button class="btn btn-kf w-100" type="submit">Verify and sign in</button>
      </form>
      <form action="verify-login.php" method="post" class="mt-2">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="send">
        <input type="hidden" name="channel" value="<?php echo e($pending['channel'] ?? 'email'); ?>">
        <button class="btn btn-outline-kf w-100" type="submit">Send a new code</button>
      </form>
      <?php endif; ?>

      <form action="verify-login.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="cancel">
        <p class="auth-footer"><button class="btn btn-link p-0" type="submit">Cancel and go back</button></p>
      </form>
    </section>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
