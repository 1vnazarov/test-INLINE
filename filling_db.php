<?php
require_once 'secret.php';

header('Content-Type: application/json');

function importFromApi(mysqli $mysqli, string $apiUrl, string $query, callable $bindCallback): int
{
    $jsonData = file_get_contents($apiUrl);
    if ($jsonData === false) {
        throw new Exception("Не удалось получить данные с API");
    }

    $items = json_decode($jsonData, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Ошибка декодирования JSON: " . json_last_error_msg());
    }

    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса: " . $mysqli->error);
    }

    $insertedCount = 0;
    foreach ($items as $item) {
        $bindCallback($stmt, $item);

        if (!$stmt->execute()) {
            error_log("Ошибка вставки данных: " . $stmt->error);
            continue;
        }
        $insertedCount++;
    }

    $stmt->close();

    return $insertedCount;
}

try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($mysqli->connect_error) {
        throw new Exception("Ошибка подключения к MySQL: " . $mysqli->connect_error);
    }

    $mysqli->query("SET FOREIGN_KEY_CHECKS = 0");
    $mysqli->query("TRUNCATE TABLE comments");
    $mysqli->query("TRUNCATE TABLE posts");
    $mysqli->query("SET FOREIGN_KEY_CHECKS = 1");

    $postsCount = importFromApi(
        $mysqli,
        'https://jsonplaceholder.typicode.com/posts',
        "INSERT INTO posts (id, user_id, title, body) VALUES (?, ?, ?, ?)",
        function ($stmt, $item) {
            $stmt->bind_param(
                "iiss",
                $item['id'],
                $item['userId'],
                $item['title'],
                $item['body']
            );
        }
    );

    $commentsCount = importFromApi(
        $mysqli,
        'https://jsonplaceholder.typicode.com/comments',
        "INSERT INTO comments (id, post_id, name, email, body) VALUES (?, ?, ?, ?, ?)",
        function ($stmt, $item) {
            $stmt->bind_param(
                "iisss",
                $item['id'],
                $item['postId'],
                $item['name'],
                $item['email'],
                $item['body']
            );
        }
    );

    $mysqli->close();

    http_response_code(201);
    echo json_encode([
        'posts_count' => $postsCount,
        'comments_count' => $commentsCount
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
