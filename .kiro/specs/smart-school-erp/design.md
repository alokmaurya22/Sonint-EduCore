# Design Document

## Overview

Sonint EduCore is a modular web-based ERP system built using PHP 8 with MVC architecture, MySQL database, and Bootstrap 5 frontend framework. The system provides comprehensive school management functionality through role-based interfaces, ensuring scalability and maintainability for educational institutions.

## Architecture

### System Architecture Pattern
- **MVC (Model-View-Controller)** pattern for clear separation of concerns
- **Modular design** with independent modules for each functional area
- **Multi-tenant architecture** supporting multiple schools on single instance
- **RESTful API design** for frontend-backend communication

### Technology Stack
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript (ES6+)
- **Backend**: PHP 8.x with OOP principles
- **Database**: MySQL 8.0+ with InnoDB engine
- **Web Server**: Apache/Nginx with mod_rewrite
- **Session Management**: PHP native sessions with database storage

### Directory Structure
```
sonint-educore/
├── app/
│   ├── controllers/
│   ├── models/
│   ├── views/
│   └── config/
├── public/
│   ├── assets/
│   ├── uploads/
│   └── index.php
├── database/
│   ├── migrations/
│   └── seeds/
└── vendor/
```

## Components and Interfaces

### Core Framework Components

#### 1. Router Component
- **Purpose**: Handle URL routing and request dispatching
- **Implementation**: Custom PHP router with route caching
- **Features**: 
  - RESTful route definitions
  - Middleware support for authentication
  - Parameter validation and sanitization

#### 2. Authentication Manager
- **Purpose**: Handle user authentication and session management
- **Implementation**: 
  - Password hashing using PHP's `password_hash()`
  - JWT tokens for API authentication
  - Role-based access control (RBAC)
- **Security Features**:
  - Account lockout after failed attempts
  - Session timeout management
  - CSRF protection

#### 3. Database Manager
- **Purpose**: Handle database connections and query execution
- **Implementation**: PDO with prepared statements
- **Features**:
  - Connection pooling
  - Query builder for complex operations
  - Transaction management

### Module-Specific Components

#### 1. Student Management Module
```php
interface StudentRepositoryInterface {
    public function create(array $studentData): Student;
    public function findById(int $id): ?Student;
    public function findByFilters(array $filters): array;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function promote(int $id, int $newClassId): bool;
}
```

#### 2. Attendance Module
```php
interface AttendanceServiceInterface {
    public function markAttendance(int $studentId, string $date, string $status): bool;
    public function bulkUpload(string $csvPath): array;
    public function generateMonthlyReport(int $classId, string $month): array;
    public function getAttendanceStats(int $studentId, string $period): array;
}
```

#### 3. Fee Management Module
```php
interface PaymentGatewayInterface {
    public function initiatePayment(array $paymentData): string;
    public function verifyPayment(string $transactionId): bool;
    public function generateReceipt(int $transactionId): string;
}
```

#### 4. Examination Module
```php
interface ExamManagerInterface {
    public function createExamSchedule(array $examData): Exam;
    public function validateScheduleConflicts(array $schedule): array;
    public function inputMarks(int $examId, int $studentId, array $marks): bool;
    public function generateMarksheet(int $studentId, int $examId): string;
    public function calculateRankings(int $examId): array;
}
```

## Data Models

### Database Schema Design

#### Core Tables

**users**
```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'parent', 'student') NOT NULL,
    school_id INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_school_role (school_id, role),
    INDEX idx_email (email)
);
```

