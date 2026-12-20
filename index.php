<?php
/**
 * @file index.php
 * @author Abdelrahman Atia
 * @part Admin dashboard: searchable, filterable and sortable table of students.
 *
 * index.php - the admin dashboard
 * ---------------------------------------------------------------------------
 * The interactive table of records:
 *   - search box (name, email, class, talent)
 *   - filters: skill, student status, talent approval status
 *   - sortable columns (click a heading)
 *   - pagination (8 students per page)
 *   - View / Edit / Delete buttons per row (Delete opens a Bootstrap modal)
 *
 * Every query uses a prepared statement, and every printed value goes through
 * e() so a student called <script> cannot break the page.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$pdo = db();

// ---------------------------------------------------------------------------
// 1. Read the filters from the query string (never trust them)
// ---------------------------------------------------------------------------
$search       = trim((string) ($_GET['q'] ?? ''));
$skillFilter  = (int) ($_GET['skill'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$talentFilter = (string) ($_GET['talent'] ?? '');
$sort         = (string) ($_GET['sort'] ?? 'full_name');
$dir          = strtolower((string) ($_GET['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 8;

// Column names can never be bound as parameters, so whitelist them.
$sortable = [
    'full_name'     => 's.full_name',
    'class_name'    => 's.class_name',
    'gpa'           => 's.gpa',
    'talent_status' => 's.talent_status',
    'status'        => 's.status',
    'created_at'    => 's.created_at',
];

if (!isset($sortable[$sort])) {
    $sort = 'full_name';
}

$orderBy = $sortable[$sort] . ($dir === 'desc' ? ' DESC' : ' ASC') . ', s.id ASC';

if (!in_array($statusFilter, STUDENT_STATUSES, true)) {
    $statusFilter = '';
}

if (!in_array($talentFilter, TALENT_STATUSES, true)) {
    $talentFilter = '';
}

// ---------------------------------------------------------------------------
// 2. Build the WHERE clause once and reuse it for the count and the rows
// ---------------------------------------------------------------------------
$where  = [];
$params = [];

if ($search !== '') {
    // One placeholder per occurrence: MySQL's native prepared statements (we
    // turned emulation off in config/db.php) do not allow reusing a name.
    $where[] = '(s.full_name LIKE :search_name
                 OR s.email LIKE :search_email
                 OR s.class_name LIKE :search_class
                 OR s.talent_title LIKE :search_talent)';

    $like                   = '%' . $search . '%';
    $params[':search_name'] = $like;
    $params[':search_email'] = $like;
    $params[':search_class'] = $like;
    $params[':search_talent'] = $like;
}

if ($skillFilter > 0) {
    // EXISTS keeps one row per student even if they match the skill twice.
    $where[]          = 'EXISTS (SELECT 1 FROM student_skills ss WHERE ss.student_id = s.id AND ss.skill_id = :skill)';
    $params[':skill'] = $skillFilter;
}

if ($statusFilter !== '') {
    $where[]           = 's.status = :status';
    $params[':status'] = $statusFilter;
}

if ($talentFilter !== '') {
    $where[]           = 's.talent_status = :talent';
    $params[':talent'] = $talentFilter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------------------------------------------------------------------------
// 3. Count the matches, then fetch only the current page
// ---------------------------------------------------------------------------
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM students s' . $whereSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$sql = 'SELECT s.id, s.full_name, s.email, s.class_name, s.talent_title, s.talent_status,
               s.gpa, s.status, s.created_at
          FROM students s' . $whereSql . '
         ORDER BY ' . $orderBy . '
         LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

// LIMIT and OFFSET must be integers, so bind them explicitly.
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();

// ---------------------------------------------------------------------------
// 4. Fetch the skills for these students in one extra query (not one per row)
// ---------------------------------------------------------------------------
$skillsByStudent = [];

if ($students) {
    $ids          = array_column($students, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $skillStmt = $pdo->prepare(
        'SELECT ss.student_id, sk.name
           FROM student_skills ss
           JOIN skills sk ON sk.id = ss.skill_id
          WHERE ss.student_id IN (' . $placeholders . ')
          ORDER BY sk.name'
    );
    $skillStmt->execute($ids);

    foreach ($skillStmt->fetchAll() as $row) {
        $skillsByStudent[(int) $row['student_id']][] = $row['name'];
    }
}

// ---------------------------------------------------------------------------
// 5. Numbers for the stat cards
// ---------------------------------------------------------------------------
$stats = [
    'students' => (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'approved' => (int) $pdo->query("SELECT COUNT(*) FROM students WHERE talent_status = 'Approved'")->fetchColumn(),
    'pending'  => (int) $pdo->query("SELECT COUNT(*) FROM students WHERE talent_status = 'Pending'")->fetchColumn(),
    'clubs'    => (int) $pdo->query('SELECT COUNT(*) FROM clubs')->fetchColumn(),
];

$allSkills = all_skills();

/** Build a sortable table heading that keeps the current filters. */
$sortLink = static function (string $key, string $label) use ($sort, $dir): string {
    $next  = ($sort === $key && $dir === 'asc') ? 'desc' : 'asc';
    $arrow = $sort === $key ? ($dir === 'asc' ? ' &#9650;' : ' &#9660;') : '';

    return '<a class="sort-link" href="' . e(build_query(['sort' => $key, 'dir' => $next, 'page' => 1])) . '">'
        . e($label) . '<span class="sort-arrow" aria-hidden="true">' . $arrow . '</span></a>';
};

