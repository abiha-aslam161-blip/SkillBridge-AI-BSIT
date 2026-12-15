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

    $sql = "
        SELECT
            c.id,
            c.title,
            c.category,
            c.description,
            c.created_at,
            s.id AS skill_id,
            s.skill_name,
            s.importance
        FROM careers c
        LEFT JOIN skills s
            ON c.id = s.career_id
        ORDER BY c.id DESC, s.id ASC
    ";

    $stmt = $conn->query($sql);

    $rows = $stmt->fetchAll();

    $careers = [];

    foreach ($rows as $row) {

        $careerId = $row["id"];

        if (!isset($careers[$careerId])) {

            $careers[$careerId] = [
                "id" => (int) $careerId,
                "title" => $row["title"],
                "category" => $row["category"],
                "description" => $row["description"],
                "skills" => []
            ];
        }

        if ($row["skill_id"] !== null) {

            $careers[$careerId]["skills"][] = [
                "id" => (int) $row["skill_id"],
                "name" => $row["skill_name"],
                "importance" => $row["importance"]
            ];
        }
    }

    echo json_encode([
        "success" => true,
        "careers" => array_values($careers)
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Get Admin Careers Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load careers."
    ]);
}
?>