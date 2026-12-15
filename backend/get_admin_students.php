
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

    require_once __DIR__ . "/../config/db.php";

    // Fetch students only. Never return password fields.
    $stmt = $conn->query("
        SELECT
            id,
            name,
            email,
            created_at
        FROM users
        WHERE role = 'student'
        ORDER BY id DESC
    ");

    $students = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "total_students" => count($students),
        "students" => $students
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Get Admin Students Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load students."
    ]);
}
?>
