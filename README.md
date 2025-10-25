# Sonint EduCore - Smart School ERP System

A comprehensive web-based ERP system designed for schools and coaching institutes to digitize their operations including admissions, attendance tracking, fee management, examinations, and teacher-parent communication.

## Features

- **Student Management**: Complete student lifecycle from admission to graduation
- **Attendance Tracking**: Digital attendance with reporting and analytics
- **Fee Management**: Online payment integration with automated receipts
- **Examination System**: Digital marksheets and performance analytics
- **Library Management**: Book catalog and inventory tracking
- **Multi-School Support**: Single system supporting multiple institutions
- **Role-Based Access**: Secure access control for different user types
- **Responsive Design**: Mobile-friendly interface using Bootstrap 5

## Technology Stack

- **Backend**: PHP 8+ with custom MVC framework
- **Database**: MySQL 8.0+ with PDO
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Architecture**: Modular MVC with dependency injection

## Project Structure

```
sonint-educore/
├── app/
│   ├── controllers/          # Application controllers
│   ├── models/              # Data models
│   ├── views/               # View templates
│   ├── config/              # Configuration files
│   └── core/                # Framework core classes
├── public/
│   ├── assets/              # CSS, JS, images
│   ├── uploads/             # User uploaded files
│   └── index.php            # Application entry point
├── database/
│   ├── migrations/          # Database migrations
│   └── seeds/               # Sample data
└── vendor/                  # Third-party packages
```

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd sonint-educore
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   # Edit .env file with your database credentials
   ```

3. **Set up web server**
   - Point document root to `public/` directory
   - Ensure mod_rewrite is enabled for Apache
   - PHP 8.0+ required

4. **Database setup**
   - Create MySQL database
   - Update database credentials in `.env`
   - Run migrations (to be implemented in task 2.1)

## Framework Components

### Core Classes

- **Autoloader**: PSR-4 compliant class autoloading
- **Container**: Dependency injection container with singleton support
- **Router**: RESTful routing with middleware support
- **Controller**: Base controller with common functionality
- **Model**: Active Record pattern with query builder
- **View**: Template engine with layout support
- **Database**: PDO wrapper with connection pooling
- **Request**: HTTP request handling and validation
- **QueryBuilder**: Fluent SQL query construction

### Key Features

- **Dependency Injection**: Automatic dependency resolution
- **Middleware Support**: Route-level and global middleware
- **Query Builder**: Fluent database query interface
- **Validation**: Built-in input validation system
- **Session Management**: Secure session handling
- **Error Handling**: Comprehensive exception handling

## Development

### Adding Routes

Routes are defined in `app/config/routes.php`:

```php
$router->get('/students', 'StudentController@index');
$router->post('/students', 'StudentController@store');
$router->get('/students/{id}', 'StudentController@show');
```

### Creating Controllers

Controllers extend the base Controller class:

```php
<?php
namespace App\Controllers;
use App\Core\Controller;

class StudentController extends Controller
{
    public function index()
    {
        $this->render('students/index', ['title' => 'Students']);
    }
}
```

### Creating Models

Models extend the base Model class:

```php
<?php
namespace App\Models;
use App\Core\Model;

class Student extends Model
{
    protected $table = 'students';
    protected $fillable = ['name', 'email', 'class_id'];
}
```

## Security Features

- Input validation and sanitization
- SQL injection prevention with prepared statements
- XSS protection with output escaping
- CSRF protection (to be implemented)
- Role-based access control
- Secure session management
- File upload validation

## Requirements

- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx with mod_rewrite
- PDO MySQL extension
- GD extension (for image processing)
- Composer (for future package management)

## License

This project is proprietary software developed for educational institutions.

## Support

For technical support and documentation, please contact the development team.