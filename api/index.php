<?php
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Servera index.html om man går till /
if ($path === '/' || $path === '') {
    header('Content-Type: text/html');
    readfile('index.html');
    exit;
}

function respond(int $status, mixed $data): void {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function loadTodos(): array {
    if (!file_exists('todos.json')) {
        file_put_contents('todos.json', '[]');
    }
    $data = json_decode(file_get_contents('todos.json'), true);
    return $data ?? [];
}

// GET /todos  →  hämta alla todos
if ($method === 'GET' && $path === '/todos') {
    respond(200, loadTodos());
}

// POST /todos  →  lägg till en todo
if ($method === 'POST' && $path === '/todos') {
    $body  = json_decode(file_get_contents('php://input'), true);
    $todos = loadTodos();

    if (empty($body['task'])) {
        respond(400, ['error' => 'task är obligatoriskt']);
    }

    $lastId = count($todos) > 0 ? end($todos)['id'] : 0;

    $new = [
        'id'   => $lastId + 1,
        'task' => $body['task'],
        'done' => false
    ];

    $todos[] = $new;
    file_put_contents('todos.json', json_encode($todos, JSON_PRETTY_PRINT));
    respond(201, $new);
}

// DELETE /todos/{id}  →  ta bort en todo
preg_match('#^/todos/(\d+)$#', $path, $matches);
$id = $matches[1] ?? null;

if ($method === 'DELETE' && $id) {
    $todos    = loadTodos();
    $filtered = array_filter($todos, fn($t) => $t['id'] != $id);

    if (count($filtered) === count($todos)) {
        respond(404, ['error' => 'Todo hittades inte']);
    }

    file_put_contents('todos.json', json_encode(array_values($filtered), JSON_PRETTY_PRINT));
    respond(200, ['deleted' => (int)$id]);
}

// Inget matchade
respond(404, ['error' => 'Route not found']);