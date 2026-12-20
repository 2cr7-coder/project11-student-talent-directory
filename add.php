<?php
/**
 * @file add.php
 * @author Ismail Walid
 * @part Creates a new student record.
 *
 * add.php - create a new student (the "C" of CRUD)
 * ---------------------------------------------------------------------------
 * GET  : shows an empty form
 * POST : validates, INSERTs the student, saves the skill and club links, then
 *        redirects to the new profile. Redirecting after a successful POST
 *        means refreshing the page cannot create the student twice.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$pdo        = db();
$errors     = [];
$allSkills  = all_skills();
$allClubs   = all_clubs();

// Defaults for an empty form.
$values = [
    'full_name'     => '',
    'email'         => '',
    'class_name'    => '',
    'talent_title'  => '',
    'talent_status' => 'Pending',
    'gpa'           => '',
    'status'        => 'Active',
    'bio'           => '',
    'skills'        => [],
    'clubs'         => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $result = validate_student($_POST);
    $values = $result['values'];
    $errors = $result['errors'];

    if (!$errors) {
        try {
            // A transaction: the student row and its links are saved together,
            // or not at all.
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO students (full_name, email, class_name, talent_title, talent_status, gpa, status, bio)
                 VALUES (:full_name, :email, :class_name, :talent_title, :talent_status, :gpa, :status, :bio)'
            );

            $stmt->execute([
                ':full_name'     => $values['full_name'],
                ':email'         => $values['email'],
                ':class_name'    => $values['class_name'],
                ':talent_title'  => $values['talent_title'],
                ':talent_status' => $values['talent_status'],
                ':gpa'           => number_format((float) $values['gpa'], 2, '.', ''),
                ':status'        => $values['status'],
                ':bio'           => $values['bio'] === '' ? null : $values['bio'],
            ]);

            $studentId = (int) $pdo->lastInsertId();

            sync_skills($studentId, $values['skills']);
            sync_clubs($studentId, $values['clubs']);

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            // 23000 = integrity constraint (in practice: the unique email).
            $errors['form'] = $e->getCode() === '23000'
                ? 'That email is already used by another student.'
                : 'The student could not be saved. Please try again.';
        }

        if (!$errors) {
            flash('success', $values['full_name'] . ' was added to the directory.');
            redirect('profile.php?id=' . $studentId);
        }
    }
}

$formAction  = 'add.php';
$submitLabel = 'Add student';
$selectedSkillIds = array_map('intval', $values['skills']);
$selectedClubIds  = array_map('intval', $values['clubs']);

$pageTitle = 'Add student';
$activeNav = 'add';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Add student</li>
    </ol>
</nav>

<h1 class="page-title mb-1">Add a student</h1>
<p class="text-muted">Fill in the profile. Fields marked <span class="req">*</span> are required.</p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/student_form.php'; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
