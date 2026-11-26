<?php
require __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect(home_for_role((string) $_SESSION['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $fullName = trim($_POST['full-name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $problems = password_problems($password, [$fullName, $username, $email]);

    if ($fullName === '' || $username === '' || $phone === '') {
        flash('danger', 'Please fill in all the fields.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Please enter a valid email address.');
    } elseif ($problems) {
        flash('danger', 'Choose a stronger password. ' . implode(' ', $problems));
    } elseif (username_exists($username)) {
        flash('danger', 'That username is already taken.');
    } else {
        try {
            $stmt = db()->prepare(
                'INSERT INTO resident (full_name, username, email, phone, password_hash)
                 VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$fullName, $username, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Account created. Please sign in.');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {            // duplicate email
                flash('danger', 'That username or email is already registered.');
            } else {
                throw $e;
            }
        }
    }
    redirect('register.php');
}

$pageTitle  = 'Katara Flow - Register';
$bodyClass  = 'auth-page register-page';
$showHeader = false;
require __DIR__ . '/includes/header.php';
?>
<main class="auth-layout">
    <section class="auth-card">
      <div class="auth-brand">
        <img src="img/katara_flow_name_white.png" alt="Katara Flow">
      </div>

      <h1>Create an account</h1>
      <p class="auth-description">Register to report and track drainage issues.</p>

      <?php render_flashes(); ?>

      <form action="register.php" method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
          <label class="form-label" for="full-name">Full name</label>
          <input class="form-control" id="full-name" name="full-name" type="text" placeholder="Enter your full name" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="username">Username</label>
          <input class="form-control" id="username" name="username" type="text" placeholder="Choose a username" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="email">Email address</label>
          <input class="form-control" id="email" name="email" type="email" placeholder="Enter your email" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="phone">Phone number</label>
          <input class="form-control" id="phone" name="phone" type="tel" placeholder="e.g. +254 7XX XXX XXX" required>
        </div>

        <div class="mb-3">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" placeholder="Create a strong password" data-password-check required>
        </div>

        <button class="btn btn-kf w-100" type="submit">Create Account</button>
      </form>

      <p class="auth-footer">
        Already have an account?
        <a href="login.php">Sign in</a>
      </p>
    </section>
  </main>
<?php
$pageScripts = ['js/password.js'];
require __DIR__ . '/includes/footer.php';
?>
