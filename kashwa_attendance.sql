CREATE DATABASE IF NOT EXISTS kashwa_attendance
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kashwa_attendance;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','headteacher','class_teacher') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE academic_years (
    academic_year_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(20) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE terms (
    term_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    academic_year_id INT UNSIGNED NOT NULL,
    term_number TINYINT UNSIGNED NOT NULL,
    term_name VARCHAR(30) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(academic_year_id),
    UNIQUE KEY uq_term (academic_year_id, term_number)
) ENGINE=InnoDB;

CREATE TABLE classes (
    class_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(20) NOT NULL UNIQUE,
    description VARCHAR(120) NULL
) ENGINE=InnoDB;

CREATE TABLE streams (
    stream_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    stream_name VARCHAR(30) NOT NULL,
    FOREIGN KEY (class_id) REFERENCES classes(class_id),
    UNIQUE KEY uq_stream (class_id, stream_name)
) ENGINE=InnoDB;

CREATE TABLE teachers (
    teacher_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL UNIQUE,
    staff_number VARCHAR(40) NOT NULL UNIQUE,
    phone VARCHAR(25) NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE students (
    student_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admission_number VARCHAR(40) NOT NULL UNIQUE,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    date_of_birth DATE NULL,
    class_id INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED NULL,
    guardian_name VARCHAR(120) NULL,
    guardian_phone VARCHAR(25) NULL,
    status ENUM('Active','Transferred','Graduated','Suspended') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(class_id),
    FOREIGN KEY (stream_id) REFERENCES streams(stream_id)
) ENGINE=InnoDB;

CREATE TABLE teacher_classes (
    teacher_class_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    stream_id INT UNSIGNED NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(teacher_id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(class_id),
    FOREIGN KEY (stream_id) REFERENCES streams(stream_id),
    UNIQUE KEY uq_teacher_assignment (teacher_id, class_id, stream_id)
) ENGINE=InnoDB;

CREATE TABLE attendance (
    attendance_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present','Absent','Late','Excused') NOT NULL,
    remarks VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id),
    FOREIGN KEY (class_id) REFERENCES classes(class_id),
    FOREIGN KEY (recorded_by) REFERENCES users(user_id),
    UNIQUE KEY uq_student_daily_attendance (student_id, attendance_date),
    INDEX idx_attendance_date_class (attendance_date, class_id)
) ENGINE=InnoDB;

-- Initial class list. Add streams from the administration interface later.
INSERT IGNORE INTO classes (class_name) VALUES
('S1'), ('S2'), ('S3'), ('S4'), ('S5'), ('S6');
