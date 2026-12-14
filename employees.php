<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

require_auth();

$db = get_db();

// Filters & pagination
$search = clean_input($_GET['q'] ?? '');
$departmentFilter = clean_input($_GET['department'] ?? '');
$statusFilter = clean_input($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

// Summary statistics across all employees
$statsResult = $db->query(
    'SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = "Active" THEN 1 ELSE 0 END) AS active_count,
        SUM(CASE WHEN status = "On Leave" THEN 1 ELSE 0 END) AS leave_count,
        COUNT(DISTINCT department) AS dept_count
     FROM employees'
);
$stats = $statsResult->fetch_assoc() ?: [
    'total'        => 0,
    'active_count' => 0,
    'leave_count'  => 0,
    'dept_count'   => 0,
];

// Build filtered WHERE clause using prepared statement parameters
$conditions = [];
$types = '';
$params = [];

if ($search !== '') {
    $conditions[] = '(full_name LIKE ? OR employee_code LIKE ? OR email LIKE ? OR phone LIKE ? OR designation LIKE ?)';
    $like = '%' . $search . '%';
    $types .= 'sssss';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($departmentFilter !== '' && in_array($departmentFilter, ALLOWED_DEPARTMENTS, true)) {
    $conditions[] = 'department = ?';
    $types .= 's';
    $params[] = $departmentFilter;
}

if ($statusFilter !== '' && in_array($statusFilter, ALLOWED_STATUSES, true)) {
    $conditions[] = 'status = ?';
    $types .= 's';
    $params[] = $statusFilter;
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

// Total matching records for pagination
$countSql = "SELECT COUNT(*) AS cnt FROM employees $whereSql";
$countStmt = $db->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalMatching = (int) ($countStmt->get_result()->fetch_assoc()['cnt'] ?? 0);
$countStmt->close();

$totalPages = max(1, (int) ceil($totalMatching / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// Fetch paginated employees
$listSql = "SELECT id, employee_code, full_name, email, phone, department, designation, salary, hire_date, status, photo
            FROM employees
            $whereSql
            ORDER BY id DESC
            LIMIT ? OFFSET ?";
$listStmt = $db->prepare($listSql);
$listTypes = $types . 'ii';
$listParams = [...$params, $perPage, $offset];
$listStmt->bind_param($listTypes, ...$listParams);
$listStmt->execute();
$employees = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$listStmt->close();

$pageTitle = 'Employees';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
      <h1 class="h3 fw-bold mb-1">Employee Directory</h1>
      <p class="text-muted small mb-0">
        Manage employee records, departments, salaries, and profile photos.
      </p>
    </div>
    <a href="employee_create.php" class="btn btn-primary fw-semibold">
      <i class="bi bi-plus-lg me-1"></i> Add New Employee
    </a>
  </div>

  <!-- Summary Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="ems-stat-card p-3 h-100 d-flex align-items-center gap-3">
        <div class="ems-stat-icon bg-primary bg-opacity-10 text-primary">
          <i class="bi bi-people"></i>
        </div>
        <div>
          <div class="text-muted small">Total Employees</div>
          <div class="fs-4 fw-bold"><?= (int) $stats['total'] ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ems-stat-card p-3 h-100 d-flex align-items-center gap-3">
        <div class="ems-stat-icon bg-success bg-opacity-10 text-success">
          <i class="bi bi-person-check"></i>
        </div>
        <div>
          <div class="text-muted small">Active</div>
          <div class="fs-4 fw-bold"><?= (int) ($stats['active_count'] ?? 0) ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ems-stat-card p-3 h-100 d-flex align-items-center gap-3">
        <div class="ems-stat-icon bg-warning bg-opacity-10 text-warning">
          <i class="bi bi-calendar2-week"></i>
        </div>
        <div>
          <div class="text-muted small">On Leave</div>
          <div class="fs-4 fw-bold"><?= (int) ($stats['leave_count'] ?? 0) ?></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="ems-stat-card p-3 h-100 d-flex align-items-center gap-3">
        <div class="ems-stat-icon bg-info bg-opacity-10 text-info">
          <i class="bi bi-building"></i>
        </div>
        <div>
          <div class="text-muted small">Departments</div>
          <div class="fs-4 fw-bold"><?= (int) ($stats['dept_count'] ?? 0) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Search & Filters -->
  <div class="ems-card p-3 mb-4">
    <form method="get" action="employees.php" class="row g-2 align-items-end">
      <div class="col-12 col-md-5">
        <label for="q" class="form-label small fw-semibold mb-1">Search</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
          <input
            type="text"
            class="form-control"
            id="q"
            name="q"
            value="<?= e($search) ?>"
            placeholder="Name, code, email, phone, or role..."
          >
        </div>
      </div>
      <div class="col-6 col-md-3">
        <label for="department" class="form-label small fw-semibold mb-1">Department</label>
        <select class="form-select" id="department" name="department">
          <option value="">All Departments</option>
          <?php foreach (ALLOWED_DEPARTMENTS as $dept): ?>
            <option value="<?= e($dept) ?>" <?= $departmentFilter === $dept ? 'selected' : '' ?>>
              <?= e($dept) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="status" class="form-label small fw-semibold mb-1">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="">All Statuses</option>
          <?php foreach (ALLOWED_STATUSES as $st): ?>
            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
              <?= e($st) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary w-100">Filter</button>
        <?php if ($search !== '' || $departmentFilter !== '' || $statusFilter !== ''): ?>
          <a href="employees.php" class="btn btn-outline-secondary" title="Clear filters">
            <i class="bi bi-x-lg"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Employee Table -->
  <div class="ems-card overflow-hidden">
    <?php if (empty($employees)): ?>
      <div class="text-center py-5 px-3">
        <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
        <h2 class="h5 fw-semibold">No employee records found</h2>
        <p class="text-muted small mb-3">
          <?= ($search !== '' || $departmentFilter !== '' || $statusFilter !== '')
              ? 'Try adjusting your search or filter criteria.'
              : 'Get started by adding your first employee record.' ?>
        </p>
        <a href="employee_create.php" class="btn btn-primary btn-sm">
          <i class="bi bi-person-plus me-1"></i> Add Employee
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead>
            <tr>
              <th class="ps-4">Employee</th>
              <th>Code</th>
              <th>Department &amp; Role</th>
              <th>Phone</th>
              <th>Salary</th>
              <th>Hire Date</th>
              <th>Status</th>
              <th class="text-end pe-4">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($employees as $emp): ?>
              <?php $photoUrl = employee_photo_url($emp['photo']); ?>
              <tr>
                <td class="ps-4">
                  <div class="d-flex align-items-center gap-3">
                    <?php if ($photoUrl !== null): ?>
                      <img src="<?= e($photoUrl) ?>" alt="<?= e($emp['full_name']) ?>" class="ems-avatar">
                    <?php else: ?>
                      <div class="ems-avatar-fallback"><?= e(employee_initials($emp['full_name'])) ?></div>
                    <?php endif; ?>
                    <div>
                      <div class="fw-semibold"><?= e($emp['full_name']) ?></div>
                      <div class="text-muted small"><?= e($emp['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><span class="badge text-bg-light border"><?= e($emp['employee_code']) ?></span></td>
                <td>
                  <div class="fw-medium"><?= e($emp['department']) ?></div>
                  <div class="text-muted small"><?= e($emp['designation']) ?></div>
                </td>
                <td class="small"><?= e($emp['phone']) ?></td>
                <td class="fw-medium">$<?= number_format((float) $emp['salary'], 2) ?></td>
                <td class="small text-muted"><?= e($emp['hire_date']) ?></td>
                <td>
                  <span class="badge rounded-pill <?= e(status_badge_class($emp['status'])) ?>">
                    <?= e($emp['status']) ?>
                  </span>
                </td>
                <td class="text-end pe-4">
                  <div class="btn-group btn-group-sm" role="group">
                    <a href="employee_view.php?id=<?= (int) $emp['id'] ?>" class="btn btn-outline-secondary" title="View">
                      <i class="bi bi-eye"></i>
                    </a>
                    <a href="employee_edit.php?id=<?= (int) $emp['id'] ?>" class="btn btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>
                    <button
                      type="button"
                      class="btn btn-outline-danger"
                      title="Delete"
                      data-bs-toggle="modal"
                      data-bs-target="#deleteEmployeeModal"
                      data-employee-id="<?= (int) $emp['id'] ?>"
                      data-employee-name="<?= e($emp['full_name']) ?>"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light bg-opacity-50">
          <div class="small text-muted">
            Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalMatching) ?> of <?= $totalMatching ?> employees
          </div>
          <nav aria-label="Employee pagination">
            <ul class="pagination pagination-sm mb-0">
              <?php
              $baseQuery = [
                  'q'          => $search,
                  'department' => $departmentFilter,
                  'status'     => $statusFilter,
              ];
              ?>
              <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="employees.php?<?= e(http_build_query([...$baseQuery, 'page' => $page - 1])) ?>">Prev</a>
              </li>
              <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                  <a class="page-link" href="employees.php?<?= e(http_build_query([...$baseQuery, 'page' => $p])) ?>"><?= $p ?></a>
                </li>
              <?php endfor; ?>
              <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                <a class="page-link" href="employees.php?<?= e(http_build_query([...$baseQuery, 'page' => $page + 1])) ?>">Next</a>
              </li>
            </ul>
          </nav>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteEmployeeModal" tabindex="-1" aria-labelledby="deleteEmployeeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="employee_delete.php" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="deleteEmployeeModalLabel">Delete Employee</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" id="deleteEmployeeId" value="">
        <p class="mb-0">
          Are you sure you want to delete <strong id="deleteEmployeeName">this employee</strong>?
          This will permanently remove the database record and any uploaded profile photo.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-danger">
          <i class="bi bi-trash me-1"></i> Delete Employee
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('deleteEmployeeModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', (event) => {
    const button = event.relatedTarget;
    document.getElementById('deleteEmployeeId').value = button.getAttribute('data-employee-id') || '';
    document.getElementById('deleteEmployeeName').textContent = button.getAttribute('data-employee-name') || 'this employee';
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
