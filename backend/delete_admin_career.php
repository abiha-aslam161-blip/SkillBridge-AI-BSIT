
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

    // POST request only
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Only POST requests are allowed."
        ]);

        exit;
    }

    require_once __DIR__ . "/../config/db.php";

    // Read JSON input
    $data = json_decode(file_get_contents("php://input"), true);

    $id = isset($data["id"]) ? (int) $data["id"] : 0;

    if ($id <= 0) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Valid career ID is required."
        ]);

        exit;
    }

    $conn->beginTransaction();

    // Check career exists
    $check = $conn->prepare(
        "SELECT id FROM careers WHERE id = ?"
    );

    $check->execute([$id]);

    if (!$check->fetch()) {

        $conn->rollBack();

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Career not found."
        ]);

        exit;
    }

    // Delete associated skills first
    $deleteSkills = $conn->prepare(
        "DELETE FROM skills WHERE career_id = ?"
    );

    $deleteSkills->execute([$id]);

    // Delete career
    $deleteCareer = $conn->prepare(
        "DELETE FROM careers WHERE id = ?"
    );

    $deleteCareer->execute([$id]);

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Career and associated skills deleted successfully.",
        "career_id" => $id
    ]);

} catch (Throwable $e) {

    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Delete Admin Career Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to delete career."
    ]);
}
?>
