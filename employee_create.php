<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

require_auth();

$errors = [];
$employee = [
    'employee_code' => '',
    'full_name'     => '',
    'email'         => '',
    'phone'         => '',
    'department'    => '',
    'designation'   => '',
    'salary'        => '',
    'hire_date'     => date('Y-m-d'),
    'status'        => 'Active',
    'photo'         => null,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session form token expired. Please try again.';
    } else {
        $employee = [
            'employee_code' => strtoupper(clean_input($_POST['employee_code'] ?? '')),
            'full_name'     => clean_input($_POST['full_name'] ?? ''),
            'email'         => strtolower(clean_input($_POST['email'] ?? '')),
            'phone'         => clean_input($_POST['phone'] ?? ''),
            'department'    => clean_input($_POST['department'] ?? ''),
            'designation'   => clean_input($_POST['designation'] ?? ''),
            'salary'        => clean_input($_POST['salary'] ?? ''),
            'hire_date'     => clean_input($_POST['hire_date'] ?? ''),
            'status'        => clean_input($_POST['status'] ?? 'Active'),
            'photo'         => null,
        ];

        $errors = validate_employee_input($employee);
        $db = get_db();

        // Check unique employee_code and email
        if (empty($errors['employee_code'])) {
            $stmt = $db->prepare('SELECT id FROM employees WHERE employee_code = ? LIMIT 1');
            $stmt->bind_param('s', $employee['employee_code']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['employee_code'] = 'This employee code is already in use.';
            }
            $stmt->close();
        }

        if (empty($errors['email'])) {
            $stmt = $db->prepare('SELECT id FROM employees WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $employee['email']);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['email'] = 'An employee with this email already exists.';
            }
            $stmt->close();
        }

        $uploadedFilename = null;
        if (empty($errors)) {
            $upload = handle_employee_image_upload($_FILES['photo'] ?? []);
            if (!$upload['ok']) {
                $errors['photo'] = $upload['error'];
            } else {
                $uploadedFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            try {
                $salaryFloat = (float) $employee['salary'];
                $createdBy = (int) $_SESSION['user_id'];

                $stmt = $db->prepare(
                    'INSERT INTO employees
                        (employee_code, full_name, email, phone, department, designation, salary, hire_date, status, photo, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'ssssssdsssi',
                    $employee['employee_code'],
                    $employee['full_name'],
                    $employee['email'],
                    $employee['phone'],
                    $employee['department'],
                    $employee['designation'],
                    $salaryFloat,
                    $employee['hire_date'],
                    $employee['status'],
                    $uploadedFilename,
                    $createdBy
                );
                $stmt->execute();
                $stmt->close();

                set_flash('success', 'Employee "' . $employee['full_name'] . '" added successfully.');
                header('Location: employees.php');
                exit;
            } catch (Throwable $e) {
                delete_employee_image($uploadedFilename);
                $errors['general'] = 'Could not save employee record. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Employee';
$formAction = 'employee_create.php';
$submitLabel = 'Save Employee';
$isEdit = false;

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h1 class="h3 fw-bold mb-1">Add New Employee</h1>
          <p class="text-muted small mb-0">Fill in the employee profile and optionally upload a photo.</p>
        </div>
        <a href="employees.php" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left me-1"></i> Back to List
        </a>
      </div>

      <div class="ems-card p-4">
        <?php require __DIR__ . '/includes/employee_form.php'; ?>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
