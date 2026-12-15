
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
    $query = "
        SELECT
            c.id,
            c.title,
            c.category,
            c.description,
            s.id AS skill_id,
            s.skill_name,
            s.importance
        FROM careers c
        LEFT JOIN skills s ON c.id = s.career_id
        ORDER BY c.id ASC, s.id ASC
    ";

    $stmt = $conn->query($query);
    $rows = $stmt->fetchAll();

    $careers = [];

    foreach ($rows as $row) {
        $id = $row["id"];

        if (!isset($careers[$id])) {
            $careers[$id] = [
                "id" => $id,
                "name" => $row["title"],
                "interest" => $row["category"] ?? "",
                "description" => $row["description"] ?? "",
                "skills" => [],
                "skillDetails" => []
            ];
        }

        if ($row["skill_id"] !== null) {
            $careers[$id]["skills"][] = $row["skill_name"];

            $careers[$id]["skillDetails"][] = [
                "id" => $row["skill_id"],
                "name" => $row["skill_name"],
                "importance" => $row["importance"]
            ];
        }
    }

    echo json_encode([
        "success" => true,
        "careers" => array_values($careers)
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load careers."
    ]);
}
