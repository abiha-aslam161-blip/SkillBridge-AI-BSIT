
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", 0);
error_reporting(E_ALL);

try {

    // Check login session
    if (!isset($_SESSION["user_id"])) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Your session has expired. Please login again."
        ]);
        exit;
    }

    // Only POST requests are allowed
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);
        exit;
    }

    // Database connection
    require_once __DIR__ . "/../config/db.php";

    // Read JSON data
    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        throw new Exception("Invalid assessment data.");
    }

    // Get logged-in student's ID from PHP session
    $user_id = $_SESSION["user_id"];

    // Get assessment information
    $education = trim($input["education"] ?? "");
    $field = trim($input["field"] ?? "");
    $goal = trim($input["goal"] ?? "");
    $pace = trim($input["pace"] ?? "");

    $interests = $input["interests"] ?? [];
    $skills = $input["skills"] ?? [];

    // Validate required fields
    if (
        $education === "" ||
        $field === "" ||
        $goal === "" ||
        $pace === ""
    ) {
        throw new Exception("Please complete all required fields.");
    }

    if (!is_array($interests) || count($interests) === 0) {
        throw new Exception("Please select at least one interest.");
    }

    if (!is_array($skills)) {
        throw new Exception("Invalid skills selection.");
    }

    // Convert arrays into JSON strings for MySQL TEXT columns
    $interests_json = json_encode(
        $interests,
        JSON_UNESCAPED_UNICODE
    );

    $skills_json = json_encode(
        $skills,
        JSON_UNESCAPED_UNICODE
    );

    // Insert assessment into database
    $stmt = $conn->prepare(
        "INSERT INTO assessments
        (user_id, education, field, interests, current_skills, goal, pace)
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->execute([
        $user_id,
        $education,
        $field,
        $interests_json,
        $skills_json,
        $goal,
        $pace
    ]);

    // Success response
    echo json_encode([
        "success" => true,
        "message" => "Assessment saved successfully!",
        "assessment_id" => $conn->lastInsertId()
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Assessment Save Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to save assessment. Please try again."
    ]);
}

?>
