# Smart School ERP - Server Requirements

## Overview

This document outlines the server requirements and hosting recommendations for Smart School ERP deployment across different hosting environments.

## Minimum System Requirements

### Hardware Requirements

**Shared Hosting:**
- CPU: 1 vCPU or equivalent
- RAM: 512MB minimum, 1GB recommended
- Storage: 2GB available disk space
- Bandwidth: 10GB/month minimum

**VPS/Dedicated Server:**
- CPU: 2 vCPU cores minimum, 4 cores recommended
- RAM: 2GB minimum, 4GB recommended for 100+ users
- Storage: 20GB SSD minimum, 50GB recommended
- Bandwidth: Unmetered or 100GB/month minimum

### Software Requirements

**Web Server:**
- Apache 2.4+ with mod_rewrite enabled
- OR Nginx 1.18+ with PHP-FPM

**PHP:**
- Version: 8.0 or higher (8.1+ recommended)
- Memory Limit: 256MB minimum, 512MB recommended
- Max Execution Time: 60 seconds minimum
- Upload Max Filesize: 10MB minimum
- Post Max Size: 20MB minimum

**Database:**
- MySQL 8.0+ or MariaDB 10.4+
- InnoDB storage engine
- 100MB minimum database size allocation

**SSL Certificate:**
- Required for production deployment
- Let's Encrypt or commercial SSL certificate

## Required PHP Extensions

### Critical Extensions (Required)
- **PDO** - Database connectivity
- **PDO MySQL** - MySQL database support
- **mbstring** - Multi-byte string handling
- **JSON** - JSON data processing
- **cURL** - HTTP requests and payment gateways
- **GD** - Image processing and manipulation
- **OpenSSL** - Secure communications
- **Fileinfo** - File type detection

### Recommended Extensions
- **ZIP** - File compression and backups
- **Redis** - Caching and session storage
- **ImageMagick** - Advanced image processing
- **OPcache** - PHP performance optimization

## Hosting Environment Compatibility

### Shared Hosting (cPanel/Plesk)

**Supported Providers:**
- Bluehost, HostGator, SiteGround
- GoDaddy, Namecheap, A2 Hosting
- InMotion Hosting, DreamHost

**Requirements:**
- PHP 8.0+ support
- MySQL database access
- SSH access (preferred but not required)
- Cron job support
- SSL certificate support

**Limitations:**
- Limited server configuration control
- Shared resources may affect performance
- Some advanced features may be restricted

### VPS Hosting

**Recommended Providers:**
- DigitalOcean, Linode, Vultr
- AWS EC2, Google Cloud Compute
- Azure Virtual Machines

**Benefits:**
- Full server control
- Dedicated resources
- Custom configuration options
- Better performance and scalability

### Cloud Hosting

**Platform Support:**
- AWS (Elastic Beanstalk, EC2)
- Google Cloud Platform
- Microsoft Azure
- Heroku (with modifications)

## Performance Recommendations

### For Small Schools (< 100 users)

**Shared Hosting Configuration:**
- 1GB RAM allocation
- 2GB storage space
- Basic SSL certificate
- Daily backups

**Estimated Costs:** $5-15/month

### For Medium Schools (100-500 users)

**VPS Configuration:**
- 2 vCPU cores
- 4GB RAM
- 40GB SSD storage
- Load balancer (optional)
- Redis caching

**Estimated Costs:** $20-50/month

### For Large Schools (500+ users)

**Dedicated/Cloud Configuration:**
- 4+ vCPU cores
- 8GB+ RAM
- 100GB+ SSD storage
- Load balancer
- Database clustering
- CDN integration

**Estimated Costs:** $100-300/month

## Security Requirements

### SSL/TLS Configuration
- TLS 1.2 minimum, TLS 1.3 recommended
- Strong cipher suites
- HSTS headers enabled
- Secure cookie settings

### Firewall Configuration
- Block unnecessary ports
- Allow only HTTP (80), HTTPS (443), SSH (22)
- Rate limiting for login attempts
- DDoS protection (recommended)

### File Permissions
```bash
# Directories
find . -type d -exec chmod 755 {} \;

# Files
find . -type f -exec chmod 644 {} \;

# Sensitive files
chmod 600 .env
chmod 600 config/*.php

# Writable directories
chmod 755 public/uploads/
chmod 755 app/logs/
```

## Database Configuration

### MySQL/MariaDB Settings

**Minimum Configuration:**
```sql
-- Memory settings
innodb_buffer_pool_size = 128M
query_cache_size = 32M
tmp_table_size = 32M
max_heap_table_size = 32M

-- Connection settings
max_connections = 100
wait_timeout = 300
interactive_timeout = 300

-- Security settings
sql_mode = STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO
```

