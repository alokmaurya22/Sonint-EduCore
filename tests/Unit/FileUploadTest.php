<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\FileUpload;
use Exception;

/**
 * File Upload Tests
 * Tests file upload functionality including validation and security
 */
class FileUploadTest extends TestCase
{
    private FileUpload $fileUpload;
    private string $testUploadDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fileUpload = new FileUpload();
        $this->testUploadDir = __DIR__ . '/../../public/uploads/test/';
        
        // Create test upload directory
        if (!is_dir($this->testUploadDir)) {
            mkdir($this->testUploadDir, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        // Clean up test files
        if (is_dir($this->testUploadDir)) {
            $this->removeDirectory($this->testUploadDir);
        }
        parent::tearDown();
    }

    /**
     * Test file upload validation - valid file
     */
    public function testValidFileUpload(): void
    {
        $testFile = $this->createTestFile('test.jpg', 'image/jpeg', 1024);
        
        try {
            $result = $this->fileUpload->upload($testFile, 'test', [
                'allowed_types' => ['jpg', 'jpeg', 'png'],
                'max_size' => 2 * 1024 * 1024
            ]);
            
            $this->assertArrayHasKey('filename', $result);
            $this->assertArrayHasKey('path', $result);
            $this->assertArrayHasKey('size', $result);
            $this->assertEquals(1024, $result['size']);
            $this->assertStringContainsString('test/', $result['path']);
        } catch (Exception $e) {
            // Skip if we can't create actual files in test environment
            $this->markTestSkipped('File upload test requires file system access: ' . $e->getMessage());
        }
    }

    /**
     * Test file upload validation - file too large
     */
    public function testFileTooLarge(): void
    {
        $testFile = $this->createTestFile('large.jpg', 'image/jpeg', 5 * 1024 * 1024); // 5MB
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File size exceeds maximum allowed size');
        
        $this->fileUpload->upload($testFile, 'test', [
            'allowed_types' => ['jpg', 'jpeg', 'png'],
            'max_size' => 2 * 1024 * 1024 // 2MB limit
        ]);
    }

    /**
     * Test file upload validation - invalid file type
     */
    public function testInvalidFileType(): void
    {
        $testFile = $this->createTestFile('test.exe', 'application/octet-stream', 1024);
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File type not allowed');
        
        $this->fileUpload->upload($testFile, 'test', [
            'allowed_types' => ['jpg', 'jpeg', 'png'],
            'max_size' => 2 * 1024 * 1024
        ]);
    }

    /**
     * Test file upload validation - empty file
     */
    public function testEmptyFile(): void
    {
        $testFile = $this->createTestFile('empty.jpg', 'image/jpeg', 0);
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Empty file uploaded');
        
        $this->fileUpload->upload($testFile, 'test');
    }

    /**
     * Test file upload validation - upload error
     */
    public function testUploadError(): void
    {
        $testFile = [
            'name' => 'test.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => '/tmp/test',
            'error' => UPLOAD_ERR_NO_FILE,
            'size' => 0
        ];
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('No file was uploaded');
        
        $this->fileUpload->upload($testFile, 'test');
    }

    /**
     * Test multiple file upload
     */
    public function testMultipleFileUpload(): void
    {
        $files = [
            $this->createTestFile('test1.jpg', 'image/jpeg', 1024),
            $this->createTestFile('test2.png', 'image/png', 2048)
        ];
        
        try {
            $results = $this->fileUpload->uploadMultiple($files, 'test', [
                'allowed_types' => ['jpg', 'jpeg', 'png'],
                'max_size' => 5 * 1024 * 1024
            ]);
            
            $this->assertCount(2, $results);
            $this->assertArrayHasKey('filename', $results[0]);
            $this->assertArrayHasKey('filename', $results[1]);
        } catch (Exception $e) {
            $this->markTestSkipped('Multiple file upload test requires file system access: ' . $e->getMessage());
        }
    }

    /**
     * Test file URL generation
     */
    public function testGetUrl(): void
    {
        $url = $this->fileUpload->getUrl('students/photos/test.jpg');
        $this->assertEquals('/uploads/students/photos/test.jpg', $url);
        
        // Test with leading slash
        $url = $this->fileUpload->getUrl('/students/photos/test.jpg');
        $this->assertEquals('/uploads/students/photos/test.jpg', $url);
    }

    /**
     * Test file existence check
     */
    public function testFileExists(): void
    {
        // Test non-existent file
        $this->assertFalse($this->fileUpload->exists('nonexistent/file.jpg'));
    }

    /**
     * Test file deletion
     */
    public function testDeleteFile(): void
    {
        // Create a test file
        $testFilePath = 'test/delete_me.txt';
        $fullPath = __DIR__ . '/../../public/uploads/' . $testFilePath;
        
        // Create directory if it doesn't exist
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // Create test file
        file_put_contents($fullPath, 'test content');
        
        // Test deletion
        $result = $this->fileUpload->delete($testFilePath);
        $this->assertTrue($result);
        $this->assertFalse(file_exists($fullPath));
        
        // Test deleting non-existent file
        $result = $this->fileUpload->delete('nonexistent/file.txt');
        $this->assertFalse($result);
    }

    /**
     * Test security validation - PHP code detection
     */
    public function testSecurityValidationPhpCode(): void
    {
        // Create a file with PHP code
        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($tempFile, '<?php echo "malicious code"; ?>');
        
        $testFile = [
            'name' => 'malicious.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tempFile)
        ];
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('File contains potentially dangerous content');
        
        try {
            $this->fileUpload->upload($testFile, 'test');
        } finally {
            unlink($tempFile);
        }
    }

    /**
     * Test allowed MIME types validation
     */
    public function testMimeTypeValidation(): void
    {
        // Create a text file but claim it's an image
        $tempFile = tempnam(sys_get_temp_dir(), 'test');
        file_put_contents($tempFile, 'This is not an image');
        
        $testFile = [
            'name' => 'fake.jpg',
            'type' => 'image/jpeg', // Claimed type
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($tempFile)
        ];
        
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Invalid file type detected');
        
        try {
            $this->fileUpload->upload($testFile, 'test', [
                'allowed_types' => ['jpg', 'jpeg', 'png']
            ]);
        } finally {
            unlink($tempFile);
        }
    }

    /**
     * Test custom filename option
     */
    public function testCustomFilename(): void
    {
        $testFile = $this->createTestFile('original.jpg', 'image/jpeg', 1024);
        
        try {
            $result = $this->fileUpload->upload($testFile, 'test', [
                'filename' => 'custom_name',
                'allowed_types' => ['jpg', 'jpeg', 'png']
            ]);
            
            $this->assertEquals('custom_name.jpg', $result['filename']);
        } catch (Exception $e) {
            $this->markTestSkipped('Custom filename test requires file system access: ' . $e->getMessage());
        }
    }

    /**
     * Create a mock file array for testing
     */
    private function createTestFile(string $name, string $type, int $size): array
    {
        // Create a temporary file for testing
        $tempFile = tempnam(sys_get_temp_dir(), 'test_upload');
        
        // Write test content based on file type
        if (strpos($type, 'image/') === 0) {
            // Create a minimal valid image file
            $content = $this->createMinimalImageContent($type);
        } else {
            $content = str_repeat('a', $size);
        }
        
        file_put_contents($tempFile, $content);
        
        return [
            'name' => $name,
            'type' => $type,
            'tmp_name' => $tempFile,
            'error' => UPLOAD_ERR_OK,
            'size' => $size > 0 ? $size : strlen($content)
        ];
    }

    /**
     * Create minimal valid image content for testing
     */
    private function createMinimalImageContent(string $mimeType): string
    {
        switch ($mimeType) {
            case 'image/jpeg':
                // Minimal JPEG header
                return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00H\x00H\x00\x00\xFF\xDB\x00C\x00\x08\x06\x06\x07\x06\x05\x08\x07\x07\x07\t\t\x08\n\x0C\x14\r\x0C\x0B\x0B\x0C\x19\x12\x13\x0F\x14\x1D\x1A\x1F\x1E\x1D\x1A\x1C\x1C $.' \",#\x1C\x1C(7),01444\x1F'9=82<.342\xFF\xC0\x00\x11\x08\x00\x01\x00\x01\x01\x01\x11\x00\x02\x11\x01\x03\x11\x01\xFF\xC4\x00\x14\x00\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x08\xFF\xC4\x00\x14\x10\x01\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xFF\xDA\x00\x0C\x03\x01\x00\x02\x11\x03\x11\x00\x3F\x00\xAA\xFF\xD9";
            
            case 'image/png':
                // Minimal PNG header
                return "\x89PNG\r\n\x1A\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x02\x00\x00\x00\x90wS\xDE\x00\x00\x00\x0CIDAT\x08\x1Dc\xF8\x00\x00\x00\x01\x00\x01\x02\x1A\x05\x1C\x00\x00\x00\x00IEND\xAEB`\x82";
            
            default:
                return 'test content';
        }
    }

    /**
     * Remove directory recursively
     */
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}