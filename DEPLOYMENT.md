# Smart School ERP - Deployment Guide

## Overview

This guide provides comprehensive instructions for deploying Smart School ERP in various environments, from shared hosting to dedicated servers.

## System Requirements

### Minimum Requirements

- **PHP**: 8.0 or higher
- **MySQL**: 8.0 or higher (or MariaDB 10.4+)
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **Memory**: 128MB PHP memory limit
- **Storage**: 500MB free disk space
- **SSL Certificate**: Recommended for production

### Required PHP Extensions

- PDO and PDO MySQL
- mbstring
- JSON
- cURL
- GD
- OpenSSL
- Fileinfo

### Optional but Recommended

- Redis (for caching)
- OPcache (for performance)
- ImageMagick (for advanced image processing)
- ZIP (for backups)

## Pre-Deployment Checklist

1. **System Requirements Check**
   ```bash
   php check-requirements.php
   ```

2. **File Permissions**
   - Ensure web server can write to:
     - `public/uploads/`
     - `database/`
     - `app/logs/`

3. **Database Setup**
   - Create MySQL database
   - Create database user with appropriate privileges
   - Note connection details

4. **SSL Certificate**
   - Obtain and install SSL certificate
   - Configure HTTPS redirects

## Deployment Methods

### Method 1: Automated Installation (Recommended)

1. **Upload Files**
   - Upload all files to your web server
   - Ensure `public/` directory is your document root

2. **Run Web Installer**
   - Navigate to `http://yourdomain.com/setup-wizard.php`
   - Follow the step-by-step installation process
   - The wizard will:
     - Check system requirements
     - Configure database connection
     - Set up application settings
     - Create database tables
     - Generate sample data

3. **Complete Setup**
   - Remove or rename `setup-wizard.php` for security
   - Access your application at `http://yourdomain.com`

### Method 2: Command Line Installation

1. **Upload Files**
   - Upload all files to your web server

2. **Run CLI Installer**
   ```bash
   php install.php install
   ```

3. **Follow Prompts**
   - Enter database configuration
   - Configure application settings
   - Choose whether to create sample data

### Method 3: Manual Installation

1. **Upload Files**
   - Upload all files to your web server

2. **Create Configuration**
   - Copy `.env.example` to `.env`
   - Edit `.env` with your settings:
   ```env
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=your_database_name
   DB_USERNAME=your_db_user
   DB_PASSWORD=your_db_password
   
   APP_NAME=Smart School ERP
   APP_URL=https://yourdomain.com
   APP_ENV=production
   APP_KEY=your_generated_key
   JWT_SECRET=your_jwt_secret
   
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=your_email@gmail.com
   MAIL_PASSWORD=your_app_password
   MAIL_FROM_ADDRESS=noreply@yourdomain.com
   ```

3. **Run Migrations**
   ```bash
   php migrate.php migrate
   ```

4. **Create Sample Data (Optional)**
   ```bash
   php install.php sample-data
   ```

## Environment-Specific Configurations

### Shared Hosting (cPanel)

1. **File Structure**
   ```
   public_html/
   ├── .htaccess
   ├── index.php
   ├── assets/
   └── uploads/
   
   private/ (outside public_html)
   ├── app/
   ├── database/
   ├── .env
   └── other files
   ```

2. **Update Paths**
   - Modify `public/index.php` to point to correct app directory
   - Update `.htaccess` if needed

3. **Database Configuration**
   - Use cPanel database wizard
   - Note the database prefix if required
   - Update `.env` with full database name (usually `username_dbname`)

4. **File Permissions**
   - Set directories to 755
   - Set files to 644
   - Set uploads directory to 777 (or 755 if possible)

### VPS/Dedicated Server

1. **Web Server Configuration**

   **Apache Virtual Host:**
   ```apache
   <VirtualHost *:80>
       ServerName yourdomain.com
       DocumentRoot /var/www/html/smart-school-erp/public
       
       <Directory /var/www/html/smart-school-erp/public>
           AllowOverride All
           Require all granted
       </Directory>
       
       ErrorLog ${APACHE_LOG_DIR}/smart-school-erp_error.log
       CustomLog ${APACHE_LOG_DIR}/smart-school-erp_access.log combined
   </VirtualHost>
   ```

   **Nginx Configuration:**
   ```nginx
   server {
       listen 80;
       server_name yourdomain.com;
       root /var/www/html/smart-school-erp/public;
       index index.php index.html;
       
       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }
       
       location ~ \.php$ {
           fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
           fastcgi_index index.php;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
       }
       
       location ~ /\.ht {
           deny all;
       }
   }
   ```

2. **SSL Configuration**
   - Use Let's Encrypt or commercial SSL
   - Configure HTTPS redirects
   - Update `APP_URL` in `.env` to use HTTPS

