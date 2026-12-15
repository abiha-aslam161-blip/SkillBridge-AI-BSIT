
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");
ini_set("display_errors", 0);

try {

    if (
        !isset($_SESSION["user_id"]) ||
        strtolower(trim($_SESSION["user_role"] ?? "")) !== "admin"
    ) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "message" => "Admin access required."
        ]);

        exit;
    }

    require_once __DIR__ . "/../config/db.php";

    $stmt = $conn->query("
        SELECT id, title, category, url, description, created_at
        FROM resources
        ORDER BY id DESC
    ");

    $resources = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "resources" => $resources
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Get Admin Resources Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load resources."
    ]);
}
?>
