 
<?php

/**
 * VYRON - Ortak API yanıt sistemi
 */

function sendResponse(int $status, array $data): void
{
    header("Content-Type: application/json; charset=UTF-8");
    header("Cache-Control: no-store");

    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}
