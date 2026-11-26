<?php
require __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect(home_for_role((string) $_SESSION['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // The account can be in any of the four actor tables.
    $account = find_account($username);

    if ($account && password_verify($password, $account['password_hash'])) {
        unset($account['password_hash']);          // never keep the hash in the session
        if (OTP_ENABLED) {
            // step 2: a verification code sent to the person's email or phone
            $_SESSION['pending'] = ['account' => $account, 'started' => time(), 'sent' => false];
            redirect('verify-login.php');
        }
        complete_login($account);
    }
    flash('danger', 'Wrong username or password.');
    redirect('login.php');
}

$pageTitle  = 'Katara Flow - Login';
$bodyClass  = 'auth-page login-page';
$showHeader = false;
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout">
    <section class="auth-card">
      <div class="auth-brand">
        <img src="img/katara_flow_name_white.png" alt="Katara Flow">
      </div>

      <h1>Welcome back</h1>
      <p class="auth-description">Sign in to report and track drainage issues.</p>

      <?php render_flashes(); ?>

      <form action="login.php" method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control" id="username" name="username" type="text" placeholder="Enter your username" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" placeholder="Enter your password" required>
        </div>

        <button class="btn btn-kf w-100" type="submit">Sign In</button>
      </form>

      <p class="auth-footer small mb-0">
        <strong>Forgot your password?</strong>
        <a href="reset-password.php">Reset it here</a> using a code sent to your registered email or phone.
      </p>

      <p class="auth-footer">
        Don't have an account?
        <a href="register.php">Register as a resident</a>
      </p>
    </section>
  </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
