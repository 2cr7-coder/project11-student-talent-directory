<?php
/**
 * @file edit.php
 * @author Ismail Walid
 * @part Updates an existing student record.
 *
 * edit.php - update an existing student (the "U" of CRUD)
 * ---------------------------------------------------------------------------
 * GET  edit.php?id=4 : loads the row, pre-ticks the skills and clubs, shows the form
 * POST              : validates, UPDATEs the row, replaces the skill/club links
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$pdo = db();
$id  = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);

$student = $id > 0 ? find_student($id) : null;

if (!$student) {
    http_response_code(404);
    flash('error', 'That student does not exist.');
    redirect('index.php');
}

$allSkills = all_skills();
$allClubs  = all_clubs();
$errors    = [];

// Start from the database row, then overwrite with whatever was submitted.
$values = [
    'full_name'     => $student['full_name'],
    'email'         => $student['email'],
    'class_name'    => $student['class_name'],
    'talent_title'  => $student['talent_title'],
    'talent_status' => $student['talent_status'],
    'gpa'           => $student['gpa'],
    'status'        => $student['status'],
    'bio'           => (string) $student['bio'],
    'skills'        => skill_ids_of($id),
    'clubs'         => club_ids_of($id),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $result = validate_student($_POST, $id);
    $values = $result['values'];
    $errors = $result['errors'];

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'UPDATE students
                    SET full_name = :full_name,
                        email = :email,
                        class_name = :class_name,
                        talent_title = :talent_title,
                        talent_status = :talent_status,
                        gpa = :gpa,
                        status = :status,
                        bio = :bio
                  WHERE id = :id'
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
                ':id'            => $id,
            ]);

            sync_skills($id, $values['skills']);
            sync_clubs($id, $values['clubs']);

            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['form'] = $e->getCode() === '23000'
                ? 'That email is already used by another student.'
                : 'The changes could not be saved. Please try again.';
        }

        if (!$errors) {
            flash('success', $values['full_name'] . '\'s profile was updated.');
            redirect('profile.php?id=' . $id);
        }
    }
}

$formAction  = 'edit.php?id=' . $id;
$submitLabel = 'Save changes';
$selectedSkillIds = array_map('intval', $values['skills']);
$selectedClubIds  = array_map('intval', $values['clubs']);

$pageTitle = 'Edit ' . $student['full_name'];
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="profile.php?id=<?= $id ?>"><?= e($student['full_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
</nav>

<h1 class="page-title mb-1">Edit <?= e($student['full_name']) ?></h1>
<p class="text-muted">Update the profile, then press <strong>Save changes</strong>.</p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-danger" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/student_form.php'; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
