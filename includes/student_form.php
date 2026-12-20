<?php
/**
 * @file includes/student_form.php
 * @author Youssef Hazem
 * @part The add/edit student form, shared by add.php and edit.php.
 *
 * includes/student_form.php
 * ---------------------------------------------------------------------------
 * The add/edit form, written once and reused by add.php and edit.php.
 *
 * The page must set these before including it:
 *   $formAction        where the form posts, e.g. 'add.php' or 'edit.php?id=4'
 *   $values            current values (from the database, or the rejected POST)
 *   $errors            field name => message, produced by validate_student()
 *   $allSkills         rows from skills
 *   $allClubs          rows from clubs
 *   $selectedSkillIds  int[] of ticked skills
 *   $selectedClubIds   int[] of ticked clubs
 *   $submitLabel       text on the submit button
 *
 * Validation runs twice on purpose: HTML5 + app.js in the browser for quick
 * feedback, and validate_student() in PHP because the browser can be bypassed.
 */
?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <p class="fw-semibold mb-1">Please fix <?= count($errors) === 1 ? 'this field' : 'these fields' ?>:</p>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" class="needs-validation" novalidate id="studentForm">
    <?= csrf_field() ?>

    <div class="row g-3 align-items-start">
        <!-- ---------- Main details ---------- -->
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h2 class="h6 mb-0">Student details</h2>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="full_name" class="form-label">Full name <span class="req">*</span></label>
                            <input type="text" class="<?= field_class($errors, 'full_name') ?>" id="full_name"
                                   name="full_name" value="<?= e(old($values, 'full_name')) ?>"
                                   maxlength="100" required autocomplete="off" data-name-field>
                            <div class="invalid-feedback">
                                <?= e($errors['full_name'] ?? 'Enter the student name using letters only.') ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label">Email <span class="req">*</span></label>
                            <input type="email" class="<?= field_class($errors, 'email') ?>" id="email"
                                   name="email" value="<?= e(old($values, 'email')) ?>"
                                   maxlength="150" required autocomplete="off">
                            <div class="invalid-feedback">
                                <?= e($errors['email'] ?? 'Enter a valid email address.') ?>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label for="class_name" class="form-label">Class <span class="req">*</span></label>
                            <input type="text" class="<?= field_class($errors, 'class_name') ?>" id="class_name"
                                   name="class_name" value="<?= e(old($values, 'class_name')) ?>"
                                   placeholder="11-A" pattern="^(?:[1-9]|1[0-2])-[A-Z]$" maxlength="5" required>
                            <div class="invalid-feedback">
                                <?= e($errors['class_name'] ?? 'Use the format 11-A (grade 1-12, dash, capital letter).') ?>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <label for="gpa" class="form-label">GPA <span class="req">*</span></label>
                            <input type="text" class="<?= field_class($errors, 'gpa') ?>" id="gpa" name="gpa"
                                   value="<?= e(old($values, 'gpa')) ?>" placeholder="3.75"
                                   inputmode="decimal" pattern="^\d(\.\d{1,2})?$" maxlength="4" required>
                            <div class="invalid-feedback">
                                <?= e($errors['gpa'] ?? 'Enter a number from 0 to 4, e.g. 3.75.') ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="status" class="form-label">Student status</label>
                            <select class="form-select<?= isset($errors['status']) ? ' is-invalid' : '' ?>"
                                    id="status" name="status" required>
                                <?php foreach (STUDENT_STATUSES as $status): ?>
                                    <option value="<?= e($status) ?>" <?= old($values, 'status', 'Active') === $status ? 'selected' : '' ?>>
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= e($errors['status'] ?? 'Choose a status.') ?></div>
                        </div>

                        <div class="col-12 col-md-8">
                            <label for="talent_title" class="form-label">Talent <span class="req">*</span></label>
                            <input type="text" class="<?= field_class($errors, 'talent_title') ?>" id="talent_title"
                                   name="talent_title" value="<?= e(old($values, 'talent_title')) ?>"
                                   placeholder="e.g. Music Performance" maxlength="120" required>
                            <div class="invalid-feedback">
                                <?= e($errors['talent_title'] ?? 'Give the talent a title.') ?>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="talent_status" class="form-label">Talent approval</label>
                            <select class="form-select<?= isset($errors['talent_status']) ? ' is-invalid' : '' ?>"
                                    id="talent_status" name="talent_status" required>
                                <?php foreach (TALENT_STATUSES as $status): ?>
                                    <option value="<?= e($status) ?>" <?= old($values, 'talent_status', 'Pending') === $status ? 'selected' : '' ?>>
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback"><?= e($errors['talent_status'] ?? 'Choose an approval state.') ?></div>
                        </div>

                        <div class="col-12">
                            <label for="bio" class="form-label d-flex justify-content-between">
                                <span>Short bio</span>
                                <small class="text-muted fw-normal"><span id="bioCount">0</span>/1000</small>
                            </label>
                            <textarea class="form-control<?= isset($errors['bio']) ? ' is-invalid' : '' ?>" id="bio"
                                      name="bio" rows="4" maxlength="1000"
                                      placeholder="Two or three sentences about the student."><?= e(old($values, 'bio')) ?></textarea>
                            <div class="invalid-feedback"><?= e($errors['bio'] ?? 'Keep the bio under 1000 characters.') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ---------- Skills and clubs ---------- -->
        <div class="col-12 col-lg-4">
            <div class="card mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Skills <span class="req">*</span></h2>
                    <span class="badge rounded-pill text-bg-light"><span id="skillCount">0</span> selected</span>
                </div>
                <div class="card-body">
                    <?php if (isset($errors['skills'])): ?>
                        <p class="text-danger small mb-2"><?= e($errors['skills']) ?></p>
                    <?php endif; ?>
                    <div class="check-grid<?= isset($errors['skills']) ? ' is-invalid-group' : '' ?>"
                         id="skillGroup" data-require-one="Choose at least one skill.">
                        <?php foreach ($allSkills as $skill): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="skills[]"
                                       id="skill-<?= (int) $skill['id'] ?>" value="<?= (int) $skill['id'] ?>"
                                       <?= in_array((int) $skill['id'], $selectedSkillIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="skill-<?= (int) $skill['id'] ?>">
                                    <?= e($skill['name']) ?>
                                    <small class="text-muted d-block"><?= e($skill['category']) ?></small>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="invalid-feedback d-block small" id="skillError" hidden></div>
                    <p class="small text-muted mt-2 mb-0">
                        Need another skill? <a href="skills.php">Add it on the skills page</a>.
                    </p>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Club memberships <span class="req">*</span></h2>
                    <span class="badge rounded-pill text-bg-light"><span id="clubCount">0</span> selected</span>
                </div>
                <div class="card-body">
                    <?php if (isset($errors['clubs'])): ?>
                        <p class="text-danger small mb-2"><?= e($errors['clubs']) ?></p>
                    <?php endif; ?>
                    <div class="check-grid" id="clubGroup" data-require-one="Choose at least one club.">
                        <?php foreach ($allClubs as $club): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="clubs[]"
                                       id="club-<?= (int) $club['id'] ?>" value="<?= (int) $club['id'] ?>"
                                       <?= in_array((int) $club['id'], $selectedClubIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="club-<?= (int) $club['id'] ?>">
                                    <?= e($club['name']) ?>
                                    <small class="text-muted d-block"><?= e($club['meeting_day']) ?></small>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="invalid-feedback d-block small" id="clubError" hidden></div>
                    <p class="small text-muted mt-2 mb-0">
                        Need another club? <a href="clubs.php">Add it on the clubs page</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <?= icon('check') ?> <?= e($submitLabel) ?>
        </button>
        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
