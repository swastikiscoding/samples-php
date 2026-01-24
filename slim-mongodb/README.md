# PHP Slim + MongoDB Books API - Keploy Sample

<p align="center">
  <img width="654" height="211" alt="image" src="https://github.com/user-attachments/assets/a13234d0-71fc-4cdb-856b-8362e17101ee" />
</p>

A sample Books REST API built with **PHP Slim Framework** and **MongoDB** database, demonstrating how to use **Keploy** for API testing through record and replay.

## 📚 Table of Contents

- [Prerequisites](#-prerequisites)
- [Book Schema](#-book-schema)
- [Quick Start with Docker](#-quick-start-with-docker)
- [Local Setup (Without Docker)](#-local-setup-without-docker)
- [API Endpoints](#-api-endpoints)
- [Keploy Integration](#-keploy-integration)
- [End-to-End Testing Guide](#-end-to-end-testing-guide)
- [Troubleshooting](#-troubleshooting)

## 📋 Prerequisites

### For Docker Setup
- [Docker](https://docs.docker.com/get-docker/) (v20.10+)
- [Docker Compose](https://docs.docker.com/compose/install/) (v2.0+)
- [Keploy](https://keploy.io/docs/server/installation/)

### For Local Setup
- PHP 8.1 or higher
- Composer
- MongoDB 7.0+
- PHP MongoDB Extension

## 📖 Book Schema

| Field  | Type    | Description                    |
|--------|---------|--------------------------------|
| id     | string  | MongoDB ObjectId (auto-gen)    |
| title  | string  | Book title                     |
| author | string  | Author name                    |
| price  | float   | Book price                     |

## 🚀 Quick Start with Docker

### 1. Clone the Repository

```bash
git clone https://github.com/swastikiscoding/samples-php.git
cd samples-php/slim-mongodb
```

### 2. Create Keploy Network

```bash
docker network create keploy-network
```

### 3. Start MongoDB Database

```bash
docker compose up mongodb -d
```

### 4. Build the Application

```bash
docker compose build app
```

### 5. Start Application with Keploy (Record Mode)

```bash
keploy record -c "docker compose up app" --container-name "slim-mongodb-app-1" -n keploy-network
```

### 6. Make API Calls to Record

Open a new terminal and run these commands:

```bash
# Create books
curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "The Go Programming Language", "author": "Alan Donovan", "price": 44.99}'

curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Clean Code", "author": "Robert C. Martin", "price": 39.99}'

curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Design Patterns", "author": "Gang of Four", "price": 54.99}'

# Get all books
curl http://localhost:8080/api/books

# Get a specific book (replace <BOOK_ID> with actual ID from previous response)
curl http://localhost:8080/api/books/<BOOK_ID>

# Update a book (replace <BOOK_ID> with actual ID)
curl -X PUT http://localhost:8080/api/books/<BOOK_ID> \
  -H "Content-Type: application/json" \
  -d '{"title": "The Go Programming Language", "author": "Alan Donovan & Brian Kernighan", "price": 49.99}'

# Delete a book (replace <BOOK_ID> with actual ID)
curl -X DELETE http://localhost:8080/api/books/<BOOK_ID>

# Health check
curl http://localhost:8080/health
```

> **Note**: MongoDB uses ObjectId format for IDs (e.g., `507f1f77bcf86cd799439011`). Copy the `id` from the POST response to use in subsequent requests.

### 7. Stop Recording

Press `Ctrl+C` in the terminal running Keploy to stop recording.

### 8. Run Tests (Replay Mode)

```bash
# Stop any running containers
docker compose down

# Run Keploy tests
keploy test -c "docker compose up app" --container-name "slim-mongodb-app-1" -n keploy-network
```

## 💻 Local Setup (Without Docker)

### 1. Install MongoDB

**Ubuntu/Debian:**
```bash
# Import MongoDB GPG key
curl -fsSL https://pgp.mongodb.com/server-7.0.asc | sudo gpg -o /usr/share/keyrings/mongodb-server-7.0.gpg --dearmor

# Add repository
echo "deb [ signed-by=/usr/share/keyrings/mongodb-server-7.0.gpg ] https://repo.mongodb.org/apt/ubuntu jammy/mongodb-org/7.0 multiverse" | sudo tee /etc/apt/sources.list.d/mongodb-org-7.0.list

# Install
sudo apt update
sudo apt install -y mongodb-org
sudo systemctl start mongod
```

**macOS (Homebrew):**
```bash
brew tap mongodb/brew
brew install mongodb-community@7.0
brew services start mongodb-community@7.0
```

### 2. Install PHP Dependencies

```bash
# Install PHP and extensions (Ubuntu/Debian)
sudo apt install php8.2-cli php8.2-dev php8.2-xml composer

# Install MongoDB PHP extension
sudo pecl install mongodb
echo "extension=mongodb.so" | sudo tee /etc/php/8.2/cli/conf.d/30-mongodb.ini

# Or on macOS
brew install php composer
pecl install mongodb
```

### 3. Install Project Dependencies

```bash
cd slim-mongodb
composer install
```

### 4. Configure Environment

```bash
export MONGO_URI=mongodb://localhost:27017
export DB_NAME=booksdb
```

### 5. Start the Application

```bash
composer start
# Or directly:
php -S localhost:8080 -t public
```

### 6. Record with Keploy (Local)

```bash
keploy record -c "php -S localhost:8080 -t public"
```

### 7. Make API calls (same as Docker section)

### 8. Run Tests

```bash
keploy test -c "php -S localhost:8080 -t public"
```

## 🔌 API Endpoints

| Method | Endpoint          | Description        | Request Body                                         |
|--------|-------------------|--------------------|------------------------------------------------------|
| GET    | `/health`         | Health check       | -                                                    |
| GET    | `/api/books`      | Get all books      | -                                                    |
| GET    | `/api/books/{id}` | Get book by ID     | -                                                    |
| POST   | `/api/books`      | Create a new book  | `{"title": "...", "author": "...", "price": 29.99}`  |
| PUT    | `/api/books/{id}` | Update a book      | `{"title": "...", "author": "...", "price": 29.99}`  |
| DELETE | `/api/books/{id}` | Delete a book      | -                                                    |

### Example Responses

**POST /api/books**
```json
{
  "title": "The Go Programming Language",
  "author": "Alan Donovan",
  "price": 44.99,
  "id": "507f1f77bcf86cd799439011"
}
```

**GET /api/books**
```json
[
  {
    "id": "507f1f77bcf86cd799439011",
    "title": "The Go Programming Language",
    "author": "Alan Donovan",
    "price": 44.99
  },
  {
    "id": "507f1f77bcf86cd799439012",
    "title": "Clean Code",
    "author": "Robert C. Martin",
    "price": 39.99
  }
]
```

## 🧪 Keploy Integration

### What is Keploy?

Keploy is an open-source API testing tool that automatically generates test cases and data mocks from real API calls. It works by:

1. **Recording**: Capturing API requests and responses during normal application usage
2. **Replaying**: Running the recorded tests against your application and validating responses

### Directory Structure After Recording

```
slim-mongodb/
├── keploy/
│   ├── test-set-0/
│   │   ├── tests/
│   │   │   ├── test-1.yaml
│   │   │   ├── test-2.yaml
│   │   │   └── ...
│   │   └── mocks/
│   │       ├── mock-1.yaml
│   │       └── ...
```

### Sample Test File (test-1.yaml)

```yaml
version: api.keploy.io/v1beta1
kind: Http
name: test-1
spec:
  metadata: {}
  req:
    method: POST
    proto_major: 1
    proto_minor: 1
    url: http://localhost:8080/api/books
    header:
      Content-Type: application/json
    body: '{"title": "The Go Programming Language", "author": "Alan Donovan", "price": 44.99}'
  resp:
    status_code: 201
    header:
      Content-Type: application/json
    body: '{"title":"The Go Programming Language","author":"Alan Donovan","price":44.99,"id":"..."}'
```

## 🧪 End-to-End Testing Guide

### Complete Testing Workflow

#### Step 1: Setup

```bash
# Clone and navigate
git clone https://github.com/swastikiscoding/samples-php.git
cd samples-php/slim-mongodb

# Create network
docker network create keploy-network
```

#### Step 2: Record Test Cases

```bash
# Start database
docker compose up mongodb -d

# Build app
docker compose build app

# Start recording
keploy record -c "docker compose up app" --container-name "slim-mongodb-app-1" -n keploy-network
```

#### Step 3: Generate Traffic

In a new terminal, create various scenarios:

```bash
# Scenario 1: Create multiple books
BOOK1=$(curl -s -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action", "author": "John Smith", "price": 35.99}')
echo "Created Book 1: $BOOK1"
BOOK1_ID=$(echo $BOOK1 | grep -o '"id":"[^"]*"' | cut -d'"' -f4)

BOOK2=$(curl -s -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Laravel Up & Running", "author": "Matt Stauffer", "price": 42.99}')
echo "Created Book 2: $BOOK2"
BOOK2_ID=$(echo $BOOK2 | grep -o '"id":"[^"]*"' | cut -d'"' -f4)

# Scenario 2: Read operations
curl http://localhost:8080/api/books
curl http://localhost:8080/api/books/$BOOK1_ID

# Scenario 3: Update operation
curl -X PUT http://localhost:8080/api/books/$BOOK1_ID \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action", "author": "John Smith", "price": 39.99}'

# Scenario 4: Delete operation
curl -X DELETE http://localhost:8080/api/books/$BOOK2_ID

# Scenario 5: Error cases (optional - for testing error handling)
curl http://localhost:8080/api/books/507f1f77bcf86cd799439999
curl http://localhost:8080/api/books/invalid-id
curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Incomplete Book"}'
```

#### Step 4: Stop Recording

Press `Ctrl+C` to stop Keploy recording.

#### Step 5: Run Tests

```bash
# Clean up containers
docker compose down

# Run tests
keploy test -c "docker compose up app" --container-name "slim-mongodb-app-1" -n keploy-network
```

### Expected Output

```
🐰 Keploy: Test Run Summary

Total tests: 9
Passed: 9
Failed: 0

Test Results:
✅ test-1: POST /api/books - PASSED
✅ test-2: POST /api/books - PASSED
✅ test-3: GET /api/books - PASSED
✅ test-4: GET /api/books/{id} - PASSED
✅ test-5: PUT /api/books/{id} - PASSED
✅ test-6: DELETE /api/books/{id} - PASSED
✅ test-7: GET /api/books/{id} (not found) - PASSED
✅ test-8: GET /api/books/{id} (invalid id) - PASSED
✅ test-9: POST /api/books (error) - PASSED

All tests passed! 🎉
```

## 🔧 Troubleshooting

### Common Issues

1. **Database Connection Failed**
   ```bash
   # Check if MongoDB is running
   docker compose ps
   
   # View MongoDB logs
   docker compose logs mongodb
   ```

2. **Port Already in Use**
   ```bash
   # Find process using port 8080
   lsof -i :8080
   
   # Kill the process or use a different port
   ```

3. **Keploy Network Issues**
   ```bash
   # Recreate the network
   docker network rm keploy-network
   docker network create keploy-network
   ```

4. **PHP MongoDB Extension Missing**
   ```bash
   # Check installed extensions
   php -m | grep -i mongo
   
   # Install missing extension
   sudo pecl install mongodb
   ```

5. **Invalid ObjectId Error**
   - MongoDB uses 24-character hexadecimal ObjectIds
   - Example valid ID: `507f1f77bcf86cd799439011`
   - Make sure to copy IDs from POST responses

### Debug Mode

Enable detailed logging by setting:
```bash
export DEBUG=true
```

## 📚 Resources

- [Keploy Documentation](https://keploy.io/docs/)
- [Slim Framework Documentation](https://www.slimframework.com/docs/v4/)
- [MongoDB PHP Library](https://www.mongodb.com/docs/php-library/current/)
- [MongoDB Documentation](https://www.mongodb.com/docs/)

## 🤝 Contributing

Feel free to contribute to this sample application by:
1. Forking the repository
2. Creating a feature branch
3. Submitting a pull request

## 📄 License

This project is licensed under the MIT License.

---

<p align="center">
  Made with ❤️ by the <a href="https://keploy.io">Keploy</a> community
</p>
