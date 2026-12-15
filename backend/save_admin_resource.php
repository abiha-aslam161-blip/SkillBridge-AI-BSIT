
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

    if (!is_array($data)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Invalid JSON data."
        ]);

        exit;
    }

    $id = isset($data["id"]) ? (int) $data["id"] : 0;

    $title = trim($data["title"] ?? "");
    $category = trim($data["category"] ?? "");
    $url = trim($data["url"] ?? "");
    $description = trim($data["description"] ?? "");

    // Validate title
    if ($title === "") {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Resource title is required."
        ]);

        exit;
    }

    // Validate URL if provided
    if ($url !== "" && !filter_var($url, FILTER_VALIDATE_URL)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please provide a valid resource URL."
        ]);

        exit;
    }

    if ($url !== "") {
        $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? "");

        if (!in_array($scheme, ["http", "https"], true)) {
            http_response_code(400);

            echo json_encode([
                "success" => false,
                "message" => "Only HTTP and HTTPS URLs are allowed."
            ]);

            exit;
        }
    }

    $category = $category !== "" ? $category : null;
    $url = $url !== "" ? $url : null;
    $description = $description !== "" ? $description : null;

    if ($id > 0) {

        // Check existing resource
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

        // Update resource
        $stmt = $conn->prepare("
            UPDATE resources
            SET title = ?,
                category = ?,
                url = ?,
                description = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $title,
            $category,
            $url,
            $description,
            $id
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Resource updated successfully.",
            "resource_id" => $id
        ]);

    } else {

        // Insert new resource
        $stmt = $conn->prepare("
            INSERT INTO resources
                (title, category, url, description)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $title,
            $category,
            $url,
            $description
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Resource added successfully.",
            "resource_id" => (int) $conn->lastInsertId()
        ]);
    }

} catch (Throwable $e) {

    error_log("Save Admin Resource Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to save resource."
    ]);
}
?>
