<?php

namespace App\Services;

/**
 * Rich Text Editor Service
 * Provides functionality for rich text editing and content processing
 */
class RichTextEditorService
{
    /**
     * Sanitize HTML content from rich text editor
     */
    public static function sanitizeContent(string $content): string
    {
        // Allow specific HTML tags for rich text
        $allowedTags = [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'a',
            'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
            'div', 'span', 'pre', 'code'
        ];
        
        $allowedAttributes = [
            'href', 'src', 'alt', 'title', 'class', 'id', 'style',
            'target', 'rel', 'width', 'height'
        ];
        
        // Basic HTML sanitization
        $content = strip_tags($content, '<' . implode('><', $allowedTags) . '>');
        
        // Remove potentially dangerous attributes
        $content = preg_replace('/on\w+="[^"]*"/i', '', $content);
        $content = preg_replace('/javascript:/i', '', $content);
        
        return $content;
    }

    /**
     * Convert plain text to HTML with basic formatting
     */
    public static function textToHtml(string $text): string
    {
        // Convert line breaks to <br> tags
        $html = nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        
        // Convert URLs to links
        $html = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<a href="$1" target="_blank" rel="noopener">$1</a>',
            $html
        );
        
        // Convert hashtags to styled spans
        $html = preg_replace(
            '/#([a-zA-Z0-9_]+)/',
            '<span class="badge bg-primary">#$1</span>',
            $html
        );
        
