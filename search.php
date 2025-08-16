<?php
require_once 'secret.php';

header('Content-Type: application/json');

try {
    $searchText = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
    
    if (strlen($searchText) < 3) {
        throw new Exception('Введите минимум 3 символа для поиска');
    }
    
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($mysqli->connect_error) {
        throw new Exception("Ошибка подключения к MySQL: " . $mysqli->connect_error);
    }
    
    $searchText = $mysqli->real_escape_string($searchText);
    
    $query = "
        SELECT p.id, p.title, c.body 
        FROM posts p
        JOIN comments c ON p.id = c.post_id
        WHERE c.body LIKE '%$searchText%'
        ORDER BY p.id
    ";
    
    $result = $mysqli->query($query);
    
    if (!$result) {
        throw new Exception("Ошибка выполнения запроса: " . $mysqli->error);
    }
    
    $posts = [];
    while ($row = $result->fetch_assoc()) {
        $postId = $row['id'];
        
        if (!isset($posts[$postId])) {
            $posts[$postId] = [
                'title' => htmlspecialchars($row['title']),
                'comments' => []
            ];
        }
        
        $posts[$postId]['comments'][] = [
            'body' => htmlspecialchars($row['body'])
        ];
    }
    
    $mysqli->close();
    
    echo json_encode(array_values($posts));
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}