$statusBadge = static fn (string $status): string => match ($status) {
    'Active'    => 'success',
    'Probation' => 'danger',
    default     => 'info',
};

$talentBadge = static fn (string $status): string => match ($status) {
    'Approved' => 'success',
    'Rejected' => 'danger',
    default    => 'warning',
};

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Student talent directory</h1>
        <p class="text-muted mb-0">
            <?= number_format($total) ?> student<?= $total === 1 ? '' : 's' ?> match your filters
            &middot; signed in as <?= e($admin['email']) ?>
        </p>
    </div>
    <a href="add.php" class="btn btn-primary d-inline-flex align-items-center gap-2">
        <?= icon('plus') ?> Add student
    </a>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon"><?= icon('users') ?></span>
                <div>
                    <div class="stat-value"><?= $stats['students'] ?></div>
                    <div class="stat-label">Students</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon stat-icon-ok"><?= icon('check') ?></span>
                <div>
                    <div class="stat-value"><?= $stats['approved'] ?></div>
                    <div class="stat-label">Talents approved</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon stat-icon-warn"><?= icon('star') ?></span>
                <div>
                    <div class="stat-value"><?= $stats['pending'] ?></div>
                    <div class="stat-label">Waiting for approval</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon stat-icon-neutral"><?= icon('flag') ?></span>
                <div>
                    <div class="stat-value"><?= $stats['clubs'] ?></div>
                    <div class="stat-label">Clubs</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter bar (Bootstrap form controls). Submitting reloads the page with ?q=... -->
