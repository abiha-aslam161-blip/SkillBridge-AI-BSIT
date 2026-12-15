
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

ini_set("display_errors", 0);
error_reporting(E_ALL);

try {

    require_once __DIR__ . "/../config/db.php";

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);
        exit;
    }

    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        throw new Exception("Invalid login data.");
    }

    $email = strtolower(trim($input["email"] ?? ""));
    $password = $input["password"] ?? "";

    if ($email === "" || $password === "") {
        throw new Exception("Please enter email and password.");
    }

    // Find user in database
    $stmt = $conn->prepare(
        "SELECT id, name, email, password, role
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    $stmt->execute([$email]);

    $user = $stmt->fetch();

    // Verify account and password
    if (!$user || !password_verify($password, $user["password"])) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "message" => "Incorrect email or password."
        ]);
        exit;
    }

    // Create login session
    session_regenerate_id(true);

    $_SESSION["user_id"] = $user["id"];
    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["user_role"] = $user["role"];

    echo json_encode([
        "success" => true,
        "message" => "Login successful!",
        "name" => $user["name"],
        "email" => $user["email"],
        "role" => $user["role"],
        "redirect" => ($user["role"] === "admin") ? "admin.html": "assessment.html"
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Login Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Login failed. Please try again."
    ]);
}

?>
