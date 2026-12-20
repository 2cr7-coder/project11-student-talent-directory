<?php
/**
 * @file delete.php
 * @author Ismail Walid
 * @part Deletes a student record (POST only, CSRF checked).
 *
 * delete.php - remove a student (the "D" of CRUD)
 * ---------------------------------------------------------------------------
 * This file only answers POST requests. That matters: a GET request can be
 * triggered by a link, an image tag or a search engine crawler, so deleting
 * through GET would let another page delete records for a signed-in admin.
 * The confirmation modal in index.php / profile.php posts the id here.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // Opened directly in the address bar: nothing to delete.
    http_response_code(405);
    flash('warning', 'Delete requests must come from the confirmation button.');
    redirect('index.php');
}

require_csrf();

$id      = (int) ($_POST['id'] ?? 0);
$student = $id > 0 ? find_student($id) : null;

if (!$student) {
    flash('error', 'That student no longer exists.');
    redirect('index.php');
}

try {
    // The foreign keys in sql/schema.sql are ON DELETE CASCADE, so the rows in
    // student_skills and student_clubs disappear with the student.
    $stmt = db()->prepare('DELETE FROM students WHERE id = :id');
    $stmt->execute([':id' => $id]);

    flash('success', $student['full_name'] . ' was deleted from the directory.');
} catch (PDOException $e) {
    flash('error', 'The student could not be deleted. Please try again.');
}

redirect('index.php');