        return $html;
    }

    /**
     * Extract plain text from HTML content
     */
    public static function htmlToText(string $html): string
    {
        // Remove HTML tags
        $text = strip_tags($html);
        
        // Decode HTML entities
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        
        // Clean up whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        return $text;
    }

    /**
     * Generate content excerpt from HTML
     */
    public static function generateExcerpt(string $html, int $length = 150): string
    {
        $text = self::htmlToText($html);
        
        if (strlen($text) <= $length) {
            return $text;
        }
        
        // Find the last complete word within the length limit
        $excerpt = substr($text, 0, $length);
        $lastSpace = strrpos($excerpt, ' ');
        
        if ($lastSpace !== false) {
            $excerpt = substr($excerpt, 0, $lastSpace);
        }
        
        return $excerpt . '...';
    }

    /**
     * Process content for display (convert hashtags, mentions, etc.)
     */
    public static function processContentForDisplay(string $content): string
    {
        // Convert hashtags to clickable links
        $content = preg_replace(
            '/#([a-zA-Z0-9_]+)/',
            '<a href="/notices/tag/$1" class="badge bg-primary text-decoration-none">#$1</a>',
            $content
        );
        
        // Convert @mentions to styled spans (if implementing user mentions)
        $content = preg_replace(
            '/@([a-zA-Z0-9_]+)/',
            '<span class="badge bg-secondary">@$1</span>',
            $content
        );
        
        // Ensure external links open in new tab
        $content = preg_replace(
            '/<a\s+href="(https?:\/\/[^"]+)"(?![^>]*target=)/i',
            '<a href="$1" target="_blank" rel="noopener"',
            $content
        );
        
        return $content;
    }

    /**
     * Validate image uploads for rich text editor
     */
    public static function validateImage(array $file): array
    {
        $errors = [];
        
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            $errors[] = 'No file was uploaded';
            return $errors;
        }
        
        // Check file size (max 5MB)
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            $errors[] = 'File size must be less than 5MB';
        }
        
        // Check file type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $errors[] = 'Only JPEG, PNG, GIF, and WebP images are allowed';
        }
        
        // Check image dimensions
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            $errors[] = 'Invalid image file';
        } else {
            $maxWidth = 2000;
            $maxHeight = 2000;
            
            if ($imageInfo[0] > $maxWidth || $imageInfo[1] > $maxHeight) {
                $errors[] = "Image dimensions must be less than {$maxWidth}x{$maxHeight} pixels";
            }
        }
        
        return $errors;
    }

    /**
     * Process and save uploaded image for rich text editor
     */
    public static function saveEditorImage(array $file, int $schoolId): array
    {
        $errors = self::validateImage($file);
        
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        try {
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'editor_' . uniqid() . '.' . $extension;
            
            // Create upload directory
            $uploadDir = public_path('uploads/notices/' . $schoolId . '/images');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $uploadPath = $uploadDir . '/' . $filename;
            $relativePath = 'notices/' . $schoolId . '/images/' . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // Optimize image if needed
                self::optimizeImage($uploadPath, $file['type']);
                
                return [
                    'success' => true,
                    'url' => '/uploads/' . $relativePath,
                    'path' => $relativePath,
                    'filename' => $filename
                ];
            } else {
                return ['success' => false, 'errors' => ['Failed to save image']];
            }
        } catch (\Exception $e) {
            return ['success' => false, 'errors' => ['Error saving image: ' . $e->getMessage()]];
        }
    }

    /**
     * Optimize uploaded image
     */
    private static function optimizeImage(string $imagePath, string $mimeType): void
    {
        try {
            $maxWidth = 1200;
            $maxHeight = 1200;
            $quality = 85;
            
            $imageInfo = getimagesize($imagePath);
            $width = $imageInfo[0];
            $height = $imageInfo[1];
            
            // Skip optimization if image is already small enough
            if ($width <= $maxWidth && $height <= $maxHeight) {
                return;
            }
            
            // Calculate new dimensions
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $newWidth = (int) ($width * $ratio);
            $newHeight = (int) ($height * $ratio);
            
            // Create image resource based on type
            switch ($mimeType) {
                case 'image/jpeg':
                    $source = imagecreatefromjpeg($imagePath);
                    break;
                case 'image/png':
                    $source = imagecreatefrompng($imagePath);
                    break;
                case 'image/gif':
                    $source = imagecreatefromgif($imagePath);
                    break;
                case 'image/webp':
                    $source = imagecreatefromwebp($imagePath);
                    break;
                default:
                    return;
            }
            
            if (!$source) {
                return;
            }
            
            // Create new image
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            
            // Preserve transparency for PNG and GIF
            if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
                imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
            }
            
            // Resize image
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            
            // Save optimized image
            switch ($mimeType) {
                case 'image/jpeg':
                    imagejpeg($resized, $imagePath, $quality);
                    break;
                case 'image/png':
                    imagepng($resized, $imagePath, 9);
                    break;
                case 'image/gif':
                    imagegif($resized, $imagePath);
                    break;
                case 'image/webp':
                    imagewebp($resized, $imagePath, $quality);
                    break;
            }
            
            // Clean up memory
            imagedestroy($source);
            imagedestroy($resized);
        } catch (\Exception $e) {
            // If optimization fails, keep original image
            error_log('Image optimization failed: ' . $e->getMessage());
        }
    }

    /**
     * Get editor configuration for JavaScript
     */
    public static function getEditorConfig(): array
    {
        return [
            'toolbar' => [
                'bold', 'italic', 'underline', '|',
                'heading', 'bulletedList', 'numberedList', '|',
                'link', 'imageUpload', 'blockQuote', '|',
                'undo', 'redo'
            ],
            'image' => [
                'toolbar' => ['imageTextAlternative', 'imageStyle:full', 'imageStyle:side'],
                'upload' => [
                    'url' => '/api/upload-editor-image'
                ]
            ],
            'placeholder' => 'Write your notice content here...',
            'removePlugins' => ['Title'],
            'language' => 'en'
        ];
    }

    /**
     * Extract and validate hashtags from content
     */
    public static function extractHashtags(string $content): array
    {
        preg_match_all('/#([a-zA-Z0-9_]+)/', $content, $matches);
        $hashtags = $matches[1] ?? [];
        
        // Clean and validate hashtags
        $validHashtags = [];
        foreach ($hashtags as $tag) {
            $tag = trim(strtolower($tag));
            if (strlen($tag) >= 2 && strlen($tag) <= 50 && !in_array($tag, $validHashtags)) {
                $validHashtags[] = $tag;
            }
        }
        
        return $validHashtags;
    }

    /**
     * Generate table of contents from HTML content
     */
    public static function generateTableOfContents(string $html): array
    {
        $toc = [];
        
        // Find all heading tags
        preg_match_all('/<h([1-6])[^>]*>(.*?)<\/h[1-6]>/i', $html, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $level = (int) $match[1];
            $text = strip_tags($match[2]);
            $id = 'heading-' . md5($text);
            
            $toc[] = [
                'level' => $level,
                'text' => $text,
                'id' => $id
            ];
        }
        
        return $toc;
    }

    /**
     * Add IDs to heading tags for table of contents
     */
    public static function addHeadingIds(string $html): string
    {
        return preg_replace_callback(
            '/<h([1-6])([^>]*)>(.*?)<\/h[1-6]>/i',
            function ($matches) {
                $level = $matches[1];
                $attributes = $matches[2];
                $text = $matches[3];
                $id = 'heading-' . md5(strip_tags($text));
                
                // Check if ID already exists
                if (strpos($attributes, 'id=') === false) {
                    $attributes .= ' id="' . $id . '"';
                }
                
                return "<h{$level}{$attributes}>{$text}</h{$level}>";
            },
            $html
        );
    }
}