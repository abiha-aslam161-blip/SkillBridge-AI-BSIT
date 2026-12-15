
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

    // Fetch assessment records with student information
    $stmt = $conn->query("
        SELECT
            a.id,
            a.user_id,
            u.name AS student_name,
            u.email AS student_email,
            a.education,
            a.field,
            a.interests,
            a.current_skills,
            a.goal,
            a.pace,
            a.created_at
        FROM assessments a
        INNER JOIN users u
            ON a.user_id = u.id
        ORDER BY a.id DESC
    ");

    $assessments = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "total_assessments" => count($assessments),
        "assessments" => $assessments
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Get Admin Assessments Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load assessment records."
    ]);
}
?>
