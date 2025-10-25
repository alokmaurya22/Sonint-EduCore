<?php

/**
 * Add password reset fields to users table
 * Adds password_reset_token and password_reset_expires fields for password reset functionality
 */

return new class {
    
    public function up($db): void
    {
        // Add password reset fields to users table
        $db->execute("
            ALTER TABLE users 
            ADD COLUMN password_reset_token VARCHAR(255) NULL AFTER locked_until,
            ADD COLUMN password_reset_expires TIMESTAMP NULL AFTER password_reset_token,
            ADD INDEX idx_password_reset_token (password_reset_token)
        ");
    }

    public function down($db): void
    {
        // Remove password reset fields from users table
        $db->execute("
            ALTER TABLE users 
            DROP INDEX idx_password_reset_token,
            DROP COLUMN password_reset_expires,
            DROP COLUMN password_reset_token
        ");
    }
};