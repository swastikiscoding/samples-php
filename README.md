# PHP Slim Framework Samples with Keploy

<p align="center">
  <img width="654" height="211" alt="image" src="https://github.com/user-attachments/assets/706f0911-40b3-4e75-a014-5987b9cdf25a" />
</p>

<p align="center">
  <b>Sample PHP Slim Framework applications demonstrating Keploy's API testing capabilities</b>
</p>

<p align="center">
  <a href="https://keploy.io">Website</a> •
  <a href="https://keploy.io/docs">Documentation</a> •
  <a href="https://github.com/keploy/keploy">GitHub</a> •
  <a href="https://discord.gg/keploy">Discord</a>
</p>

---

## 📚 Overview

This repository contains sample **Books REST API** applications built with **PHP Slim Framework** and different databases. Each sample demonstrates how to use **Keploy** to automatically record and replay API tests without writing any test code.

## 🎯 What is Keploy?

Keploy is an open-source, no-code testing platform that:
- **Records** API calls and database queries automatically
- **Replays** them as test cases without manual intervention
- **Generates** mocks for external dependencies
- Works with **any language or framework** - no SDK needed!

## 📦 Available Samples

| Sample | Database | Description | Link |
|--------|----------|-------------|------|
| **slim-postgres** | PostgreSQL | Books API with PostgreSQL database | [View](./slim-postgres/) |
| **slim-mysql** | MySQL | Books API with MySQL database | [View](./slim-mysql/) |
| **slim-mongodb** | MongoDB | Books API with MongoDB database | [View](./slim-mongodb/) |

## 📖 Book Schema

All samples use the same Book entity:

| Field  | Type    | Description                              |
|--------|---------|------------------------------------------|
| id     | integer/string | Auto-generated ID (ObjectId for MongoDB) |
| title  | string  | Book title                               |
| author | string  | Author name                              |
| price  | decimal/float | Book price                          |

## 🔌 API Endpoints

All samples implement the same REST API:

| Method | Endpoint          | Description        |
|--------|-------------------|--------------------|
| GET    | `/health`         | Health check       |
| GET    | `/api/books`      | Get all books      |
| GET    | `/api/books/{id}` | Get book by ID     |
| POST   | `/api/books`      | Create a new book  |
| PUT    | `/api/books/{id}` | Update a book      |
| DELETE | `/api/books/{id}` | Delete a book      |

