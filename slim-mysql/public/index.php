<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

// Database configuration
$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'booksdb';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: 'mysql';

// Create PDO connection
function getConnection(): PDO {
    global $dbHost, $dbPort, $dbName, $dbUser, $dbPass;
    
    $dsn = "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4";
    
    $maxRetries = 30;
    $retryDelay = 2;
    
    for ($i = 0; $i < $maxRetries; $i++) {
        try {
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
            return $pdo;
        } catch (PDOException $e) {
            if ($i < $maxRetries - 1) {
                sleep($retryDelay);
                continue;
            }
            throw $e;
        }
    }
    throw new Exception("Failed to connect to database after $maxRetries attempts");
}

// Initialize database
function initDatabase(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS books (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            author VARCHAR(255) NOT NULL,
            price DECIMAL(10, 2) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

// Create Slim app
$app = AppFactory::create();
$app->addErrorMiddleware(true, true, true);
$app->addBodyParsingMiddleware();

// Initialize database on startup
$pdo = getConnection();
initDatabase($pdo);

// Health check endpoint
$app->get('/health', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['status' => 'healthy']));
    return $response->withHeader('Content-Type', 'application/json');
});

// Get all books
$app->get('/api/books', function (Request $request, Response $response) {
    $pdo = getConnection();
    $stmt = $pdo->query("SELECT * FROM books ORDER BY id");
    $books = $stmt->fetchAll();
    
    $response->getBody()->write(json_encode($books));
    return $response->withHeader('Content-Type', 'application/json');
});

// Get a single book by ID
$app->get('/api/books/{id}', function (Request $request, Response $response, array $args) {
    $pdo = getConnection();
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = :id");
    $stmt->execute(['id' => $args['id']]);
    $book = $stmt->fetch();
    
    if (!$book) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $response->getBody()->write(json_encode($book));
    return $response->withHeader('Content-Type', 'application/json');
});

// Create a new book
$app->post('/api/books', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    
    if (!isset($data['title']) || !isset($data['author']) || !isset($data['price'])) {
        $response->getBody()->write(json_encode(['error' => 'Missing required fields: title, author, price']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $pdo = getConnection();
    $stmt = $pdo->prepare("INSERT INTO books (title, author, price) VALUES (:title, :author, :price)");
    $stmt->execute([
        'title' => $data['title'],
        'author' => $data['author'],
        'price' => $data['price']
    ]);
    
    $bookId = $pdo->lastInsertId();
    
    // Fetch the created book
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = :id");
    $stmt->execute(['id' => $bookId]);
    $book = $stmt->fetch();
    
    $response->getBody()->write(json_encode($book));
    return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
});

// Update a book
$app->put('/api/books/{id}', function (Request $request, Response $response, array $args) {
    $data = $request->getParsedBody();
    
    if (!isset($data['title']) || !isset($data['author']) || !isset($data['price'])) {
        $response->getBody()->write(json_encode(['error' => 'Missing required fields: title, author, price']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $pdo = getConnection();
    
    // Check if book exists
    $checkStmt = $pdo->prepare("SELECT id FROM books WHERE id = :id");
    $checkStmt->execute(['id' => $args['id']]);
    if (!$checkStmt->fetch()) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $stmt = $pdo->prepare("UPDATE books SET title = :title, author = :author, price = :price WHERE id = :id");
    $stmt->execute([
        'id' => $args['id'],
        'title' => $data['title'],
        'author' => $data['author'],
        'price' => $data['price']
    ]);
    
    // Fetch the updated book
    $stmt = $pdo->prepare("SELECT * FROM books WHERE id = :id");
    $stmt->execute(['id' => $args['id']]);
    $book = $stmt->fetch();
    
    $response->getBody()->write(json_encode($book));
    return $response->withHeader('Content-Type', 'application/json');
});

// Delete a book
$app->delete('/api/books/{id}', function (Request $request, Response $response, array $args) {
    $pdo = getConnection();
    
    // Check if book exists
    $checkStmt = $pdo->prepare("SELECT id FROM books WHERE id = :id");
    $checkStmt->execute(['id' => $args['id']]);
    if (!$checkStmt->fetch()) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = :id");
    $stmt->execute(['id' => $args['id']]);
    
    $response->getBody()->write(json_encode(['message' => 'Book deleted successfully']));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
