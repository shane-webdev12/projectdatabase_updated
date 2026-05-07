<?php
/**
 * Shared database connection for the Room Scheduling System (ITE 16).
 * Creates the database and tables automatically if they are missing.
 */

$host = "localhost";
$db   = "scheduling";
$user = "root";
$pass = "";

require_once __DIR__ . "/../includes/db_schema.php";

try {
    $pdoBootstrap = scheduling_pdo_without_db($host, $user, $pass);
    scheduling_ensure_database($pdoBootstrap, $db);
} catch (PDOException $e) {
    exit(
        "Cannot reach MySQL. Start XAMPP MySQL and check host/user/password in config/db.php. Details: "
        . htmlspecialchars($e->getMessage())
    );
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    exit("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

try {
    scheduling_ensure_schema($pdo);
} catch (Throwable $e) {
    exit("Schema setup failed: " . htmlspecialchars($e->getMessage()));
}
