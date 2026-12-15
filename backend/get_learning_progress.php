
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");
ini_set("display_errors", 0);

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("
        SELECT task_key
        FROM learning_progress
        WHERE user_id = ?
        AND status = 'completed'
    ");

    $stmt->execute([$_SESSION["user_id"]]);

    $completed = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        "success" => true,
        "completed" => $completed
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to load learning progress."
    ]);
}
?>
