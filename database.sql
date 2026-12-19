CREATE DATABASE IF NOT EXISTS employee_task_manager
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE employee_task_manager;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','employee') NOT NULL DEFAULT 'employee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NULL,
    assigned_to INT UNSIGNED NOT NULL,
    priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    status ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending',
    due_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_user FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_assigned_status (assigned_to, status),
    INDEX idx_priority (priority),
    INDEX idx_due_date (due_date)
) ENGINE=InnoDB;

SET @task_next_id = (SELECT COALESCE(MAX(id), 0) FROM tasks);
UPDATE tasks
SET id = (@task_next_id := @task_next_id + 1)
WHERE id = 0;

SET @task_primary_key_exists = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tasks'
      AND CONSTRAINT_TYPE = 'PRIMARY KEY'
);
SET @task_primary_key_sql = IF(
    @task_primary_key_exists = 0,
    'ALTER TABLE tasks ADD PRIMARY KEY (id)',
    'SELECT 1'
);
PREPARE task_primary_key_stmt FROM @task_primary_key_sql;
EXECUTE task_primary_key_stmt;
DEALLOCATE PREPARE task_primary_key_stmt;

ALTER TABLE tasks MODIFY COLUMN id INT UNSIGNED NOT NULL AUTO_INCREMENT;

SET @task_foreign_key_exists = (
    SELECT COUNT(*)
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tasks'
      AND CONSTRAINT_NAME = 'fk_tasks_user'
);
SET @task_foreign_key_sql = IF(
    @task_foreign_key_exists = 0,
    'ALTER TABLE tasks ADD CONSTRAINT fk_tasks_user FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE RESTRICT',
    'SELECT 1'
);
PREPARE task_foreign_key_stmt FROM @task_foreign_key_sql;
EXECUTE task_foreign_key_stmt;
DEALLOCATE PREPARE task_foreign_key_stmt;

CREATE TABLE IF NOT EXISTS login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempt_email_time (email_hash, attempted_at),
    INDEX idx_login_attempt_ip_time (ip_hash, attempted_at),
    INDEX idx_login_attempt_time (attempted_at)
) ENGINE=InnoDB;
