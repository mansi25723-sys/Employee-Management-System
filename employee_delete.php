<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: employees.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Invalid or expired request token.');
    header('Location: employees.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('warning', 'Invalid employee ID.');
    header('Location: employees.php');
    exit;
}

$db = get_db();

$stmt = $db->prepare('SELECT full_name, photo FROM employees WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$employee = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$employee) {
    set_flash('warning', 'Employee record not found.');
    header('Location: employees.php');
    exit;
}

$deleteStmt = $db->prepare('DELETE FROM employees WHERE id = ? LIMIT 1');
$deleteStmt->bind_param('i', $id);
$deleteStmt->execute();
$deleteStmt->close();

delete_employee_image($employee['photo']);

set_flash('success', 'Employee "' . $employee['full_name'] . '" deleted successfully.');
header('Location: employees.php');
exit;
