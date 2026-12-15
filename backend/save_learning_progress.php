
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", 0);

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"])) {
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$user_id = $_SESSION["user_id"];

$data = json_decode(file_get_contents("php://input"), true);

if (
    !is_array($data) ||
    empty($data["career_title"]) ||
    empty($data["task_key"]) ||
    !isset($data["status"])
) {
    echo json_encode([
        "success" => false,
        "message" => "Required information is missing."
    ]);
    exit;
}

$career_title = trim($data["career_title"]);
$task_key = trim($data["task_key"]);
$status = $data["status"];

$allowed_statuses = [
    "not_started",
    "in_progress",
    "completed"
];

if (
    !in_array($status, $allowed_statuses, true) ||
    strlen($career_title) > 150 ||
    strlen($task_key) > 100
) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid progress information."
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO learning_progress
            (user_id, career_title, task_key, status)
        VALUES
            (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            status = VALUES(status)
    ");

    $stmt->execute([
        $user_id,
        $career_title,
        $task_key,
        $status
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Learning progress saved successfully."
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Unable to save learning progress."
    ]);
}
?>
