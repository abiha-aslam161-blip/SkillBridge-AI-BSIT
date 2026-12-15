
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

require_once __DIR__ . "/../config/db.php";

try {
    $stmt = $conn->query("
        SELECT id, title, category, url, description
        FROM resources
        ORDER BY id DESC
    ");

    $resources = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "resources" => $resources
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load resources."
    ]);
}