## 🚀 Quick Start

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) (v20.10+)
- [Docker Compose](https://docs.docker.com/compose/install/) (v2.0+)
- [Keploy](https://keploy.io/docs/server/installation/)

### Choose Your Database

```bash
# Clone the repository
git clone https://github.com/swastikiscoding/samples-php.git
cd samples-php

# Navigate to your preferred sample
cd slim-postgres   # For PostgreSQL
# OR
cd slim-mysql      # For MySQL
# OR
cd slim-mongodb    # For MongoDB
```

### Run with Keploy (Record Mode)

```bash
# Create Keploy network
docker network create keploy-network

# Start the database
docker compose up <db-service> -d

# Build the app
docker compose build app

# Start recording with Keploy
keploy record -c "docker compose up app" --container-name "<container-name>" -n keploy-network
```

### Make API Calls

```bash
# Create a book
curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "The Go Programming Language", "author": "Alan Donovan", "price": 44.99}'

# Get all books
curl http://localhost:8080/api/books

# Get a specific book
curl http://localhost:8080/api/books/1

# Update a book
curl -X PUT http://localhost:8080/api/books/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "The Go Programming Language", "author": "Alan Donovan & Brian Kernighan", "price": 49.99}'

# Delete a book
curl -X DELETE http://localhost:8080/api/books/1
```

### Run Tests (Replay Mode)

```bash
# Stop recording (Ctrl+C), then run tests
docker compose down
keploy test -c "docker compose up app" --container-name "<container-name>" -n keploy-network
```

## 🧪 End-to-End Testing Workflow

### Step 1: Setup Environment

```bash
cd samples-php/slim-postgres  # or slim-mysql or slim-mongodb
docker network create keploy-network
```

### Step 2: Start Recording

```bash
docker compose up postgres -d  # or mysql or mongodb
docker compose build app
keploy record -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
```

### Step 3: Generate Test Scenarios

```bash
# Create books
curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action", "author": "John Smith", "price": 35.99}'

curl -X POST http://localhost:8080/api/books \
  -H "Content-Type: application/json" \
  -d '{"title": "Laravel Up & Running", "author": "Matt Stauffer", "price": 42.99}'

# Read operations
curl http://localhost:8080/api/books
curl http://localhost:8080/api/books/1

# Update operation
curl -X PUT http://localhost:8080/api/books/1 \
  -H "Content-Type: application/json" \
  -d '{"title": "PHP 8 in Action (2nd Edition)", "author": "John Smith", "price": 39.99}'

# Delete operation
curl -X DELETE http://localhost:8080/api/books/2

# Error handling tests
curl http://localhost:8080/api/books/999
```

### Step 4: Stop and Test

```bash
# Press Ctrl+C to stop recording
docker compose down

# Run the recorded tests
keploy test -c "docker compose up app" --container-name "slim-postgres-app-1" -n keploy-network
```

### Expected Output

```
🐰 Keploy: Test Run Summary

Total tests: 7
Passed: 7
Failed: 0

Test Results:
✅ test-1: POST /api/books - PASSED
✅ test-2: POST /api/books - PASSED
✅ test-3: GET /api/books - PASSED
✅ test-4: GET /api/books/1 - PASSED
✅ test-5: PUT /api/books/1 - PASSED
✅ test-6: DELETE /api/books/2 - PASSED
✅ test-7: GET /api/books/999 - PASSED

All tests passed! 🎉
```

## 📁 Project Structure

```
samples-php/
├── README.md                 # This file
├── slim-postgres/
│   ├── public/
│   │   └── index.php         # Application entry point
│   ├── composer.json         # PHP dependencies
│   ├── Dockerfile            # Container configuration
│   ├── docker-compose.yml    # Multi-container setup
│   └── README.md             # PostgreSQL sample documentation
├── slim-mysql/
│   ├── public/
│   │   └── index.php
│   ├── composer.json
│   ├── Dockerfile
│   ├── docker-compose.yml
│   └── README.md
└── slim-mongodb/
    ├── public/
    │   └── index.php
    ├── composer.json
    ├── Dockerfile
    ├── docker-compose.yml
    └── README.md
```

## 🛠 Technology Stack

- **Language**: PHP 8.2
- **Framework**: Slim Framework 4.x
- **Databases**: 
  - PostgreSQL 15
  - MySQL 8.0
  - MongoDB 7.0
- **Container**: Docker & Docker Compose
- **Testing**: Keploy (no-code testing platform)

## 💡 Why Use Keploy?

| Traditional Testing | Keploy Testing |
|---------------------|----------------|
| Write test cases manually | Tests generated automatically |
| Create mock data | Mocks captured from real calls |
| Maintain test suites | Tests update with API changes |
| High development time | Zero additional code |
| Language/framework specific | Works with any stack |

## 🔧 Local Development (Without Docker)

Each sample can also run locally. See individual README files for:
- Installing PHP and required extensions
- Setting up the database locally
- Running the application without Docker
- Using Keploy in local mode

## 🤝 Contributing

We welcome contributions! Here's how you can help:

1. **Fork** the repository
2. **Create** a feature branch (`git checkout -b feature/amazing-feature`)
3. **Commit** your changes (`git commit -m 'Add amazing feature'`)
4. **Push** to the branch (`git push origin feature/amazing-feature`)
5. **Open** a Pull Request

### Contribution Ideas

- Add more database variants (Redis, SQLite, etc.)
- Implement additional API features (pagination, filtering)
- Add gRPC examples
- Create video tutorials/GIFs
- Improve documentation

## 📚 Resources

- [Keploy Documentation](https://keploy.io/docs/)
- [Slim Framework Documentation](https://www.slimframework.com/docs/v4/)
- [PHP Documentation](https://www.php.net/docs.php)

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## ⭐ Star History

If you find these samples helpful, please give us a star! ⭐

---

<p align="center">
  Made with ❤️ by the <a href="https://keploy.io">Keploy</a> community
</p>

<p align="center">
  <a href="https://github.com/keploy/keploy">
    <img src="https://img.shields.io/github/stars/keploy/keploy?style=social" alt="GitHub stars">
  </a>
  <a href="https://discord.gg/keploy">
    <img src="https://img.shields.io/discord/925262226626719845?label=Discord&logo=discord&logoColor=white" alt="Discord">
  </a>
</p>
