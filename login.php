<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

get_db();
redirect_if_authenticated();

$errors = [];
$oldEmail = clean_input($_COOKIE[LAST_EMAIL_COOKIE_NAME] ?? '');
$rememberChecked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session form token expired. Please try again.';
    } else {
        $email = strtolower(clean_input($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $rememberChecked = isset($_POST['remember_me']);
        $oldEmail = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if ($password === '') {
            $errors['password'] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $db = get_db();
            $stmt = $db->prepare('SELECT id, full_name, email, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors['general'] = 'Invalid email or password.';
            } else {
                login_user_session($user, false);

                if ($rememberChecked) {
                    enable_remember_me((int) $user['id'], (string) $user['email']);
                } else {
                    clear_remember_me((int) $user['id']);
                    set_app_cookie(LAST_EMAIL_COOKIE_NAME, (string) $user['email'], time() + 30 * 86400, true);
                }

                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                header('Location: employees.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<main class="ems-auth-wrapper">
  <div class="ems-auth-card">
    <div class="ems-card p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-3" style="width: 56px; height: 56px;">
          <i class="bi bi-shield-lock-fill fs-4"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Sign In</h1>
        <p class="text-muted small mb-0">Access your Employee Management dashboard</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger py-2 small"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold small">Email Address</label>
          <input
            type="email"
            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            id="email"
            name="email"
            value="<?= e($oldEmail) ?>"
            placeholder="you@company.com"
            required
          >
          <?php if (isset($errors['email'])): ?>
            <div class="invalid-feedback"><?= e($errors['email']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label fw-semibold small">Password</label>
          <input
            type="password"
            class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
            id="password"
            name="password"
            placeholder="Enter your password"
            required
          >
          <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check">
            <input
              class="form-check-input"
              type="checkbox"
              id="remember_me"
              name="remember_me"
              value="1"
              <?= $rememberChecked ? 'checked' : '' ?>
            >
            <label class="form-check-label small" for="remember_me">
              Remember me (30 days cookie)
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
      </form>

      <div class="text-center mt-4 small text-muted">
        Don&apos;t have an account?
        <a href="register.php" class="text-decoration-none fw-semibold">Register now</a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