**Recommended Configuration:**
```sql
-- Memory settings (for 4GB RAM server)
innodb_buffer_pool_size = 2G
query_cache_size = 64M
tmp_table_size = 64M
max_heap_table_size = 64M

-- Performance settings
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
innodb_flush_method = O_DIRECT

-- Connection settings
max_connections = 200
wait_timeout = 600
interactive_timeout = 600
```

## Web Server Configuration

### Apache Configuration

**Virtual Host Example:**
```apache
<VirtualHost *:443>
    ServerName yourdomain.com
    DocumentRoot /var/www/html/smart-school-erp/public
    
    SSLEngine on
    SSLCertificateFile /path/to/certificate.crt
    SSLCertificateKeyFile /path/to/private.key
    
    <Directory /var/www/html/smart-school-erp/public>
        AllowOverride All
        Require all granted
        
        # Security headers
        Header always set X-Content-Type-Options nosniff
        Header always set X-Frame-Options DENY
        Header always set X-XSS-Protection "1; mode=block"
        Header always set Strict-Transport-Security "max-age=31536000"
    </Directory>
    
    # Deny access to sensitive files
    <FilesMatch "\.(env|log|ini|conf|sql|bak)$">
        Require all denied
    </FilesMatch>
    
    ErrorLog ${APACHE_LOG_DIR}/smart-school-erp_error.log
    CustomLog ${APACHE_LOG_DIR}/smart-school-erp_access.log combined
</VirtualHost>
```

### Nginx Configuration

**Server Block Example:**
```nginx
server {
    listen 443 ssl http2;
    server_name yourdomain.com;
    root /var/www/html/smart-school-erp/public;
    index index.php index.html;
    
    ssl_certificate /path/to/certificate.crt;
    ssl_certificate_key /path/to/private.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-RSA-AES256-GCM-SHA512:DHE-RSA-AES256-GCM-SHA512;
    
    # Security headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";
    add_header Strict-Transport-Security "max-age=31536000";
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        
        # Security
        fastcgi_param HTTP_PROXY "";
        fastcgi_read_timeout 300;
    }
    
    # Deny access to sensitive files
    location ~ /\.(env|log|ini|conf|sql|bak) {
        deny all;
    }
    
    # Static file caching
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

## Monitoring and Maintenance

### Required Monitoring
- Server resource usage (CPU, RAM, disk)
- Database performance and connections
- Application error rates
- Response times and availability
- SSL certificate expiration

### Maintenance Tasks

**Daily:**
- Database backups
- Log rotation
- Error monitoring

**Weekly:**
- Security updates
- Performance review
- Backup verification

**Monthly:**
- Full system backup
- Security audit
- Performance optimization

## Backup Strategy

### Database Backups
```bash
# Daily backup
mysqldump -u username -p database_name > backup_$(date +%Y%m%d).sql
gzip backup_$(date +%Y%m%d).sql

# Automated with retention
find /backup/path -name "*.sql.gz" -mtime +7 -delete
```

### File Backups
```bash
# Application files
tar -czf app_backup_$(date +%Y%m%d).tar.gz \
    --exclude='app/logs/*' \
    --exclude='public/uploads/temp/*' \
    /path/to/application

# Uploads only
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz public/uploads/
```

## Troubleshooting Common Issues

### Performance Issues
1. Enable OPcache
2. Optimize database queries
3. Implement Redis caching
4. Use CDN for static assets
5. Optimize images and assets

### Memory Issues
1. Increase PHP memory limit
2. Optimize database queries
3. Implement pagination
4. Use lazy loading
5. Clear old log files

### Security Issues
1. Keep software updated
2. Use strong passwords
3. Enable fail2ban
4. Regular security audits
5. Monitor access logs

## Support and Resources

### Documentation
- Official documentation
- API reference
- Troubleshooting guides

### Community Support
- GitHub issues
- Community forums
- Stack Overflow tags

### Professional Support
- Installation assistance
- Performance optimization
- Custom development
- Training and consultation

## Hosting Provider Recommendations

### Budget-Friendly Options
1. **SiteGround** - Excellent support, good performance
2. **A2 Hosting** - Fast servers, developer-friendly
3. **InMotion Hosting** - Reliable, good value

### Performance-Focused Options
1. **DigitalOcean** - Excellent VPS, developer tools
2. **Linode** - High performance, competitive pricing
3. **Vultr** - Global presence, SSD storage

### Enterprise Options
1. **AWS** - Scalable, comprehensive services
2. **Google Cloud** - Advanced analytics, AI integration
3. **Microsoft Azure** - Enterprise integration, hybrid cloud

Choose based on your budget, technical expertise, and scalability requirements.