3. **Performance Optimization**
   - Enable OPcache
   - Configure Redis for caching
   - Set up log rotation
   - Configure backup scripts

### Docker Deployment

1. **Create Dockerfile**
   ```dockerfile
   FROM php:8.0-apache
   
   # Install dependencies
   RUN apt-get update && apt-get install -y \
       libpng-dev \
       libjpeg-dev \
       libfreetype6-dev \
       zip \
       unzip
   
   # Install PHP extensions
   RUN docker-php-ext-configure gd --with-freetype --with-jpeg
   RUN docker-php-ext-install pdo pdo_mysql gd
   
   # Copy application
   COPY . /var/www/html/
   
   # Set permissions
   RUN chown -R www-data:www-data /var/www/html/
   RUN chmod -R 755 /var/www/html/
   
   EXPOSE 80
   ```

2. **Create docker-compose.yml**
   ```yaml
   version: '3.8'
   services:
     app:
       build: .
       ports:
         - "80:80"
       volumes:
         - ./public/uploads:/var/www/html/public/uploads
       environment:
         - DB_HOST=db
         - DB_DATABASE=educore
         - DB_USERNAME=root
         - DB_PASSWORD=password
       depends_on:
         - db
   
     db:
       image: mysql:8.0
       environment:
         - MYSQL_ROOT_PASSWORD=password
         - MYSQL_DATABASE=educore
       volumes:
         - mysql_data:/var/lib/mysql
   
   volumes:
     mysql_data:
   ```

## Post-Deployment Steps

### Security Hardening

1. **Remove Installation Files**
   ```bash
   rm setup-wizard.php
   rm install.php
   rm check-requirements.php
   ```

2. **Secure File Permissions**
   ```bash
   find . -type f -exec chmod 644 {} \;
   find . -type d -exec chmod 755 {} \;
   chmod 600 .env
   ```

3. **Configure Web Server Security**
   - Disable directory browsing
   - Hide sensitive files (.env, .git, etc.)
   - Set up fail2ban for brute force protection

4. **Database Security**
   - Use strong passwords
   - Limit database user privileges
   - Enable SSL for database connections

### Performance Optimization

1. **Enable Caching**
   - Configure OPcache
   - Set up Redis for session storage
   - Enable browser caching

2. **Optimize Database**
   - Regular maintenance and optimization
   - Monitor slow queries
   - Set up proper indexing

3. **Monitor Resources**
   - Set up monitoring for CPU, memory, disk usage
   - Configure log rotation
   - Monitor application performance

### Backup Strategy

1. **Database Backups**
   ```bash
   # Daily backup script
   mysqldump -u username -p database_name > backup_$(date +%Y%m%d).sql
   ```

2. **File Backups**
   ```bash
   # Backup uploads and configuration
   tar -czf backup_files_$(date +%Y%m%d).tar.gz public/uploads .env
   ```

3. **Automated Backups**
   - Set up cron jobs for regular backups
   - Store backups in secure, off-site location
   - Test backup restoration regularly

## Troubleshooting

### Common Issues

1. **Database Connection Errors**
   - Check database credentials in `.env`
   - Verify database server is running
   - Check firewall settings

2. **File Permission Errors**
   - Ensure web server can write to required directories
   - Check SELinux settings if applicable

3. **PHP Errors**
   - Check PHP error logs
   - Verify required extensions are installed
   - Check memory limits

4. **Performance Issues**
   - Enable OPcache
   - Optimize database queries
   - Check server resources

### Log Files

- **Application Logs**: `app/logs/`
- **Web Server Logs**: `/var/log/apache2/` or `/var/log/nginx/`
- **PHP Logs**: `/var/log/php/`
- **Database Logs**: `/var/log/mysql/`

## Maintenance

### Regular Tasks

1. **Weekly**
   - Check application logs for errors
   - Monitor disk space usage
   - Review security logs

2. **Monthly**
   - Update system packages
   - Optimize database tables
   - Review backup integrity

3. **Quarterly**
   - Security audit
   - Performance review
   - Update documentation

### Updates

1. **Application Updates**
   - Backup current installation
   - Test updates in staging environment
   - Apply updates during maintenance window
   - Run database migrations if needed

2. **System Updates**
   - Keep PHP and web server updated
   - Update SSL certificates
   - Monitor security advisories

## Support

For deployment assistance or issues:

1. Check the troubleshooting section
2. Review application logs
3. Consult the documentation
4. Contact technical support

## Default Credentials

After installation, use these default credentials (change immediately):

- **Admin**: admin / admin123
- **Teacher**: john.smith / teacher123  
- **Student**: alice.johnson / student123

**Important**: Change all default passwords immediately after first login for security.