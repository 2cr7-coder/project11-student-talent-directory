-- ===========================================================================
--  CET214 Web Programming - Project 11: Student Talent Directory
--  sql/schema.sql
--
--  Creates the database, the six tables and the demo data.
--
--  HOW TO IMPORT (XAMPP):
--    1. Start Apache + MySQL in the XAMPP control panel.
--    2. Open http://localhost/phpmyadmin
--    3. Click the "Import" tab, choose this file, press "Import".
--    (The file creates the database itself, so you do not need to create it
--     first. It is safe to run again: it drops and rebuilds the tables.)
-- ===========================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS northbridge_talent
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE northbridge_talent;

-- Child tables first, so foreign keys never point at a missing table.
DROP TABLE IF EXISTS student_clubs;
DROP TABLE IF EXISTS student_skills;
DROP TABLE IF EXISTS clubs;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS admins;

-- ---------------------------------------------------------------------------
-- admins - the people who may sign in to the admin area.
-- Only a hash of the password is stored (created with password_hash()).
-- ---------------------------------------------------------------------------
CREATE TABLE admins (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- students - one row per student profile
-- ---------------------------------------------------------------------------
CREATE TABLE students (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    class_name    VARCHAR(10)  NOT NULL COMMENT 'e.g. 11-A',
    talent_title  VARCHAR(120) NOT NULL COMMENT 'the talent the student is listed for',
    talent_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    gpa           DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    status        ENUM('Active','Probation','Review') NOT NULL DEFAULT 'Active',
    bio           TEXT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_students_email (email),
    KEY idx_students_name (full_name),
    KEY idx_students_class (class_name),
    KEY idx_students_status (status),
    KEY idx_students_talent_status (talent_status),
    CONSTRAINT chk_students_gpa CHECK (gpa >= 0 AND gpa <= 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- skills - the master list of skills a student can be tagged with
-- ---------------------------------------------------------------------------
CREATE TABLE skills (
    id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name     VARCHAR(80) NOT NULL,
    category VARCHAR(40) NOT NULL DEFAULT 'General',
    PRIMARY KEY (id),
    UNIQUE KEY uq_skills_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- clubs - the master list of clubs a student can join
-- ---------------------------------------------------------------------------
CREATE TABLE clubs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    meeting_day VARCHAR(15)  NOT NULL DEFAULT 'Monday',
    PRIMARY KEY (id),
    UNIQUE KEY uq_clubs_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- student_skills - many-to-many: a student has many skills, a skill belongs
-- to many students. The composite primary key stops duplicate rows.
-- ---------------------------------------------------------------------------
CREATE TABLE student_skills (
    student_id INT UNSIGNED NOT NULL,
    skill_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (student_id, skill_id),
    KEY idx_student_skills_skill (skill_id),
    CONSTRAINT fk_ss_student FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
    CONSTRAINT fk_ss_skill   FOREIGN KEY (skill_id)   REFERENCES skills (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- student_clubs - many-to-many: student membership in clubs.
-- joined_on keeps the date the student joined the club.
-- ---------------------------------------------------------------------------
CREATE TABLE student_clubs (
    student_id INT UNSIGNED NOT NULL,
    club_id    INT UNSIGNED NOT NULL,
    joined_on  DATE NOT NULL,
    PRIMARY KEY (student_id, club_id),
    KEY idx_student_clubs_club (club_id),
    CONSTRAINT fk_sc_student FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
    CONSTRAINT fk_sc_club    FOREIGN KEY (club_id)    REFERENCES clubs (id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================================================
--  DEMO DATA
-- ===========================================================================

-- Admin login:  admin@northbridge.edu  /  demo1234
-- The hash below was produced by password_hash('demo1234', PASSWORD_DEFAULT).
-- To set your own password run:  php -r "echo password_hash('newpass', PASSWORD_DEFAULT);"
INSERT INTO admins (full_name, email, password_hash) VALUES
('Dr. Helen Marsh', 'admin@northbridge.edu', '$2y$10$LAxNSBeHQnEmlTjzbnqbduwrK5vWxG7sF2p1l5qlwEQPGyWHajkdO');

INSERT INTO skills (name, category) VALUES
('Music Performance', 'Arts'),
('Piano',             'Arts'),
('Painting',          'Arts'),
('Visual Arts',       'Arts'),
('Debate',            'Academic'),
('Public Speaking',   'Academic'),
('Creative Writing',  'Academic'),
('Robotics',          'Technology'),
('Coding',            'Technology'),
('Football',          'Sport'),
('Swimming',          'Sport'),
('Chess',             'Academic');

INSERT INTO clubs (name, description, meeting_day) VALUES
('Music Club',     'Choir, orchestra and the end-of-term concert.',        'Monday'),
('Debate Society', 'Weekly debates and the inter-school tournament.',       'Tuesday'),
('Robotics Team',  'Builds and programmes robots for the regional league.', 'Wednesday'),
('Art Society',    'Painting, drawing and the annual exhibition.',          'Thursday'),
('Sports Council', 'Runs house matches and sports day.',                    'Sunday'),
('Chess Club',     'Ladder games and coaching for beginners.',              'Monday'),
('Drama Club',     'Two productions a year, open to all grades.',           'Tuesday'),
('Science Club',   'Experiments, guest speakers and the science fair.',     'Wednesday');

INSERT INTO students (full_name, email, class_name, talent_title, talent_status, gpa, status, bio) VALUES
('Amira Hassan',  'amira.hassan@northbridge.edu',  '11-A', 'Music Performance', 'Approved', 3.80, 'Active',    'Grade 11 student and lead pianist of the school orchestra. Performed at the winter concert two years running.'),
('Omar Farouk',   'omar.farouk@northbridge.edu',   '10-B', 'Football',          'Approved', 3.20, 'Active',    'Centre-back for the under-16 team and captain of the house side. Also helps coach the grade 9 players.'),
('Layla Mansour', 'layla.mansour@northbridge.edu', '12-A', 'Debate',            'Approved', 3.90, 'Active',    'Captain of the debate society and regional runner-up last season. Interested in law after school.'),
('Youssef Adel',  'youssef.adel@northbridge.edu',  '11-C', 'Robotics',          'Pending',  2.70, 'Probation', 'Programmed the gripper arm on the school robot. On an academic support plan this term.'),
('Nour El-Din',   'nour.eldin@northbridge.edu',    '9-A',  'Painting',          'Approved', 3.50, 'Active',    'Works mostly in acrylics. Two pieces selected for the end-of-year exhibition.'),
('Karim Salem',   'karim.salem@northbridge.edu',   '10-A', 'Swimming',          'Approved', 3.10, 'Active',    'Freestyle sprinter on the swim team, personal best 28.4 seconds for 50 m.'),
('Salma Ibrahim', 'salma.ibrahim@northbridge.edu', '12-B', 'Piano',             'Approved', 3.70, 'Active',    'Grade 7 piano and accompanist for the choir. Studies music theory after school.'),
('Hany Mostafa',  'hany.mostafa@northbridge.edu',  '9-C',  'Chess',             'Pending',  2.90, 'Review',    'Plays board one for the junior team. Grades being reviewed with the year head.'),
('Farida Kamal',  'farida.kamal@northbridge.edu',  '12-A', 'Public Speaking',   'Approved', 3.60, 'Active',    'Hosts the school assembly and won the grade 12 speaking prize.'),
('Ziad Fathy',    'ziad.fathy@northbridge.edu',    '10-C', 'Coding',            'Pending',  3.00, 'Active',    'Built the timetable app the student council uses. Learning PHP and MySQL this term.');

-- Skills per student (student_id, skill_id)
INSERT INTO student_skills (student_id, skill_id) VALUES
(1, 1), (1, 2), (1, 5),
(2, 10), (2, 11),
(3, 5), (3, 6), (3, 7),
(4, 8), (4, 9),
(5, 3), (5, 4),
(6, 11), (6, 10),
(7, 1), (7, 2),
(8, 12), (8, 5),
(9, 6), (9, 5), (9, 7),
(10, 9), (10, 8);

-- Club memberships (student_id, club_id, joined_on)
INSERT INTO student_clubs (student_id, club_id, joined_on) VALUES
(1, 1, '2024-09-15'), (1, 7, '2025-01-20'),
(2, 5, '2023-09-10'),
(3, 2, '2023-09-12'), (3, 8, '2024-02-05'),
(4, 3, '2024-09-18'),
(5, 4, '2025-09-08'),
(6, 5, '2024-09-09'),
(7, 1, '2023-09-11'), (7, 7, '2024-01-15'),
(8, 6, '2025-09-14'),
(9, 2, '2024-09-16'), (9, 7, '2025-02-10'),
(10, 3, '2024-09-19'), (10, 8, '2025-01-13');

-- ===========================================================================
--  Quick checks (optional - run them to prove the import worked)
-- ===========================================================================
-- SELECT COUNT(*) AS students FROM students;   -- expect 10
-- SELECT COUNT(*) AS skills   FROM skills;     -- expect 12
-- SELECT COUNT(*) AS clubs    FROM clubs;      -- expect 8
