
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

    $user_id = $_SESSION["user_id"];

    $stmt = $conn->prepare("
        SELECT
            id,
            education,
            field,
            interests,
            current_skills,
            goal,
            pace
        FROM assessments
        WHERE user_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([$user_id]);

    $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assessment) {
        echo json_encode([
            "success" => false,
            "message" => "No assessment found."
        ]);
        exit;
    }

    $assessment["interests"] =
        json_decode($assessment["interests"], true) ?? [];

    $assessment["skills"] =
        json_decode($assessment["current_skills"], true) ?? [];

    unset($assessment["current_skills"]);

    echo json_encode([
        "success" => true,
        "assessment" => $assessment
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Get Assessment Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load assessment."
    ]);
}
?>
