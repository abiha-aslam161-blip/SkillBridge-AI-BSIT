
<?php

$configFile = __DIR__ . "/db.credentials.php";

if (!file_exists($configFile)) {
    http_response_code(500);
    exit("Database configuration is missing.");
}

$dbConfig = require $configFile;

$host = $dbConfig["host"];
$dbname = $dbConfig["dbname"];
$username = $dbConfig["username"];
$password = $dbConfig["password"];

try {

    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    error_log($e->getMessage());
    http_response_code(500);
    exit("Database connection failed.");

}

?>
