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
$fetchStmt = $db->prepare('SELECT * FROM employees WHERE id = ? LIMIT 1');
$fetchStmt->bind_param('i', $id);
$fetchStmt->execute();
$existing = $fetchStmt->get_result()->fetch_assoc();
$fetchStmt->close();

if (!$existing) {
    set_flash('warning', 'Employee record not found.');
    header('Location: employees.php');
    exit;
}

$errors = [];
$employee = $existing;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Your session form token expired. Please try again.';
    } else {
        $removePhoto = isset($_POST['remove_photo']);
        $employee = [
            'id'            => $id,
            'employee_code' => strtoupper(clean_input($_POST['employee_code'] ?? '')),
            'full_name'     => clean_input($_POST['full_name'] ?? ''),
            'email'         => strtolower(clean_input($_POST['email'] ?? '')),
            'phone'         => clean_input($_POST['phone'] ?? ''),
            'department'    => clean_input($_POST['department'] ?? ''),
            'designation'   => clean_input($_POST['designation'] ?? ''),
            'salary'        => clean_input($_POST['salary'] ?? ''),
            'hire_date'     => clean_input($_POST['hire_date'] ?? ''),
            'status'        => clean_input($_POST['status'] ?? 'Active'),
            'photo'         => $existing['photo'],
        ];

        $errors = validate_employee_input($employee);

        // Unique employee_code check (excluding current employee)
        if (empty($errors['employee_code'])) {
            $stmt = $db->prepare('SELECT id FROM employees WHERE employee_code = ? AND id != ? LIMIT 1');
            $stmt->bind_param('si', $employee['employee_code'], $id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['employee_code'] = 'This employee code is already assigned to another employee.';
            }
            $stmt->close();
        }

        // Unique email check (excluding current employee)
        if (empty($errors['email'])) {
            $stmt = $db->prepare('SELECT id FROM employees WHERE email = ? AND id != ? LIMIT 1');
            $stmt->bind_param('si', $employee['email'], $id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $errors['email'] = 'This email is already assigned to another employee.';
            }
            $stmt->close();
        }

        $newUploadedPhoto = null;
        if (empty($errors)) {
            $upload = handle_employee_image_upload($_FILES['photo'] ?? []);
            if (!$upload['ok']) {
                $errors['photo'] = $upload['error'];
            } else {
                $newUploadedPhoto = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $finalPhoto = $existing['photo'];
            if ($newUploadedPhoto !== null) {
                $finalPhoto = $newUploadedPhoto;
            } elseif ($removePhoto) {
                $finalPhoto = null;
            }

            try {
                $salaryFloat = (float) $employee['salary'];
                $stmt = $db->prepare(
                    'UPDATE employees
                     SET employee_code = ?,
                         full_name = ?,
                         email = ?,
                         phone = ?,
                         department = ?,
                         designation = ?,
                         salary = ?,
                         hire_date = ?,
                         status = ?,
                         photo = ?
                     WHERE id = ?'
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
                    $finalPhoto,
                    $id
                );
                $stmt->execute();
                $stmt->close();

                // Clean up superseded photo from disk
                if (($newUploadedPhoto !== null || $removePhoto) && !empty($existing['photo'])) {
                    delete_employee_image($existing['photo']);
                }

                set_flash('success', 'Employee "' . $employee['full_name'] . '" updated successfully.');
                header('Location: employees.php');
                exit;
            } catch (Throwable $e) {
                if ($newUploadedPhoto !== null) {
                    delete_employee_image($newUploadedPhoto);
                }
                $errors['general'] = 'Failed to update employee record. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Employee';
$formAction = 'employee_edit.php?id=' . (int) $id;
$submitLabel = 'Update Employee';
$isEdit = true;

require_once __DIR__ . '/includes/header.php';
?>

<main class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h1 class="h3 fw-bold mb-1">Edit Employee</h1>
          <p class="text-muted small mb-0">Update details or replace profile photo for <?= e($existing['full_name']) ?>.</p>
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
