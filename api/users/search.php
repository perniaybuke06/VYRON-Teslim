
<?php

/**
 * VYRON - Kullanıcı Arama API
 * Endpoint: GET /api/users/search.php?q=test
 */

require_once __DIR__ . "/../../includes/response.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");

    sendResponse(405, [
        "success" => false,
        "message" => "Geçersiz istek yöntemi."
    ]);
}

try {

    require_once __DIR__ . "/../../config/database.php";
    require_once __DIR__ . "/../../includes/auth.php";
    require_once __DIR__ . "/../../includes/permissions.php";

    $user = getAuthenticatedUser($pdo);

    if (!$user) {
        sendResponse(401, [
            "success" => false,
            "message" => "Geçersiz oturum."
        ]);
    }

    if (!hasPermission($pdo, $user["id"], "users.view")) {
        sendResponse(403, [
            "success" => false,
            "message" => "Kullanıcı arama yetkiniz yok."
        ]);
    }

    if (isset($_GET["q"]) && !is_string($_GET["q"])) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz arama değeri."
        ]);
    }

    $search = trim($_GET["q"] ?? "");
    $status = $_GET["status"] ?? "";

    if (mb_strlen($search) > 190) {
        sendResponse(422, [
            "success" => false,
            "message" => "Arama metni çok uzun."
        ]);
    }

    if (!in_array($status, ["", "0", "1"], true)) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz durum filtresi."
        ]);
    }

    $page = filter_var(
        $_GET["page"] ?? 1,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 100000]]
    );

    $limit = filter_var(
        $_GET["limit"] ?? 25,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 100]]
    );

    if ($page === false || $limit === false) {
        sendResponse(422, [
            "success" => false,
            "message" => "Geçersiz sayfalama bilgisi."
        ]);
    }

    $offset = ($page - 1) * $limit;

    $where = " WHERE deleted_at IS NULL";
    $params = [];

    if ($search !== "") {

        $where .= " AND (
            username LIKE :search1 ESCAPE '!'
            OR email LIKE :search2 ESCAPE '!'
            OR first_name LIKE :search3 ESCAPE '!'
            OR last_name LIKE :search4 ESCAPE '!'
        )";

        $escaped = strtr($search, [
            "!" => "!!",
            "%" => "!%",
            "_" => "!_"
        ]);

        $value = "%" . $escaped . "%";

        $params["search1"] = $value;
        $params["search2"] = $value;
        $params["search3"] = $value;
        $params["search4"] = $value;
    }

    if ($status !== "") {
        $where .= " AND status = :status";
        $params["status"] = (int) $status;
    }

    // Toplam eşleşen kullanıcı sayısı
    $countQuery = $pdo->prepare(
        "SELECT COUNT(*) FROM users" . $where
    );

    $countQuery->execute($params);

    $total = (int) $countQuery->fetchColumn();

    // Kullanıcı sonuçları
    $sql = "SELECT
                id,
                username,
                email,
                first_name,
                last_name,
                status,
                created_at,
                last_login_at
            FROM users";

    $sql .= $where;
    $sql .= " ORDER BY id DESC";
    $sql .= " LIMIT :limit OFFSET :offset";

    $query = $pdo->prepare($sql);

    foreach ($params as $key => $value) {

        $query->bindValue(
            ":" . $key,
            $value,
            is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
        );
    }

    $query->bindValue(
        ":limit",
        $limit,
        PDO::PARAM_INT
    );

    $query->bindValue(
        ":offset",
        $offset,
        PDO::PARAM_INT
    );

    $query->execute();

    $users = $query->fetchAll(PDO::FETCH_ASSOC);

    sendResponse(200, [
        "success" => true,
        "message" => "Arama tamamlandı.",
        "search" => $search,
        "total" => $total,
        "page" => $page,
        "limit" => $limit,
        "total_pages" => (int) ceil($total / $limit),
        "users" => $users
    ]);

} catch (Throwable $e) {

    error_log("VYRON Users Search: " . $e->getMessage());

    sendResponse(500, [
        "success" => false,
        "message" => "Sunucu hatası oluştu."
    ]);
}

