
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

    // Only POST requests allowed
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

    if (!is_array($data)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Invalid JSON data."
        ]);

        exit;
    }

    // Career fields
    $id = isset($data["id"]) ? (int) $data["id"] : 0;
    $title = trim($data["title"] ?? "");
    $category = trim($data["category"] ?? "");
    $description = trim($data["description"] ?? "");
    $skills = $data["skills"] ?? [];

    // Validate career title
    if ($title === "") {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Career title is required."
        ]);

        exit;
    }

    // Validate skills
    if (!is_array($skills)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Skills must be provided as an array."
        ]);

        exit;
    }

    $allowedLevels = [
        "beginner",
        "intermediate",
        "advanced"
    ];

    $cleanSkills = [];

    foreach ($skills as $skill) {

        if (!is_array($skill)) {
            throw new Exception("Invalid skill format.");
        }

        $skillName = trim($skill["name"] ?? "");
        $importance = strtolower(
            trim($skill["importance"] ?? "beginner")
        );

        if ($skillName === "") {
            continue;
        }

        if (!in_array($importance, $allowedLevels, true)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Invalid skill importance level."
            ]);

            exit;
        }

        $cleanSkills[] = [
            "name" => $skillName,
            "importance" => $importance
        ];
    }

    // Start database transaction
    $conn->beginTransaction();

    if ($id > 0) {

        // Check whether career exists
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

        // Update existing career
        $stmt = $conn->prepare("
            UPDATE careers
            SET title = ?, category = ?, description = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $title,
            $category !== "" ? $category : null,
            $description !== "" ? $description : null,
            $id
        ]);

        // Replace existing skills
        $deleteSkills = $conn->prepare(
            "DELETE FROM skills WHERE career_id = ?"
        );

        $deleteSkills->execute([$id]);

        $careerId = $id;

    } else {

        // Insert new career
        $stmt = $conn->prepare("
            INSERT INTO careers (title, category, description)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([
            $title,
            $category !== "" ? $category : null,
            $description !== "" ? $description : null
        ]);

        $careerId = (int) $conn->lastInsertId();
    }

    // Insert career skills
    if (!empty($cleanSkills)) {

        $skillStmt = $conn->prepare("
            INSERT INTO skills (career_id, skill_name, importance)
            VALUES (?, ?, ?)
        ");

        foreach ($cleanSkills as $skill) {

            $skillStmt->execute([
                $careerId,
                $skill["name"],
                $skill["importance"]
            ]);
        }
    }

    // Complete transaction
    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => $id > 0
            ? "Career updated successfully."
            : "Career added successfully.",
        "career_id" => $careerId,
        "skills_saved" => count($cleanSkills)
    ]);

} catch (Throwable $e) {

    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Save Admin Career Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save career. Please check the data and try again."
    ]);
}
?>
