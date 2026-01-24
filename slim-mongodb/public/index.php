<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use MongoDB\Client;
use MongoDB\Collection;
use MongoDB\BSON\ObjectId;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

// Database configuration
$mongoUri = getenv('MONGO_URI') ?: 'mongodb://localhost:27017';
$dbName = getenv('DB_NAME') ?: 'booksdb';

// Create MongoDB connection
function getCollection(): Collection {
    global $mongoUri, $dbName;
    
    $maxRetries = 30;
    $retryDelay = 2;
    
    for ($i = 0; $i < $maxRetries; $i++) {
        try {
            $client = new Client($mongoUri);
            // Test connection
            $client->listDatabases();
            return $client->selectDatabase($dbName)->selectCollection('books');
        } catch (Exception $e) {
            if ($i < $maxRetries - 1) {
                sleep($retryDelay);
                continue;
            }
            throw $e;
        }
    }
    throw new Exception("Failed to connect to MongoDB after $maxRetries attempts");
}

// Helper function to convert MongoDB document to array
function documentToArray($document): array {
    if ($document === null) {
        return [];
    }
    
    $arr = (array) $document;
    if (isset($arr['_id'])) {
        $arr['id'] = (string) $arr['_id'];
        unset($arr['_id']);
    }
    return $arr;
}

// Create Slim app
$app = AppFactory::create();
$app->addErrorMiddleware(true, true, true);
$app->addBodyParsingMiddleware();

// Health check endpoint
$app->get('/health', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['status' => 'healthy']));
    return $response->withHeader('Content-Type', 'application/json');
});

// Get all books
$app->get('/api/books', function (Request $request, Response $response) {
    $collection = getCollection();
    $cursor = $collection->find([], ['sort' => ['_id' => 1]]);
    
    $books = [];
    foreach ($cursor as $document) {
        $books[] = documentToArray($document);
    }
    
    $response->getBody()->write(json_encode($books));
    return $response->withHeader('Content-Type', 'application/json');
});

// Get a single book by ID
$app->get('/api/books/{id}', function (Request $request, Response $response, array $args) {
    $collection = getCollection();
    
    try {
        $objectId = new ObjectId($args['id']);
    } catch (Exception $e) {
        $response->getBody()->write(json_encode(['error' => 'Invalid book ID format']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $document = $collection->findOne(['_id' => $objectId]);
    
    if (!$document) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $response->getBody()->write(json_encode(documentToArray($document)));
    return $response->withHeader('Content-Type', 'application/json');
});

// Create a new book
$app->post('/api/books', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    
    if (!isset($data['title']) || !isset($data['author']) || !isset($data['price'])) {
        $response->getBody()->write(json_encode(['error' => 'Missing required fields: title, author, price']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $collection = getCollection();
    
    $book = [
        'title' => $data['title'],
        'author' => $data['author'],
        'price' => (float) $data['price']
    ];
    
    $result = $collection->insertOne($book);
    $book['id'] = (string) $result->getInsertedId();
    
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
    
    try {
        $objectId = new ObjectId($args['id']);
    } catch (Exception $e) {
        $response->getBody()->write(json_encode(['error' => 'Invalid book ID format']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $collection = getCollection();
    
    // Check if book exists
    $existing = $collection->findOne(['_id' => $objectId]);
    if (!$existing) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $updateData = [
        'title' => $data['title'],
        'author' => $data['author'],
        'price' => (float) $data['price']
    ];
    
    $collection->updateOne(
        ['_id' => $objectId],
        ['$set' => $updateData]
    );
    
    // Fetch the updated book
    $document = $collection->findOne(['_id' => $objectId]);
    
    $response->getBody()->write(json_encode(documentToArray($document)));
    return $response->withHeader('Content-Type', 'application/json');
});

// Delete a book
$app->delete('/api/books/{id}', function (Request $request, Response $response, array $args) {
    try {
        $objectId = new ObjectId($args['id']);
    } catch (Exception $e) {
        $response->getBody()->write(json_encode(['error' => 'Invalid book ID format']));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    
    $collection = getCollection();
    
    // Check if book exists
    $existing = $collection->findOne(['_id' => $objectId]);
    if (!$existing) {
        $response->getBody()->write(json_encode(['error' => 'Book not found']));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
    
    $collection->deleteOne(['_id' => $objectId]);
    
    $response->getBody()->write(json_encode(['message' => 'Book deleted successfully']));
    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
