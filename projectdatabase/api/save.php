<?php
/**
 * Create or update a schedule row for the logged-in user.
 * Blocks double booking: same room + date + overlapping time with another Active booking.
 */
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../includes/require_auth_json.php";

header("Content-Type: application/json");

try {
    $id = $_POST["id"] ?? null;
    $id = $id !== null && $id !== "" ? (int) $id : null;

    $instructor = trim($_POST["instructor"] ?? "");
    $room = trim($_POST["room"] ?? "");
    $subject_name = trim($_POST["subject_name"] ?? "");
    $section_code = trim($_POST["section_code"] ?? "");
    $day = trim($_POST["day"] ?? "");
    $date = $_POST["date"] ?? "";
    $start = $_POST["start_time"] ?? "";
    $end = $_POST["end_time"] ?? "";
    $status = trim($_POST["status"] ?? "Active");

    if ($room === "" || $subject_name === "" || $day === "" || $date === "" || $start === "" || $end === "" || $status === "") {
        echo json_encode(["success" => false, "message" => "Missing required fields."]);
        exit;
    }

    if ($start >= $end) {
        echo json_encode(["success" => false, "message" => "End time must be after start time."]);
        exit;
    }

    // Room-only overlap check (prevents double booking the same room).
    // Use distinct placeholders only: PDO + MySQL native prepares (EMULATE_PREPARES false)
    // throw HY093 if the same :name appears twice in the SQL.
    $overlap = $pdo->prepare("
        SELECT id FROM `schedule`
        WHERE room = ?
          AND `date` = ?
          AND status = 'Active'
          AND (? IS NULL OR id <> ?)
          AND start_time < ? AND end_time > ?
        LIMIT 1
    ");
    $overlap->execute([$room, $date, $id, $id, $end, $start]);

    if ($overlap->fetch()) {
        echo json_encode([
            "success" => false,
            "message" => "That room is already booked for this time slot.",
        ]);
        exit;
    }

    $uid = (int) $_SESSION["user_id"];

    if ($id) {
        $own = $pdo->prepare("SELECT id FROM `schedule` WHERE id = ? AND user_id = ?");
        $own->execute([$id, $uid]);
        if (!$own->fetch()) {
            echo json_encode(["success" => false, "message" => "You can only edit your own schedules."]);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE `schedule` SET
                instructor = ?, room = ?, subject_name = ?, section_code = ?,
                `day` = ?, `date` = ?, start_time = ?, end_time = ?, status = ?
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([
            $instructor, $room, $subject_name, $section_code,
            $day, $date, $start, $end, $status, $id, $uid,
        ]);
        echo json_encode(["success" => true, "message" => "Schedule updated."]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO `schedule`
            (user_id, instructor, room, subject_name, section_code, `day`, `date`, start_time, end_time, status)
            VALUES (?,?,?,?,?,?,?,?,?,?)
        ");
        $stmt->execute([
            $uid, $instructor, $room, $subject_name, $section_code,
            $day, $date, $start, $end, $status,
        ]);
        echo json_encode(["success" => true, "message" => "Schedule added."]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
