<?php
/**
 * @file clubs.php
 * @author Ismail Walid
 * @part Manages the master list of clubs.
 *
 * clubs.php - manage the master list of clubs
 * ---------------------------------------------------------------------------
 * Same pattern as skills.php: the student form reads this list, so a club is
 * created once here and then offered as a checkbox everywhere.
 *
 * POST action=add    : create a club
 * POST action=delete : remove a club that has no members yet
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$pdo      = db();
$errors   = [];
$newClub  = ['name' => '', 'description' => '', 'meeting_day' => 'Monday'];
$weekdays = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $action = post('action');

    // ---------- add ----------
    if ($action === 'add') {
        $newClub = [
            'name'        => post('name'),
            'description' => post('description'),
            'meeting_day' => post('meeting_day', 'Monday'),
        ];

        if ($newClub['name'] === '') {
            $errors['name'] = 'Give the club a name.';
        } elseif (mb_strlen($newClub['name']) > 80) {
            $errors['name'] = 'Keep the club name under 80 characters.';
        }

        if (mb_strlen($newClub['description']) > 255) {
            $errors['description'] = 'Keep the description under 255 characters.';
        }

        if (!in_array($newClub['meeting_day'], $weekdays, true)) {
            $errors['meeting_day'] = 'Choose a weekday.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO clubs (name, description, meeting_day) VALUES (:name, :description, :day)'
                );
                $stmt->execute([
                    ':name'        => $newClub['name'],
                    ':description' => $newClub['description'],
                    ':day'         => $newClub['meeting_day'],
                ]);

                flash('success', '"' . $newClub['name'] . '" was added to the club list.');
                redirect('clubs.php');
            } catch (PDOException $e) {
                $errors['name'] = $e->getCode() === '23000'
                    ? 'That club already exists.'
                    : 'The club could not be saved.';
            }
        }
    }

    // ---------- delete ----------
    if ($action === 'delete') {
        $clubId = (int) post('id');
        $members = $clubId > 0 ? students_in_club($clubId) : 0;

        if ($members > 0) {
            flash('error', 'That club still has ' . $members . ' member' . ($members === 1 ? '' : 's') . ', so it was not deleted.');
        } else {
            $stmt = $pdo->prepare('DELETE FROM clubs WHERE id = :id');
            $stmt->execute([':id' => $clubId]);

            flash('success', $stmt->rowCount() ? 'Club deleted.' : 'That club was already gone.');
        }

        redirect('clubs.php');
    }
}

$clubs = $pdo->query(
    'SELECT c.id, c.name, c.description, c.meeting_day, COUNT(sc.student_id) AS members
       FROM clubs c
       LEFT JOIN student_clubs sc ON sc.club_id = c.id
      GROUP BY c.id, c.name, c.description, c.meeting_day
      ORDER BY c.name'
)->fetchAll();

$pageTitle = 'Clubs';
$activeNav = 'clubs';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page">Clubs</li>
    </ol>
</nav>

<h1 class="page-title mb-1">Clubs</h1>
<p class="text-muted">Club memberships shown on every student profile come from this list.</p>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">All clubs</h2>
                <span class="badge rounded-pill text-bg-light"><?= count($clubs) ?> total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Every club, its meeting day and member count</caption>
                    <thead>
                        <tr>
                            <th scope="col">Club</th>
                            <th scope="col">Meets</th>
                            <th scope="col" class="text-center">Members</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($clubs as $club): ?>
                        <tr>
                            <td>
                                <span class="d-block fw-semibold"><?= e($club['name']) ?></span>
                                <small class="text-muted"><?= e($club['description']) ?></small>
                            </td>
                            <td><span class="class-pill"><?= e($club['meeting_day']) ?></span></td>
                            <td class="text-center"><?= (int) $club['members'] ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        <?= (int) $club['members'] > 0 ? 'disabled title="Still has members"' : '' ?>
                                        data-bs-toggle="modal" data-bs-target="#entityDeleteModal"
                                        data-entity-id="<?= (int) $club['id'] ?>"
                                        data-entity-name="<?= e($club['name']) ?>">
                                    <?= icon('trash') ?><span class="visually-hidden">Delete <?= e($club['name']) ?></span>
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
                <h2 class="h6 mb-0">Add a club</h2>
            </div>
            <div class="card-body">
                <form method="post" action="clubs.php" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label for="name" class="form-label">Club name <span class="req">*</span></label>
                        <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                               id="name" name="name" value="<?= e($newClub['name']) ?>" maxlength="80" required>
                        <div class="invalid-feedback"><?= e($errors['name'] ?? 'Enter a club name.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <input type="text" class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>"
                               id="description" name="description" value="<?= e($newClub['description']) ?>"
                               maxlength="255" placeholder="What the club does">
                        <div class="invalid-feedback"><?= e($errors['description'] ?? 'Keep it under 255 characters.') ?></div>
                    </div>

                    <div class="mb-3">
                        <label for="meeting_day" class="form-label">Meeting day</label>
                        <select class="form-select<?= isset($errors['meeting_day']) ? ' is-invalid' : '' ?>"
                                id="meeting_day" name="meeting_day">
                            <?php foreach ($weekdays as $day): ?>
                                <option value="<?= e($day) ?>" <?= $newClub['meeting_day'] === $day ? 'selected' : '' ?>>
                                    <?= e($day) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['meeting_day'] ?? 'Choose a weekday.') ?></div>
                    </div>

                    <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
                        <?= icon('plus') ?> Add club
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
                <form method="post" action="clubs.php" id="entityDeleteForm" class="m-0">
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
