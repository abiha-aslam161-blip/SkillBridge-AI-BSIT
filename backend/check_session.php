
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", 0);

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);
    exit;
}

$userRole = strtolower(trim($_SESSION["user_role"] ?? ""));

if ($userRole !== "admin") {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Access denied.",
        "current_role" => $userRole
    ]);
    exit;
}

echo json_encode([
    "success" => true,
    "message" => "Admin access verified.",
    "admin" => [
        "id" => $_SESSION["user_id"],
        "name" => $_SESSION["user_name"],
        "email" => $_SESSION["user_email"],
        "role" => $userRole
    ]
]);

?>
