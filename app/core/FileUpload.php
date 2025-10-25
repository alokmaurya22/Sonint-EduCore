<?php

namespace App\Core;

use Exception;

/**
 * File Upload Handler
 * Handles file uploads with validation, security checks, and storage
 */
class FileUpload
{
    private $allowedTypes;
    private $maxSize;
    private $uploadPath;

    public function __construct()
    {
        $this->allowedTypes = explode(',', $_ENV['ALLOWED_FILE_TYPES'] ?? 'jpg,jpeg,png,pdf,doc,docx');
        $this->maxSize = $this->parseSize($_ENV['MAX_UPLOAD_SIZE'] ?? '10M');
        $this->uploadPath = __DIR__ . '/../../public/uploads/';
        
        // Ensure upload directory exists
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
    }

    /**
     * Upload a file
     */
    public function upload(array $file, string $directory = '', array $options = []): array
    {
        // Validate file
        $this->validateFile($file, $options);
        
        // Generate unique filename
        $filename = $this->generateFilename($file['name'], $options);
        
        // Create directory if it doesn't exist
        $targetDir = $this->uploadPath . $directory;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $targetPath = $targetDir . '/' . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception('Failed to move uploaded file');
        }
        
        // Handle image resizing if needed
        if (isset($options['resize']) && $this->isImage($file['name'])) {
            $this->resizeImage($targetPath, $options['resize']);
        }
        
        return [
            'filename' => $filename,
            'path' => $directory . '/' . $filename,
            'full_path' => $targetPath,
            'size' => $file['size'],
            'type' => $file['type']
        ];
    }

    /**
     * Upload multiple files
     */
    public function uploadMultiple(array $files, string $directory = '', array $options = []): array
    {
        $results = [];
        
        foreach ($files as $file) {
            if (is_array($file) && isset($file['tmp_name'])) {
                $results[] = $this->upload($file, $directory, $options);
            }
        }
        
        return $results;
    }

    /**
     * Validate uploaded file
     */
    private function validateFile(array $file, array $options = []): void
    {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception($this->getUploadErrorMessage($file['error']));
        }
        
        // Check file size
        $maxSize = $options['max_size'] ?? $this->maxSize;
        if ($file['size'] > $maxSize) {
            throw new Exception('File size exceeds maximum allowed size of ' . $this->formatSize($maxSize));
        }
        
        // Check file type
        $allowedTypes = $options['allowed_types'] ?? $this->allowedTypes;
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowedTypes)) {
            throw new Exception('File type not allowed. Allowed types: ' . implode(', ', $allowedTypes));
        }
        
        // Check MIME type for additional security
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowedMimes = $this->getAllowedMimeTypes($allowedTypes);
        if (!in_array($mimeType, $allowedMimes)) {
            throw new Exception('Invalid file type detected');
        }
        
        // Additional security checks
        $this->performSecurityChecks($file);
    }

    /**
     * Generate unique filename
     */
    private function generateFilename(string $originalName, array $options = []): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        if (isset($options['filename'])) {
            return $options['filename'] . '.' . $extension;
        }
        
        // Generate unique filename with timestamp and random string
        $timestamp = date('YmdHis');
        $random = substr(md5(uniqid(rand(), true)), 0, 8);
        
        return $timestamp . '_' . $random . '.' . $extension;
    }

    /**
     * Check if file is an image
     */
    private function isImage(string $filename): bool
    {
        $imageTypes = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        return in_array($extension, $imageTypes);
    }

    /**
     * Resize image
     */
    private function resizeImage(string $imagePath, array $dimensions): void
    {
        $width = $dimensions['width'] ?? 800;
        $height = $dimensions['height'] ?? 600;
        $quality = $dimensions['quality'] ?? 85;
        
        // Get image info
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) {
            return; // Not a valid image
        }
        
        $originalWidth = $imageInfo[0];
        $originalHeight = $imageInfo[1];
        $imageType = $imageInfo[2];
        
        // Calculate new dimensions maintaining aspect ratio
        $aspectRatio = $originalWidth / $originalHeight;
        
        if ($width / $height > $aspectRatio) {
            $width = $height * $aspectRatio;
        } else {
            $height = $width / $aspectRatio;
        }
        
        // Create image resource based on type
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($imagePath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($imagePath);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($imagePath);
                break;
            default:
                return; // Unsupported type
        }
        
        // Create new image
        $resized = imagecreatetruecolor($width, $height);
        
        // Preserve transparency for PNG and GIF
        if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefilledrectangle($resized, 0, 0, $width, $height, $transparent);
        }
        
        // Resize image
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $width, $height, $originalWidth, $originalHeight);
        
        // Save resized image
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                imagejpeg($resized, $imagePath, $quality);
                break;
            case IMAGETYPE_PNG:
                imagepng($resized, $imagePath, 9);
                break;
            case IMAGETYPE_GIF:
                imagegif($resized, $imagePath);
                break;
        }
        
        // Clean up memory
        imagedestroy($source);
        imagedestroy($resized);
    }

    /**
     * Get allowed MIME types for extensions
     */
    private function getAllowedMimeTypes(array $extensions): array
    {
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'txt' => 'text/plain',
            'csv' => 'text/csv'
        ];
        
        $allowedMimes = [];
        foreach ($extensions as $ext) {
            if (isset($mimeMap[$ext])) {
                $allowedMimes[] = $mimeMap[$ext];
            }
        }
        
        return $allowedMimes;
    }

    /**
     * Perform additional security checks
     */
    private function performSecurityChecks(array $file): void
    {
        // Check for PHP code in uploaded files
        $content = file_get_contents($file['tmp_name']);
        
        if (strpos($content, '<?php') !== false || strpos($content, '<?=') !== false) {
            throw new Exception('File contains potentially dangerous content');
        }
        
        // Check file size is not zero
        if ($file['size'] === 0) {
            throw new Exception('Empty file uploaded');
        }
    }

    /**
     * Parse size string to bytes
     */
    private function parseSize(string $size): int
    {
        $size = trim($size);
        $last = strtolower($size[strlen($size) - 1]);
        $size = (int) $size;
        
        switch ($last) {
            case 'g':
                $size *= 1024;
            case 'm':
                $size *= 1024;
            case 'k':
                $size *= 1024;
        }
        
        return $size;
    }

    /**
     * Format size in human readable format
     */
    private function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage(int $error): string
    {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds the upload_max_filesize directive in php.ini';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds the MAX_FILE_SIZE directive in the HTML form';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }

    /**
     * Delete uploaded file
     */
    public function delete(string $filePath): bool
    {
        $fullPath = $this->uploadPath . $filePath;
        
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        
        return false;
    }

    /**
     * Get file URL
     */
    public function getUrl(string $filePath): string
    {
        return '/uploads/' . ltrim($filePath, '/');
    }

    /**
     * Check if file exists
     */
    public function exists(string $filePath): bool
    {
        return file_exists($this->uploadPath . $filePath);
    }
}