# PHP Slim + PostgreSQL Books API - Keploy Sample

<p align="center">
  <img width="654" height="211" alt="image" src="https://github.com/user-attachments/assets/4f7a1f4d-8583-4a04-ae4b-dd0810d2b927" />
</p>

A sample Books REST API built with **PHP Slim Framework** and **PostgreSQL** database, demonstrating how to use **Keploy** for API testing through record and replay.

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
- PostgreSQL 15+
- PHP Extensions: `pdo`, `pdo_pgsql`

## 📖 Book Schema

| Field  | Type    | Description          |
|--------|---------|----------------------|
| id     | integer | Auto-generated ID    |
| title  | string  | Book title           |
| author | string  | Author name          |
| price  | decimal | Book price           |

## 🚀 Quick Start with Docker

### 1. Clone the Repository

```bash
git clone https://github.com/swastikiscoding/samples-php.git
cd samples-php/slim-postgres
```

### 2. Create Keploy Network

```bash
docker network create keploy-network
```

### 3. Start PostgreSQL Database

```bash
docker compose up postgres -d
```

### 4. Build the Application

```bash
docker compose build app
```

### 5. Start Application with Keploy (Record Mode)

```bash
keploy record -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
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

# Get a specific book
curl http://localhost:8080/api/books/1

# Update a book
curl -X PUT http://localhost:8080/api/books/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "The Go Programming Language", "author": "Alan Donovan & Brian Kernighan", "price": 49.99}'

# Delete a book
curl -X DELETE http://localhost:8080/api/books/3

# Health check
curl http://localhost:8080/health
```

### 7. Stop Recording

Press `Ctrl+C` in the terminal running Keploy to stop recording.

### 8. Run Tests (Replay Mode)

```bash
# Stop any running containers
docker compose down

# Run Keploy tests
keploy test -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
```

## 💻 Local Setup (Without Docker)

### 1. Install PostgreSQL

**Ubuntu/Debian:**
```bash
sudo apt update
sudo apt install postgresql postgresql-contrib
```

**macOS (Homebrew):**
```bash
brew install postgresql@15
brew services start postgresql@15
```

### 2. Setup Database

```bash
# Connect to PostgreSQL
sudo -u postgres psql

# Create database and user
CREATE DATABASE booksdb;
CREATE USER bookuser WITH PASSWORD 'bookpass';
GRANT ALL PRIVILEGES ON DATABASE booksdb TO bookuser;
\q
```

### 3. Install PHP Dependencies

```bash
# Install PHP and extensions (Ubuntu/Debian)
sudo apt install php8.2-cli php8.2-pdo php8.2-pgsql composer

# Or on macOS
brew install php composer
```

### 4. Install Project Dependencies

```bash
cd slim-postgres
composer install
```

### 5. Configure Environment

```bash
export DB_HOST=localhost
export DB_PORT=5432
export DB_NAME=booksdb
export DB_USER=bookuser
export DB_PASS=bookpass
```

### 6. Start the Application

```bash
composer start
# Or directly:
php -S localhost:8080 -t public
```

### 7. Record with Keploy (Local)

```bash
keploy record -c "php -S localhost:8080 -t public"
```

### 8. Make API calls (same as Docker section)

### 9. Run Tests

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

## 🧪 Keploy Integration

### What is Keploy?

Keploy is an open-source API testing tool that automatically generates test cases and data mocks from real API calls. It works by:

1. **Recording**: Capturing API requests and responses during normal application usage
2. **Replaying**: Running the recorded tests against your application and validating responses

### Directory Structure After Recording

```
slim-postgres/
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
    body: '{"id":1,"title":"The Go Programming Language","author":"Alan Donovan","price":"44.99"}'
```

## 🧪 End-to-End Testing Guide

### Complete Testing Workflow

#### Step 1: Setup

```bash
# Clone and navigate
git clone https://github.com/swastikiscoding/samples-php.git
cd samples-php/slim-postgres

# Create network
docker network create keploy-network
```

#### Step 2: Record Test Cases

```bash
# Start database
docker compose up postgres -d

# Build app
docker compose build app

# Start recording
keploy record -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
```

#### Step 3: Generate Traffic

In a new terminal, create various scenarios:

```bash
# Scenario 1: Create multiple books
curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action", "author": "John Smith", "price": 35.99}'

curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Laravel Up & Running", "author": "Matt Stauffer", "price": 42.99}'

# Scenario 2: Read operations
curl http://localhost:8080/api/books
curl http://localhost:8080/api/books/1

# Scenario 3: Update operation
curl -X PUT http://localhost:8080/api/books/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action", "author": "John Smith", "price": 39.99}'

# Scenario 4: Delete operation
curl -X DELETE http://localhost:8080/api/books/2

# Scenario 5: Error cases (optional - for testing error handling)
curl http://localhost:8080/api/books/999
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
keploy test -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
```

### Expected Output

```
🐰 Keploy: Test Run Summary

Total tests: 8
Passed: 8
Failed: 0

Test Results:
✅ test-1: POST /api/books - PASSED
✅ test-2: POST /api/books - PASSED
✅ test-3: GET /api/books - PASSED
✅ test-4: GET /api/books/1 - PASSED
✅ test-5: PUT /api/books/1 - PASSED
✅ test-6: DELETE /api/books/2 - PASSED
✅ test-7: GET /api/books/999 - PASSED
✅ test-8: POST /api/books (error) - PASSED

All tests passed! 🎉
```

## 🔧 Troubleshooting

### Common Issues

1. **Database Connection Failed**
   ```bash
   # Check if PostgreSQL is running
   docker compose ps
   
   # View PostgreSQL logs
   docker compose logs postgres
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

4. **PHP Extensions Missing**
   ```bash
   # Check installed extensions
   php -m | grep -i pdo
   
   # Install missing extensions (Ubuntu)
   sudo apt install php8.2-pgsql
   ```

### Debug Mode

Enable detailed logging by setting:
```bash
export DEBUG=true
```

## 📚 Resources

- [Keploy Documentation](https://keploy.io/docs/)
- [Slim Framework Documentation](https://www.slimframework.com/docs/v4/)
- [PostgreSQL Documentation](https://www.postgresql.org/docs/)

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
