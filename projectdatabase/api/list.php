<?php
/**
 * GET schedules as JSON.
 * Query params:
 *   scope=my   — only the logged-in user's rows (default)
 *   scope=all  — everyone's schedules (for room availability / all rooms view)
 *   room=ABC   — optional filter by room number/name
 *   from=YYYY-MM-DD, to=YYYY-MM-DD — optional date range
 */
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/require_auth_json.php";

header("Content-Type: application/json");

$scope = strtolower(trim($_GET["scope"] ?? "my"));
if ($scope === "") {
    $scope = "my";
}
$roomFilter = trim($_GET["room"] ?? "");
$from = $_GET["from"] ?? null;
$to = $_GET["to"] ?? null;

$sql = "SELECT s.*, u.username AS owner_username
        FROM `schedule` s
        JOIN `users` u ON u.id = s.user_id
        WHERE 1=1";
$params = [];

// Only scope=all shows every user's rows; anything else is restricted to this account
if ($scope !== "all") {
    $sql .= " AND s.user_id = ?";
    $params[] = $_SESSION["user_id"];
}

if ($roomFilter !== "") {
    $sql .= " AND s.room = ?";
    $params[] = $roomFilter;
}

if ($from !== null && $from !== "") {
    $sql .= " AND s.`date` >= ?";
    $params[] = $from;
}
if ($to !== null && $to !== "") {
    $sql .= " AND s.`date` <= ?";
    $params[] = $to;
}

$sql .= " ORDER BY s.date ASC, s.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
