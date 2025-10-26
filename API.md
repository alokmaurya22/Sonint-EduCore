# Sonint EduCore API Documentation

## Overview
This is a RESTful API-only implementation. All endpoints return JSON responses.

## Interactive API Documentation

**Access Swagger UI:** 
- `/docs` or `/api/docs`

The Swagger UI provides interactive API testing with:
- Complete API endpoint documentation
- Try It Out functionality
- Request/response examples
- Schema definitions
- Authentication testing

## Base URL
```
http://localhost/Sonint-projects/Sonint_EduCore/public
```

## Response Format

### Success Response
```json
{
    "success": true,
    "message": "Success message",
    "data": {
        // Response data
    }
}
```

### Error Response
```json
{
    "success": false,
    "message": "Error message",
    "errors": {
        // Validation errors (optional)
    }
}
```

## Authentication

### Login
**POST** `/api/login`
```json
{
    "identifier": "username_or_email",
    "password": "your_password",
    "remember": false
}
```

**Response:**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "username": "admin",
            "email": "admin@example.com",
            "role": "admin"
        },
        "token": "session_id"
    }
}
```

### Logout
**POST** `/api/logout` (Protected)
**Headers:** Cookie-based session

### Get Profile
**GET** `/api/profile` (Protected)
**Response:**
```json
{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "username": "admin",
            "email": "admin@example.com",
            "role": "admin",
            "created_at": "2024-01-01 00:00:00"
        }
    }
}
```

## Password Management

### Forgot Password
**POST** `/api/forgot-password`
```json
{
    "email": "user@example.com"
}
```

### Reset Password
**POST** `/api/reset-password`
```json
{
    "token": "reset_token",
    "password": "new_password",
    "password_confirmation": "new_password"
}
```

### Change Password
**POST** `/api/change-password` (Protected)
```json
{
    "current_password": "old_password",
    "new_password": "new_password",
    "new_password_confirmation": "new_password"
}
```

## Health Check

### Get System Status
**GET** `/health`
```json
{
    "status": "healthy",
    "timestamp": "2024-01-01T00:00:00+00:00",
    "services": {
        "web": "running",
        "framework": "initialized"
    }
}
```

## Test Endpoints

### Test Route
**GET** `/test`
```json
{
    "message": "Routing system working!",
    "timestamp": "2024-01-01 00:00:00",
    "framework": "Sonint EduCore"
}
```

### API Test
**GET** `/api/test`
```json
{
    "success": true,
    "message": "API endpoint working",
    "data": {
        "framework": "Sonint EduCore",
        "version": "1.0.0",
        "timestamp": "2024-01-01T00:00:00+00:00"
    }
}
```

## Error Codes

- **200**: Success
- **400**: Bad Request (Validation errors)
- **401**: Unauthorized (Authentication required)
- **403**: Forbidden (Insufficient permissions)
- **404**: Not Found
- **500**: Internal Server Error

## Notes

- All endpoints return JSON
- No frontend/views included - pure API
- Session-based authentication
- CSRF protection removed for API usage
- API endpoints prefixed with `/api`

## Example Usage

### Using cURL

**Login:**
```bash
curl -X POST http://localhost/Sonint-projects/Sonint_EduCore/public/api/login \
  -H "Content-Type: application/json" \
  -d '{"identifier":"admin","password":"password"}'
```

**Get Profile (with cookie):**
```bash
curl -X GET http://localhost/Sonint-projects/Sonint_EduCore/public/api/profile \
  -b cookies.txt
```

### Using JavaScript/Fetch

```javascript
// Login
fetch('/api/login', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        identifier: 'admin',
        password: 'password'
    })
})
.then(res => res.json())
.then(data => console.log(data));

// Get Profile
fetch('/api/profile', {
    method: 'GET',
    credentials: 'include'
})
.then(res => res.json())
.then(data => console.log(data));
```

