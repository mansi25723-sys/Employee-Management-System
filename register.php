<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

get_db();
redirect_if_authenticated();

$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session form token expired. Please try again.';
    } else {
        $input = [
            'full_name'        => clean_input($_POST['full_name'] ?? ''),
            'email'            => strtolower(clean_input($_POST['email'] ?? '')),
            'password'         => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
        ];

        $old['full_name'] = $input['full_name'];
        $old['email'] = $input['email'];

        $errors = validate_registration_input($input);

        if (empty($errors)) {
            $db = get_db();

            // Check for duplicate email
            $checkStmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->bind_param('s', $input['email']);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                $errors['email'] = 'An account with this email already exists.';
            }
            $checkStmt->close();

            if (empty($errors)) {
                $passwordHash = password_hash($input['password'], PASSWORD_DEFAULT);
                $insertStmt = $db->prepare(
                    'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)'
                );
                $insertStmt->bind_param('sss', $input['full_name'], $input['email'], $passwordHash);
                $insertStmt->execute();
                $insertStmt->close();

                set_app_cookie(LAST_EMAIL_COOKIE_NAME, $input['email'], time() + 30 * 86400, true);
                set_flash('success', 'Registration successful! Please sign in with your new account.');
                header('Location: login.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<main class="ems-auth-wrapper">
  <div class="ems-auth-card">
    <div class="ems-card p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-3" style="width: 56px; height: 56px;">
          <i class="bi bi-person-plus-fill fs-4"></i>
        </div>
        <h1 class="h4 fw-bold mb-1">Create an Account</h1>
        <p class="text-muted small mb-0">Register to manage employee records</p>
      </div>

      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger py-2 small"><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <form method="post" action="register.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="mb-3">
          <label for="full_name" class="form-label fw-semibold small">Full Name</label>
          <input
            type="text"
            class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
            id="full_name"
            name="full_name"
            value="<?= e($old['full_name']) ?>"
            placeholder="e.g. Aarav Sharma"
            required
          >
          <?php if (isset($errors['full_name'])): ?>
            <div class="invalid-feedback"><?= e($errors['full_name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold small">Email Address</label>
          <input
            type="email"
            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            id="email"
            name="email"
            value="<?= e($old['email']) ?>"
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
            placeholder="Minimum 6 characters"
            required
          >
          <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-4">
          <label for="confirm_password" class="form-label fw-semibold small">Confirm Password</label>
          <input
            type="password"
            class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
            id="confirm_password"
            name="confirm_password"
            placeholder="Re-enter your password"
            required
          >
          <?php if (isset($errors['confirm_password'])): ?>
            <div class="invalid-feedback"><?= e($errors['confirm_password']) ?></div>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-check2-circle me-1"></i> Create Account
        </button>
      </form>

      <div class="text-center mt-4 small text-muted">
        Already registered?
        <a href="login.php" class="text-decoration-none fw-semibold">Sign in here</a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
