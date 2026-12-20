<?php
/**
 * @file includes/students.php
 * @author Ahmed Nader
 * @part All student SQL queries and the server-side validation rules.
 *
 * includes/students.php
 * ---------------------------------------------------------------------------
 * Everything the pages need to read and write student data:
 *   - lookup helpers (all_skills, all_clubs, find_student, skills_of, ...)
 *   - validate_student(): the server-side validation rules
 *   - sync_skills() / sync_clubs(): keep the many-to-many tables in step
 *
 * Keeping the SQL here means add.php, edit.php, index.php and profile.php
 * all use the same queries instead of repeating them.
 * ---------------------------------------------------------------------------
 */

declare(strict_types=1);

/** The only values the two ENUM columns accept. Used by the dropdowns and validation. */
const TALENT_STATUSES  = ['Pending', 'Approved', 'Rejected'];
const STUDENT_STATUSES = ['Active', 'Probation', 'Review'];

/** Every skill in the master list, alphabetical. */
function all_skills(): array
{
    return db()->query('SELECT id, name, category FROM skills ORDER BY name')->fetchAll();
}

/** Every club in the master list, alphabetical. */
function all_clubs(): array
{
    return db()->query('SELECT id, name, description, meeting_day FROM clubs ORDER BY name')->fetchAll();
}

/** One student row, or null when the id does not exist. */
function find_student(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM students WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $student = $stmt->fetch();

    return $student ?: null;
}

/**
 * Used by validation: is this email already used by another student?
 * $ignoreId lets a student keep its own email while being edited.
 */
function email_taken(string $email, ?int $ignoreId = null): bool
{
    $sql    = 'SELECT id FROM students WHERE email = :email';
    $params = [':email' => $email];

    if ($ignoreId !== null) {
        $sql .= ' AND id <> :id';
        $params[':id'] = $ignoreId;
    }

    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);

    return (bool) $stmt->fetch();
}

/** Skills of one student, alphabetical: [['id'=>1,'name'=>'Piano'], ...] */
function skills_of(int $studentId): array
{
    $stmt = db()->prepare(
        'SELECT sk.id, sk.name, sk.category
           FROM student_skills ss
           JOIN skills sk ON sk.id = ss.skill_id
          WHERE ss.student_id = :id
          ORDER BY sk.name'
    );
    $stmt->execute([':id' => $studentId]);

    return $stmt->fetchAll();
}

/** Clubs of one student with the date joined. */
function clubs_of(int $studentId): array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.name, c.description, c.meeting_day, sc.joined_on
           FROM student_clubs sc
           JOIN clubs c ON c.id = sc.club_id
          WHERE sc.student_id = :id
          ORDER BY c.name'
    );
    $stmt->execute([':id' => $studentId]);

    return $stmt->fetchAll();
}

