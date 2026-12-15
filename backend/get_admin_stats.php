
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", 0);

try {

    // Admin security check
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

    // Total registered students
    $students = $conn->query(
        "SELECT COUNT(*) FROM users WHERE role = 'student'"
    )->fetchColumn();

    // Total careers
    $careers = $conn->query(
        "SELECT COUNT(*) FROM careers"
    )->fetchColumn();

    // Total skills
    $skills = $conn->query(
        "SELECT COUNT(*) FROM skills"
    )->fetchColumn();

    // Total learning resources
    $resources = $conn->query(
        "SELECT COUNT(*) FROM resources"
    )->fetchColumn();

    // Total submitted assessments
    $assessments = $conn->query(
        "SELECT COUNT(*) FROM assessments"
    )->fetchColumn();

    echo json_encode([
        "success" => true,
        "statistics" => [
            "students" => (int) $students,
            "careers" => (int) $careers,
            "skills" => (int) $skills,
            "resources" => (int) $resources,
            "assessments" => (int) $assessments
        ]
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Admin Statistics Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load admin statistics."
    ]);
}

?>
