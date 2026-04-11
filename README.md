# laravel-api-scaffold

Opinionated Laravel 11 REST API boilerplate. Sanctum auth, unified response format, cursor/offset pagination, rate limiting, and API versioning.

[![Laravel](https://img.shields.io/badge/Laravel-11-red)](https://laravel.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

## Features

- Laravel Sanctum token authentication
- Unified JSON response format
- Cursor-based and offset pagination
- API versioning (`/api/v1/`, `/api/v2/`)
- Rate limiting: per-user and per-IP
- Request validation with translated error messages
- API Resource transformers
- `ForceJson` middleware
- Health check endpoint

## Standard Response Format

```json
// Success
{
  "success": true,
  "data": { ... },
  "meta": {
    "pagination": {
      "total": 100,
      "per_page": 20,
      "current_page": 1,
      "last_page": 5
    }
  }
}

// Error
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."],
    "password": ["Minimum 8 characters."]
  }
}
```

## API Reference

### Auth

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| POST | `/api/v1/auth/login` | — | Login → return token |
| POST | `/api/v1/auth/logout` | Bearer | Revoke token |
| POST | `/api/v1/auth/refresh` | Bearer | Refresh token |
| GET | `/api/v1/auth/me` | Bearer | Get current user |
| POST | `/api/v1/auth/forgot-password` | — | Send reset email |
| POST | `/api/v1/auth/reset-password` | — | Reset password |

### Users (example CRUD)

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/v1/users` | Bearer | List users |
| POST | `/api/v1/users` | Bearer+Admin | Create user |
| GET | `/api/v1/users/{id}` | Bearer | Get user |
| PUT | `/api/v1/users/{id}` | Bearer+Admin | Update user |
| DELETE | `/api/v1/users/{id}` | Bearer+Admin | Delete user |

### System

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/health` | — | Health check |
| GET | `/api/v1/ping` | — | API ping |

## Database Schema

```sql
-- Extended users table
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(255) NOT NULL UNIQUE,
    password        VARCHAR(255) NOT NULL,
    email_verified_at DATETIME,
    timezone        VARCHAR(50)  NOT NULL DEFAULT 'UTC',
    locale          VARCHAR(10)  NOT NULL DEFAULT 'en',
    last_login_at   DATETIME,
    last_login_ip   VARCHAR(45),
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    created_at      DATETIME,
    updated_at      DATETIME
) ENGINE=InnoDB;
```

## Project Structure

```
laravel-api-scaffold/
├── app/Http/
│   ├── Controllers/Api/V1/
│   │   ├── AuthController.php
│   │   └── UserController.php
│   ├── Middleware/
│   │   ├── ForceJson.php
│   │   └── SetLocale.php
│   └── Resources/
│       └── UserResource.php
├── app/Traits/
│   ├── ApiResponse.php
│   └── HasPagination.php
├── routes/api.php
└── config/api.php
```

## Related Projects

- [laravel-permission-rbac](https://github.com/kasidit-wansudon/laravel-permission-rbac)
- [laravel-multi-tenant](https://github.com/kasidit-wansudon/laravel-multi-tenant)

## License

MIT
