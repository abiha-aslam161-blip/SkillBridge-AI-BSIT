
<?php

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
        throw new Exception("Invalid registration data.");
    }

    $name = trim($input["name"] ?? "");
    $email = strtolower(trim($input["email"] ?? ""));
    $password = $input["password"] ?? "";

    if ($name === "" || $email === "" || strlen($password) < 8) {
        throw new Exception("Please enter valid registration details.");
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare(
        "INSERT INTO users (name, email, password, role)
         VALUES (?, ?, ?, 'student')"
    );

    $stmt->execute([$name, $email, $passwordHash]);

    echo json_encode([
        "success" => true,
        "message" => "Registration successful!",
        "inserted_id" => $conn->lastInsertId(),
        "database" => $conn->query("SELECT DATABASE()")->fetchColumn(),
        "port" => $conn->query("SELECT @@port")->fetchColumn(),
        "total_users" => $conn->query("SELECT COUNT(*) FROM users")->fetchColumn()
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    error_log("Registration Error: " . $e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Registration failed: " . $e->getMessage()
    ]);
}

?>
