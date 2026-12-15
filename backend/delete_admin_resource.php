
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");
ini_set("display_errors", 0);

try {

    // Admin authentication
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

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Only POST requests are allowed."
        ]);

        exit;
    }

    require_once __DIR__ . "/../config/db.php";

    $data = json_decode(file_get_contents("php://input"), true);

    $id = isset($data["id"]) ? (int) $data["id"] : 0;

    if ($id <= 0) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Valid resource ID is required."
        ]);

        exit;
    }

    $check = $conn->prepare(
        "SELECT id FROM resources WHERE id = ?"
    );

    $check->execute([$id]);

    if (!$check->fetch()) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Resource not found."
        ]);

        exit;
    }

    $stmt = $conn->prepare(
        "DELETE FROM resources WHERE id = ?"
    );

    $stmt->execute([$id]);

    echo json_encode([
        "success" => true,
        "message" => "Resource deleted successfully.",
        "resource_id" => $id
    ]);

} catch (Throwable $e) {

    error_log("Delete Admin Resource Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete resource."
    ]);
}
?>
