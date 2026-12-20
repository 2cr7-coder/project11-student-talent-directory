<?php
/**
 * @file skills.php
 * @author Ismail Walid
 * @part Manages the master list of skills.
 *
 * skills.php - manage the master list of skills
 * ---------------------------------------------------------------------------
 * The directory needs a controlled vocabulary: the add/edit student form shows
 * these as checkboxes, so a new skill only has to be created once here.
 *
 * POST action=add    : create a skill
 * POST action=delete : remove a skill that no student uses yet
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$pdo    = db();
$errors = [];
$newSkill = ['name' => '', 'category' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = post('action');

    // ---------- add ----------
    if ($action === 'add') {
        $newSkill = [
            'name'     => post('name'),
            'category' => post('category', 'General'),
        ];

        if ($newSkill['name'] === '') {
            $errors['name'] = 'Give the skill a name.';
        } elseif (mb_strlen($newSkill['name']) > 80) {
            $errors['name'] = 'Keep the skill name under 80 characters.';
        }

        if ($newSkill['category'] === '') {
            $newSkill['category'] = 'General';
        } elseif (mb_strlen($newSkill['category']) > 40) {
            $errors['category'] = 'Keep the category under 40 characters.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO skills (name, category) VALUES (:name, :category)');
                $stmt->execute([':name' => $newSkill['name'], ':category' => $newSkill['category']]);

                flash('success', '"' . $newSkill['name'] . '" was added to the skill list.');
                redirect('skills.php');
            } catch (PDOException $e) {
                $errors['name'] = $e->getCode() === '23000'
                    ? 'That skill already exists.'
                    : 'The skill could not be saved.';
            }
        }
    }

    // ---------- delete ----------
    if ($action === 'delete') {
        $skillId = (int) post('id');
        $used    = $skillId > 0 ? students_with_skill($skillId) : 0;

        if ($used > 0) {
            // Refusing is safer than silently stripping the tag from students.
            flash('error', 'That skill is still used by ' . $used . ' student' . ($used === 1 ? '' : 's') . ', so it was not deleted.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM skills WHERE id = :id');
            $stmt->execute([':id' => $skillId]);

            flash('success', $stmt->rowCount() ? 'Skill deleted.' : 'That skill was already gone.');
        }

        redirect('skills.php');
    }
}

// Skills with a usage counter, so the admin can see what is safe to delete.
$skills = $pdo->query(
    'SELECT sk.id, sk.name, sk.category, COUNT(ss.student_id) AS used_by
       FROM skills sk
       LEFT JOIN student_skills ss ON ss.skill_id = sk.id
      GROUP BY sk.id, sk.name, sk.category
      ORDER BY sk.name'
)->fetchAll();

$pageTitle = 'Skills';
$activeNav = 'skills';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Skills</li>
    </ol>
</nav>

<h1 class="page-title mb-1">Skills</h1>
<p class="text-muted">The skill list used by the student forms. A skill in use cannot be deleted.</p>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">All skills</h2>
                <span class="badge rounded-pill text-bg-light"><?= count($skills) ?> total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Every skill and how many students use it</caption>
                    <thead>
                        <tr>
                            <th scope="col">Skill</th>
                            <th scope="col">Category</th>
                            <th scope="col" class="text-center">Students</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($skills as $skill): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($skill['name']) ?></td>
                            <td><span class="badge rounded-pill skill-badge"><?= e($skill['category']) ?></span></td>
                            <td class="text-center"><?= (int) $skill['used_by'] ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        <?= (int) $skill['used_by'] > 0 ? 'disabled title="Still used by students"' : '' ?>
                                        data-bs-toggle="modal" data-bs-target="#entityDeleteModal"
                                        data-entity-id="<?= (int) $skill['id'] ?>"
                                        data-entity-name="<?= e($skill['name']) ?>">
                                    <?= icon('trash') ?><span class="visually-hidden">Delete <?= e($skill['name']) ?></span>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Add a skill</h2>
            </div>
            <div class="card-body">
                <form method="post" action="skills.php" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label for="name" class="form-label">Skill name <span class="req">*</span></label>
                        <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                               id="name" name="name" value="<?= e($newSkill['name']) ?>" maxlength="80" required>
                        <div class="invalid-feedback"><?= e($errors['name'] ?? 'Enter a skill name.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <input type="text" class="form-control<?= isset($errors['category']) ? ' is-invalid' : '' ?>"
                               id="category" name="category" value="<?= e($newSkill['category']) ?>"
                               maxlength="40" placeholder="Arts, Sport, Technology...">
                        <div class="invalid-feedback"><?= e($errors['category'] ?? 'Keep the category short.') ?></div>
                    </div>

                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                        <?= icon('plus') ?> Add skill
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Generic confirmation modal used by skills and clubs -->
<div class="modal fade" id="entityDeleteModal" tabindex="-1" aria-labelledby="entityDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="entityDeleteLabel">Delete</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Delete <strong id="entityDeleteName">this item</strong>? This cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="post" action="skills.php" id="entityDeleteForm" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="entityDeleteId" value="">
                    <button type="submit" class="btn btn-danger">Yes, delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
