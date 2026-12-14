<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

require_auth();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('warning', 'Invalid employee ID.');
    header('Location: employees.php');
    exit;
}

$db = get_db();
$stmt = $db->prepare(
    'SELECT e.*, u.full_name AS creator_name
     FROM employees e
     LEFT JOIN users u ON u.id = e.created_by
     WHERE e.id = ?
     LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    set_flash('warning', 'Employee record not found.');
    header('Location: employees.php');
    exit;
}

$photoUrl = employee_photo_url($employee['photo']);
$pageTitle = $employee['full_name'];
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="employees.php" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left me-1"></i> Back to Directory
        </a>
        <div class="d-flex gap-2">
          <a href="employee_edit.php?id=<?= (int) $employee['id'] ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Edit
          </a>
          <form method="post" action="employee_delete.php" onsubmit="return confirm('Delete this employee permanently?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">
              <i class="bi bi-trash me-1"></i> Delete
            </button>
          </form>
        </div>
      </div>

      <div class="ems-card p-4 p-md-5">
        <div class="d-flex flex-column flex-sm-row align-items-center gap-4 pb-4 border-bottom">
          <?php if ($photoUrl !== null): ?>
            <img src="<?= e($photoUrl) ?>" alt="<?= e($employee['full_name']) ?>" class="ems-avatar-lg">
          <?php else: ?>
            <div class="ems-avatar-lg-fallback"><?= e(employee_initials($employee['full_name'])) ?></div>
          <?php endif; ?>

          <div class="text-center text-sm-start">
            <div class="d-flex flex-wrap justify-content-center justify-content-sm-start align-items-center gap-2 mb-1">
              <h1 class="h3 fw-bold mb-0"><?= e($employee['full_name']) ?></h1>
              <span class="badge rounded-pill <?= e(status_badge_class($employee['status'])) ?>">
                <?= e($employee['status']) ?>
              </span>
            </div>
            <div class="text-muted mb-2"><?= e($employee['designation']) ?> &bull; <?= e($employee['department']) ?></div>
            <span class="badge text-bg-light border">Code: <?= e($employee['employee_code']) ?></span>
          </div>
        </div>

        <div class="row g-4 pt-4">
          <div class="col-sm-6">
            <div class="text-muted small">Email Address</div>
            <div class="fw-semibold"><?= e($employee['email']) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Phone Number</div>
            <div class="fw-semibold"><?= e($employee['phone']) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Department</div>
            <div class="fw-semibold"><?= e($employee['department']) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Designation</div>
            <div class="fw-semibold"><?= e($employee['designation']) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Salary</div>
            <div class="fw-semibold">$<?= number_format((float) $employee['salary'], 2) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Hire Date</div>
            <div class="fw-semibold"><?= e($employee['hire_date']) ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Created By</div>
            <div class="fw-semibold"><?= e($employee['creator_name'] ?? 'System') ?></div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted small">Last Updated</div>
            <div class="fw-semibold"><?= e($employee['updated_at']) ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
