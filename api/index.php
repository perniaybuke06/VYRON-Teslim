
<?php

header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../config/database.php";

try {

    $databaseName = $pdo->query("SELECT DATABASE()")->fetchColumn();

    $response = [
        "success" => true,
        "application" => "VYRON",
        "message" => "API ve veritabanı bağlantısı başarılı!",
        "database" => $databaseName,
        "version" => "1.0.0"
    ];

    http_response_code(200);

} catch (PDOException $e) {

    $response = [
        "success" => false,
        "message" => "Veritabanı işlemi başarısız."
    ];

    http_response_code(500);
}

echo json_encode(
    $response,
    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
);