**schools**
```sql
CREATE TABLE schools (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    code VARCHAR(20) UNIQUE NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    subscription_status ENUM('active', 'suspended', 'expired') DEFAULT 'active',
    setup_fee_paid BOOLEAN DEFAULT FALSE,
    monthly_fee DECIMAL(10,2) DEFAULT 500.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**students**
```sql
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    admission_number VARCHAR(50) UNIQUE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    class_id INT,
    section_id INT,
    roll_number INT,
    photo_path VARCHAR(255),
    guardian_name VARCHAR(200),
    guardian_phone VARCHAR(20),
    guardian_email VARCHAR(100),
    address TEXT,
    admission_date DATE NOT NULL,
    status ENUM('active', 'transferred', 'graduated', 'dropped') DEFAULT 'active',
    school_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (school_id) REFERENCES schools(id),
    INDEX idx_school_class (school_id, class_id),
    INDEX idx_admission_number (admission_number)
);
```

**attendance**
```sql
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT,
    teacher_id INT,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'leave', 'late') NOT NULL,
    remarks TEXT,
    marked_by INT NOT NULL,
    school_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (marked_by) REFERENCES users(id),
    UNIQUE KEY unique_student_date (student_id, attendance_date),
    INDEX idx_school_date (school_id, attendance_date)
);
```

**fees**
```sql
CREATE TABLE fees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    fee_type ENUM('tuition', 'exam', 'transport', 'library', 'other') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending', 'paid', 'overdue', 'waived') DEFAULT 'pending',
    school_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    INDEX idx_school_status (school_id, status),
    INDEX idx_due_date (due_date)
);
```

**transactions**
```sql
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    fee_id INT NOT NULL,
    transaction_id VARCHAR(100) UNIQUE NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash', 'upi', 'gpay', 'paytm', 'bank_transfer') NOT NULL,
    payment_status ENUM('pending', 'success', 'failed', 'refunded') NOT NULL,
    gateway_response JSON,
    receipt_path VARCHAR(255),
    processed_at TIMESTAMP,
    school_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (fee_id) REFERENCES fees(id),
    INDEX idx_transaction_id (transaction_id),
    INDEX idx_school_status (school_id, payment_status)
);
```

### Entity Relationships

```mermaid
erDiagram
    SCHOOLS ||--o{ USERS : contains
    SCHOOLS ||--o{ STUDENTS : enrolls
    USERS ||--o| STUDENTS : "student profile"
    STUDENTS ||--o{ ATTENDANCE : records
    STUDENTS ||--o{ FEES : owes
    FEES ||--o{ TRANSACTIONS : pays
    STUDENTS ||--o{ EXAM_RESULTS : achieves
    CLASSES ||--o{ STUDENTS : contains
    EXAMS ||--o{ EXAM_RESULTS : generates
```

## Error Handling

### Exception Hierarchy
```php
abstract class EduCoreException extends Exception {}

class ValidationException extends EduCoreException {}
class AuthenticationException extends EduCoreException {}
class AuthorizationException extends EduCoreException {}
class DatabaseException extends EduCoreException {}
class PaymentException extends EduCoreException {}
class FileUploadException extends EduCoreException {}
```

### Error Response Format
```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Invalid input data",
        "details": {
            "field": "email",
            "reason": "Invalid email format"
        }
    },
    "timestamp": "2024-01-15T10:30:00Z"
}
```

### Logging Strategy
- **Application Logs**: PHP error logs with custom formatters
- **Audit Logs**: User actions and system events in database
- **Performance Logs**: Query execution times and response metrics
- **Security Logs**: Authentication attempts and access violations

## Testing Strategy

### Unit Testing
- **Framework**: PHPUnit 10.x
- **Coverage**: Minimum 80% code coverage for business logic
- **Focus Areas**:
  - Model validation and business rules
  - Service layer functionality
  - Utility functions and helpers

### Integration Testing
- **Database Testing**: In-memory SQLite for fast test execution
- **API Testing**: HTTP client testing for REST endpoints
- **Payment Gateway**: Mock implementations for testing

### Frontend Testing
- **Framework**: Jest for JavaScript unit tests
- **UI Testing**: Selenium WebDriver for end-to-end testing
- **Responsive Testing**: Cross-browser and device compatibility

### Performance Testing
- **Load Testing**: Apache JMeter for concurrent user simulation
- **Database Performance**: Query optimization and indexing validation
- **Caching Strategy**: Redis/Memcached for session and query caching

## Security Considerations

### Data Protection
- **Input Validation**: Server-side validation for all user inputs
- **SQL Injection Prevention**: Prepared statements and parameterized queries
- **XSS Protection**: Output encoding and Content Security Policy
- **File Upload Security**: Type validation and virus scanning

### Authentication & Authorization
- **Password Policy**: Minimum complexity requirements
- **Session Security**: Secure session configuration and regeneration
- **Role-Based Access**: Granular permissions per module
- **API Security**: Rate limiting and request throttling

### Data Privacy
- **GDPR Compliance**: Data anonymization and deletion capabilities
- **Audit Trail**: Complete logging of data access and modifications
- **Backup Security**: Encrypted database backups
- **Multi-tenancy**: Complete data isolation between schools

## Deployment Architecture

### Production Environment
- **Web Server**: Nginx with PHP-FPM
- **Database**: MySQL 8.0 with master-slave replication
- **Caching**: Redis for session storage and query caching
- **File Storage**: Local storage with backup to cloud (AWS S3/Google Cloud)

### Scalability Considerations
- **Horizontal Scaling**: Load balancer with multiple application servers
- **Database Sharding**: School-based data partitioning
- **CDN Integration**: Static asset delivery optimization
- **Microservices Migration**: Future modular service extraction

### Monitoring & Maintenance
- **Application Monitoring**: New Relic or similar APM tools
- **Database Monitoring**: Query performance and connection pooling
- **Automated Backups**: Daily database and file system backups
- **Health Checks**: Endpoint monitoring and alerting system