<form class="card filter-card mb-3" method="get" action="index.php" id="filterForm">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-4">
                <label for="q" class="form-label">Search</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><?= icon('search') ?></span>
                    <input type="search" class="form-control" id="q" name="q" value="<?= e($search) ?>"
                           placeholder="Name, email, class or talent" autocomplete="off" data-live-search>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="skill" class="form-label">Skill</label>
                <select class="form-select" id="skill" name="skill" data-auto-submit>
                    <option value="0">All skills</option>
                    <?php foreach ($allSkills as $skill): ?>
                        <option value="<?= (int) $skill['id'] ?>" <?= $skillFilter === (int) $skill['id'] ? 'selected' : '' ?>>
                            <?= e($skill['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="status" class="form-label">Student status</label>
                <select class="form-select" id="status" name="status" data-auto-submit>
                    <option value="">Any status</option>
                    <?php foreach (STUDENT_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>>
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="talent" class="form-label">Talent</label>
                <select class="form-select" id="talent" name="talent" data-auto-submit>
                    <option value="">Any talent</option>
                    <?php foreach (TALENT_STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $talentFilter === $status ? 'selected' : '' ?>>
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-lg-1 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
            </div>
        </div>
        <?php if ($search !== '' || $skillFilter || $statusFilter !== '' || $talentFilter !== ''): ?>
            <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted small">Active filters:</span>
                <?php if ($search !== ''): ?>
                    <span class="badge rounded-pill text-bg-light">Search: <?= e($search) ?></span>
                <?php endif; ?>
                <?php if ($statusFilter !== ''): ?>
                    <span class="badge rounded-pill text-bg-light">Status: <?= e($statusFilter) ?></span>
                <?php endif; ?>
                <?php if ($talentFilter !== ''): ?>
                    <span class="badge rounded-pill text-bg-light">Talent: <?= e($talentFilter) ?></span>
                <?php endif; ?>
                <a href="index.php" class="small ms-1">Clear all</a>
            </div>
        <?php endif; ?>
    </div>
</form>

<!-- The records table -->
<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="studentsTable">
            <caption class="visually-hidden">Students matching the current search and filters</caption>
            <thead>
                <tr>
                    <th scope="col" <?= $sort === 'full_name' ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                        <?= $sortLink('full_name', 'Student') ?>
                    </th>
                    <th scope="col" <?= $sort === 'class_name' ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                        <?= $sortLink('class_name', 'Class') ?>
                    </th>
                    <th scope="col" <?= $sort === 'talent_status' ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                        <?= $sortLink('talent_status', 'Talent') ?>
                    </th>
                    <th scope="col">Skills</th>
                    <th scope="col" <?= $sort === 'gpa' ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                        <?= $sortLink('gpa', 'GPA') ?>
                    </th>
                    <th scope="col" <?= $sort === 'status' ? 'aria-sort="' . ($dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                        <?= $sortLink('status', 'Status') ?>
                    </th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$students): ?>
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <p class="mb-2 fw-semibold">No students match those filters.</p>
                        <a href="index.php" class="btn btn-sm btn-outline-secondary">Clear filters</a>
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($students as $student): ?>
                <?php $skills = $skillsByStudent[(int) $student['id']] ?? []; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar-sm avatar-sm-light" aria-hidden="true"><?= e(initials($student['full_name'])) ?></span>
                            <div class="lh-sm">
                                <a class="student-name" href="profile.php?id=<?= (int) $student['id'] ?>">
                                    <?= e($student['full_name']) ?>
                                </a>
                                <small class="d-block text-muted"><?= e($student['email']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><span class="class-pill"><?= e($student['class_name']) ?></span></td>
                    <td>
                        <div class="lh-sm">
                            <span class="d-block"><?= e($student['talent_title']) ?></span>
                            <span class="badge text-bg-<?= $talentBadge($student['talent_status']) ?> mt-1">
                                <?= e($student['talent_status']) ?>
                            </span>
                        </div>
                    </td>
                    <td>
                        <?php foreach (array_slice($skills, 0, 2) as $skillName): ?>
                            <span class="badge rounded-pill skill-badge"><?= e($skillName) ?></span>
                        <?php endforeach; ?>
                        <?php if (count($skills) > 2): ?>
                            <span class="badge rounded-pill text-bg-light">+<?= count($skills) - 2 ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="gpa-cell">
                        <span class="fw-semibold"><?= e(number_format((float) $student['gpa'], 2)) ?></span>
                        <div class="progress gpa-bar" role="img"
                             aria-label="GPA <?= e(number_format((float) $student['gpa'], 2)) ?> out of 4">
                            <div class="progress-bar" style="width: <?= (int) round(((float) $student['gpa'] / 4) * 100) ?>%"></div>
                        </div>
                    </td>
                    <td>
                        <span class="badge text-bg-<?= $statusBadge($student['status']) ?>"><?= e($student['status']) ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="profile.php?id=<?= (int) $student['id'] ?>"
                           class="btn btn-sm btn-outline-secondary" title="View profile">
                            <?= icon('eye') ?><span class="visually-hidden">View <?= e($student['full_name']) ?></span>
                        </a>
                        <a href="edit.php?id=<?= (int) $student['id'] ?>"
                           class="btn btn-sm btn-outline-primary" title="Edit student">
                            <?= icon('pencil') ?><span class="visually-hidden">Edit <?= e($student['full_name']) ?></span>
                        </a>
                        <!-- The button only carries data; assets/js/app.js copies it into the modal -->
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete student"
                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                data-student-id="<?= (int) $student['id'] ?>"
                                data-student-name="<?= e($student['full_name']) ?>">
                            <?= icon('trash') ?><span class="visually-hidden">Delete <?= e($student['full_name']) ?></span>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted small">
                Showing <?= $offset + 1 ?>&ndash;<?= min($offset + $perPage, $total) ?> of <?= $total ?>
            </span>
            <nav aria-label="Student table pages">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(build_query(['page' => $page - 1])) ?>" aria-label="Previous page">&laquo;</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(build_query(['page' => $p])) ?>"
                               <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(build_query(['page' => $page + 1])) ?>" aria-label="Next page">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap modal: the confirmation step before a delete really happens -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="deleteModalLabel">Delete student</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    Delete <strong id="deleteStudentName">this student</strong> from the directory?
                </p>
                <p class="text-muted small mb-0">
                    The profile, its skill tags and its club memberships are removed permanently.
                    This cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <!-- The form posts to delete.php; app.js fills in the id -->
                <form method="post" action="delete.php" id="deleteForm" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="deleteStudentId" value="">
                    <button type="submit" class="btn btn-danger">Yes, delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