/** Just the ids, for pre-ticking the checkboxes in the edit form. */
function skill_ids_of(int $studentId): array
{
    $stmt = db()->prepare('SELECT skill_id FROM student_skills WHERE student_id = :id');
    $stmt->execute([':id' => $studentId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function club_ids_of(int $studentId): array
{
    $stmt = db()->prepare('SELECT club_id FROM student_clubs WHERE student_id = :id');
    $stmt->execute([':id' => $studentId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Validate a submitted student form.
 *
 * The browser checks the form first (assets/js/app.js), but a user can turn
 * JavaScript off or post the form directly, so the same rules are repeated
 * here on the server. That is what "server-side validation" means.
 *
 * @param array    $input    the POSTed values
 * @param int|null $ignoreId the student being edited (so its own email passes)
 * @return array{values: array<string, mixed>, errors: array<string, string>}
 */
function validate_student(array $input, ?int $ignoreId = null): array
{
    $values = [
        'full_name'     => trim((string) ($input['full_name'] ?? '')),
        'email'         => trim((string) ($input['email'] ?? '')),
        'class_name'    => strtoupper(trim((string) ($input['class_name'] ?? ''))),
        'talent_title'  => trim((string) ($input['talent_title'] ?? '')),
        'talent_status' => (string) ($input['talent_status'] ?? 'Pending'),
        'gpa'           => trim((string) ($input['gpa'] ?? '')),
        'status'        => (string) ($input['status'] ?? 'Active'),
        'bio'           => trim((string) ($input['bio'] ?? '')),
        'skills'        => array_values(array_unique(array_map('intval', (array) ($input['skills'] ?? [])))),
        'clubs'         => array_values(array_unique(array_map('intval', (array) ($input['clubs'] ?? [])))),
    ];

    $errors = [];

    // ---- full name: letters (any language), spaces, apostrophes and hyphens
    if ($values['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (!preg_match("/^[\p{L}\p{M}][\p{L}\p{M}' .-]{1,99}$/u", $values['full_name'])) {
        $errors['full_name'] = 'Use 2-100 letters, spaces, apostrophes or hyphens.';
    }

    // ---- email: valid format, not already used by another student
    if ($values['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 150) {
        $errors['email'] = 'Enter a valid email address, e.g. name@northbridge.edu.';
    } elseif (email_taken($values['email'], $ignoreId)) {
        $errors['email'] = 'Another student already uses this email.';
    }

    // ---- class: a grade number, a dash and one capital letter (11-A)
    if ($values['class_name'] === '') {
        $errors['class_name'] = 'Class is required.';
    } elseif (!preg_match('/^(?:[1-9]|1[0-2])-[A-Z]$/', $values['class_name'])) {
        $errors['class_name'] = 'Use the format 11-A (grade 1-12, dash, letter).';
    }

    // ---- talent title
    if ($values['talent_title'] === '') {
        $errors['talent_title'] = 'Talent title is required.';
    } elseif (mb_strlen($values['talent_title']) > 120) {
        $errors['talent_title'] = 'Keep the talent title under 120 characters.';
    }

    if (!in_array($values['talent_status'], TALENT_STATUSES, true)) {
        $errors['talent_status'] = 'Choose Pending, Approved or Rejected.';
    }

    if (!in_array($values['status'], STUDENT_STATUSES, true)) {
        $errors['status'] = 'Choose Active, Probation or Review.';
    }

    // ---- GPA: a number from 0 to 4 with at most two decimals
    if ($values['gpa'] === '') {
        $errors['gpa'] = 'GPA is required.';
    } elseif (!is_numeric($values['gpa']) || (float) $values['gpa'] < 0 || (float) $values['gpa'] > 4) {
        $errors['gpa'] = 'GPA must be a number between 0.00 and 4.00.';
    } elseif (!preg_match('/^\d(\.\d{1,2})?$/', $values['gpa'])) {
        $errors['gpa'] = 'Use at most two decimals, e.g. 3.75.';
    }

    if (mb_strlen($values['bio']) > 1000) {
        $errors['bio'] = 'Keep the bio under 1000 characters.';
    }

    // ---- a profile must list at least one skill and one club
    if (!$values['skills']) {
        $errors['skills'] = 'Choose at least one skill.';
    }

    if (!$values['clubs']) {
        $errors['clubs'] = 'Choose at least one club membership.';
    }

    return ['values' => $values, 'errors' => $errors];
}

/**
 * Replace the skill list of a student.
 * Delete-then-insert is the simplest correct way to apply a checkbox list:
 * whatever the admin left ticked becomes the new set of rows.
 */
function sync_skills(int $studentId, array $skillIds): void
{
    $pdo = db();
    $pdo->prepare('DELETE FROM student_skills WHERE student_id = :id')->execute([':id' => $studentId]);

    $insert = $pdo->prepare('INSERT INTO student_skills (student_id, skill_id) VALUES (:student, :skill)');

    foreach ($skillIds as $skillId) {
        $insert->execute([':student' => $studentId, ':skill' => (int) $skillId]);
    }
}

/** Replace the club memberships of a student, keeping the old join date when possible. */
function sync_clubs(int $studentId, array $clubIds): void
{
    $pdo = db();

    // Remember the join dates already stored so editing a student does not
    // reset them to today.
    $existing = [];
    $stmt     = $pdo->prepare('SELECT club_id, joined_on FROM student_clubs WHERE student_id = :id');
    $stmt->execute([':id' => $studentId]);

    foreach ($stmt->fetchAll() as $row) {
        $existing[(int) $row['club_id']] = $row['joined_on'];
    }

    $pdo->prepare('DELETE FROM student_clubs WHERE student_id = :id')->execute([':id' => $studentId]);

    $insert = $pdo->prepare(
        'INSERT INTO student_clubs (student_id, club_id, joined_on) VALUES (:student, :club, :joined)'
    );

    foreach ($clubIds as $clubId) {
        $clubId = (int) $clubId;
        $insert->execute([
            ':student' => $studentId,
            ':club'    => $clubId,
            ':joined'  => $existing[$clubId] ?? date('Y-m-d'),
        ]);
    }
}

/** How many students use a skill? Used before deleting a skill. */
function students_with_skill(int $skillId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM student_skills WHERE skill_id = :id');
    $stmt->execute([':id' => $skillId]);

    return (int) $stmt->fetchColumn();
}

/** How many students are in a club? Used before deleting a club. */
function students_in_club(int $clubId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM student_clubs WHERE club_id = :id');
    $stmt->execute([':id' => $clubId]);

    return (int) $stmt->fetchColumn();
}
