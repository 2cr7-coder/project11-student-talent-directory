<?php
/**
 * @file profile.php
 * @author Youssef Hazem
 * @part One student profile: the Tailwind card with talent, skill tags and clubs.
 *
 * profile.php - one student profile
 * ---------------------------------------------------------------------------
 * This is the page the rubric asks for: a profile card built with Tailwind CSS
 * utility classes, with the student's skill tags and club memberships.
 *
 * Bootstrap is still loaded (from header.php) for the page frame, the buttons
 * and the delete modal. The card itself uses Tailwind utilities only, which is
 * why the two frameworks can live together in one project.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/students.php';

require_login();

$id      = (int) ($_GET['id'] ?? 0);
$student = $id > 0 ? find_student($id) : null;

if (!$student) {
    http_response_code(404);
    flash('error', 'That student does not exist.');
    redirect('index.php');
}

$skills = skills_of($id);
$clubs  = clubs_of($id);

// Tailwind class sets for the two status badges.
$statusStyles = [
    'Active'    => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'Probation' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    'Review'    => 'bg-amber-50 text-amber-700 ring-amber-600/20',
];

$talentStyles = [
    'Approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'Pending'  => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'Rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
];

$statusClass = $statusStyles[$student['status']] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20';
$talentClass = $talentStyles[$student['talent_status']] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20';
$gpaPercent  = (int) round(((float) $student['gpa'] / 4) * 100);

$pageTitle = $student['full_name'];
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($student['full_name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <!-- ================= Tailwind profile card ================= -->
    <div class="col-12 col-xl-8">
        <article class="bg-white rounded-2xl shadow-lg ring-1 ring-slate-900/5 overflow-hidden">

            <!-- Decorative header strip -->
            <div class="h-28 bg-gradient-to-r from-slate-900 via-slate-800 to-orange-700"></div>

            <div class="px-6 pb-6 sm:px-8">
                <!-- Avatar pulled up over the strip -->
                <div class="-mt-12 flex items-end gap-4">
                    <div class="h-24 w-24 shrink-0 rounded-full bg-white p-1 shadow-md">
                        <div class="flex h-full w-full items-center justify-center rounded-full bg-gradient-to-br from-slate-900 to-orange-600 text-2xl font-semibold tracking-wide text-white">
                            <?= e(initials($student['full_name'])) ?>
                        </div>
                    </div>
                    <div class="pb-1">
                        <span class="inline-flex items-center rounded-full <?= e($statusClass) ?> px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset">
                            <?= e($student['status']) ?>
                        </span>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
                            <?= e($student['full_name']) ?>
                        </h1>
                        <p class="mt-1 text-sm text-slate-500">
                            Class <span class="font-medium text-slate-700"><?= e($student['class_name']) ?></span>
                            <span class="mx-1 text-slate-300">&middot;</span>
                            <a class="text-slate-600 underline decoration-slate-300 underline-offset-2 hover:text-orange-700"
                               href="mailto:<?= e($student['email']) ?>"><?= e($student['email']) ?></a>
                        </p>
                    </div>

                    <!-- GPA block -->
                    <div class="rounded-xl bg-slate-50 px-4 py-3 ring-1 ring-slate-900/5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">GPA</p>
                        <p class="text-2xl font-bold tabular-nums text-slate-900">
                            <?= e(number_format((float) $student['gpa'], 2)) ?>
                            <span class="text-sm font-medium text-slate-400">/ 4.00</span>
                        </p>
                        <div class="mt-1 h-1.5 w-28 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-orange-600" style="width: <?= $gpaPercent ?>%"></div>
                        </div>
                    </div>
                </div>

                <!-- Talent -->
                <div class="mt-6 rounded-xl bg-orange-50/60 p-4 ring-1 ring-orange-600/10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-orange-800/80">Listed talent</p>
                            <p class="mt-0.5 text-base font-semibold text-slate-900"><?= e($student['talent_title']) ?></p>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full <?= e($talentClass) ?> px-2.5 py-1 text-xs font-semibold ring-1 ring-inset">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path d="M5 12l5 5 9-10" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <?= e($student['talent_status']) ?>
                        </span>
                    </div>
                </div>

                <!-- Bio -->
                <?php if (trim((string) $student['bio']) !== ''): ?>
                    <div class="mt-6">
                        <h2 class="text-sm font-semibold text-slate-900">About</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600"><?= e($student['bio']) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Skill tags (Tailwind) -->
                <div class="mt-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Skills</h2>
                        <span class="text-xs font-medium text-slate-400"><?= count($skills) ?> tagged</span>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <?php if (!$skills): ?>
                            <p class="text-sm text-slate-500">No skills tagged yet.</p>
                        <?php endif; ?>
                        <?php foreach ($skills as $skill): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 ring-1 ring-inset ring-orange-600/20 transition hover:bg-orange-100">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path d="M3 12V4h8l9 9-8 8z" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <?= e($skill['name']) ?>
                                <span class="font-normal text-orange-500/80"><?= e($skill['category']) ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Club memberships (Tailwind) -->
                <div class="mt-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900">Club memberships</h2>
                        <span class="text-xs font-medium text-slate-400"><?= count($clubs) ?> club<?= count($clubs) === 1 ? '' : 's' ?></span>
                    </div>

                    <?php if (!$clubs): ?>
                        <p class="mt-3 text-sm text-slate-500">Not a member of any club yet.</p>
                    <?php else: ?>
                        <ul role="list" class="mt-2 divide-y divide-slate-100">
                            <?php foreach ($clubs as $club): ?>
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                                    <div>
                                        <p class="text-sm font-medium text-slate-900"><?= e($club['name']) ?></p>
                                        <p class="text-xs text-slate-500"><?= e($club['description']) ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-md bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600">
                                            <?= e($club['meeting_day']) ?>
                                        </span>
                                        <span class="text-[11px] text-slate-400">
                                            since <?= e(nice_date($club['joined_on'])) ?>
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    </div>

    <!-- ================= Bootstrap side panel ================= -->
    <div class="col-12 col-xl-4">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Record details</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted fw-normal">Student ID</dt>
                    <dd class="col-7">#<?= (int) $student['id'] ?></dd>

                    <dt class="col-5 text-muted fw-normal">Added</dt>
                    <dd class="col-7"><?= e(nice_date($student['created_at'])) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Last updated</dt>
                    <dd class="col-7"><?= e(nice_date($student['updated_at'])) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Talent status</dt>
                    <dd class="col-7"><?= e($student['talent_status']) ?></dd>

                    <dt class="col-5 text-muted fw-normal">Directory status</dt>
                    <dd class="col-7 mb-0"><?= e($student['status']) ?></dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h2 class="h6 mb-0">Admin actions</h2>
            </div>
            <div class="card-body d-grid gap-2">
                <a href="edit.php?id=<?= (int) $student['id'] ?>" class="btn btn-primary d-inline-flex align-items-center justify-content-center gap-2">
                    <?= icon('pencil') ?> Edit this student
                </a>
                <button type="button" class="btn btn-outline-danger d-inline-flex align-items-center justify-content-center gap-2"
                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                        data-student-id="<?= (int) $student['id'] ?>"
                        data-student-name="<?= e($student['full_name']) ?>">
                    <?= icon('trash') ?> Delete this student
                </button>
                <a href="index.php" class="btn btn-outline-secondary">Back to the table</a>
            </div>
        </div>
    </div>
</div>

<!-- Delete confirmation modal (Bootstrap). app.js fills in the name and id. -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="deleteModalLabel">Delete student</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Delete <strong id="deleteStudentName">this student</strong> from the directory?</p>
                <p class="text-muted small mb-0">
                    The profile, its skill tags and its club memberships are removed permanently.
                    This cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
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
