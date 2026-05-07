<?php
/**
 * Auto-creates the `scheduling` database (if needed) and all tables/columns
 * expected by the Room Scheduling app. Safe to run on every request.
 */

/**
 * @return PDO Connection without a default database (for CREATE DATABASE).
 */
function scheduling_pdo_without_db(string $host, string $user, string $pass): PDO
{
    return new PDO(
        "mysql:host={$host};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function scheduling_ensure_database(PDO $pdoNoDb, string $dbName): void
{
    // $dbName is trusted (from config constant), still escape backticks
    $safe = str_replace("`", "``", $dbName);
    $pdoNoDb->exec(
        "CREATE DATABASE IF NOT EXISTS `{$safe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
}

function scheduling_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function scheduling_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function scheduling_foreign_key_exists(PDO $pdo, string $table, string $constraintName): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
           AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
    );
    $st->execute([$table, $constraintName]);
    return (int) $st->fetchColumn() > 0;
}

/**
 * Build or repair `users` and `schedule` to match api/auth code.
 */
function scheduling_ensure_schema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `users` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','staff') DEFAULT 'staff',
            reset_token VARCHAR(255) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $scheduleMissing = !scheduling_table_exists($pdo, "schedule");

    if ($scheduleMissing) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `schedule` (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                instructor VARCHAR(100) NOT NULL DEFAULT '',
                room VARCHAR(50) NOT NULL,
                subject_name VARCHAR(200) NOT NULL,
                section_code VARCHAR(50) NOT NULL DEFAULT '',
                day VARCHAR(20) NOT NULL,
                date DATE NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_schedule_room_date (room, date),
                INDEX idx_schedule_user_date (user_id, date),
                CONSTRAINT fk_schedule_user FOREIGN KEY (user_id) REFERENCES `users`(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        return;
    }

    // --- Legacy `schedule` table: add missing columns (no destructive DROP) ---
    if (!scheduling_column_exists($pdo, "schedule", "user_id")) {
        $pdo->exec("ALTER TABLE `schedule` ADD COLUMN user_id INT NULL AFTER id");
        $minUser = $pdo->query("SELECT MIN(id) FROM users")->fetchColumn();
        if ($minUser !== null && $minUser !== false) {
            $st = $pdo->prepare("UPDATE `schedule` SET user_id = ? WHERE user_id IS NULL");
            $st->execute([(int) $minUser]);
        }
        $pdo->exec("DELETE FROM `schedule` WHERE user_id IS NULL");
        $pdo->exec("ALTER TABLE `schedule` MODIFY user_id INT NOT NULL");
    }

    $alters = [
        "instructor" => "ALTER TABLE `schedule` ADD COLUMN instructor VARCHAR(100) NOT NULL DEFAULT '' AFTER user_id",
        "room" => "ALTER TABLE `schedule` ADD COLUMN room VARCHAR(50) NOT NULL DEFAULT '' AFTER instructor",
        "subject_name" => "ALTER TABLE `schedule` ADD COLUMN subject_name VARCHAR(200) NOT NULL DEFAULT '' AFTER room",
        "section_code" => "ALTER TABLE `schedule` ADD COLUMN section_code VARCHAR(50) NOT NULL DEFAULT '' AFTER subject_name",
        "day" => "ALTER TABLE `schedule` ADD COLUMN day VARCHAR(20) NOT NULL DEFAULT '' AFTER section_code",
        "date" => "ALTER TABLE `schedule` ADD COLUMN date DATE NULL AFTER day",
        "start_time" => "ALTER TABLE `schedule` ADD COLUMN start_time TIME NULL AFTER date",
        "end_time" => "ALTER TABLE `schedule` ADD COLUMN end_time TIME NULL AFTER start_time",
        "status" => "ALTER TABLE `schedule` ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Active' AFTER end_time",
        "created_at" => "ALTER TABLE `schedule` ADD COLUMN created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER status",
    ];

    foreach ($alters as $col => $sql) {
        if (!scheduling_column_exists($pdo, "schedule", $col)) {
            $pdo->exec($sql);
        }
    }

    // Helpful indexes (ignore error if duplicate)
    try {
        $pdo->exec("CREATE INDEX idx_schedule_room_date ON `schedule` (room, date)");
    } catch (Throwable $e) {
        /* index may already exist */
    }
    try {
        $pdo->exec("CREATE INDEX idx_schedule_user_date ON `schedule` (user_id, date)");
    } catch (Throwable $e) {
        /* index may already exist */
    }

    if (!scheduling_foreign_key_exists($pdo, "schedule", "fk_schedule_user")) {
        try {
            $pdo->exec(
                "ALTER TABLE `schedule` ADD CONSTRAINT fk_schedule_user
                 FOREIGN KEY (user_id) REFERENCES `users`(id) ON DELETE CASCADE"
            );
        } catch (Throwable $e) {
            /* FK may fail on orphan rows; app still runs if reference is valid */
        }
    }
}
