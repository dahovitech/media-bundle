<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Tests\Unit\Service;

use DahoviTech\MediaBundle\Service\SecurityService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SecurityServiceTest extends TestCase
{
    private SecurityService $securityService;
    private array $config;

    protected function setUp(): void
    {
        $this->config = [
            'max_file_size' => 1048576, // 1MB
            'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt'],
            'security' => [
                'mime_types' => [
                    'image/jpeg',
                    'image/png',
                    'image/gif',
                    'application/pdf',
                    'text/plain'
                ],
                'generate_secure_filename' => true,
                'scan_for_viruses' => false
            ]
        ];

        $this->securityService = new SecurityService($this->config);
    }

    public function testValidateFileWithValidFile(): void
    {
        // Arrange
        $file = $this->createMockFile('test.jpg', 512000, 'image/jpeg');

        // Act & Assert - Should not throw exception
        $this->securityService->validateFile($file);
        $this->assertTrue(true); // If we reach here, validation passed
    }

    public function testValidateFileThrowsExceptionForOversizedFile(): void
    {
        // Arrange
        $file = $this->createMockFile('large.jpg', 2097152, 'image/jpeg'); // 2MB

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le fichier est trop volumineux');

        // Act
        $this->securityService->validateFile($file);
    }

    public function testValidateFileThrowsExceptionForEmptyFile(): void
    {
        // Arrange
        $file = $this->createMockFile('empty.jpg', 0, 'image/jpeg');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le fichier est vide');

        // Act
        $this->securityService->validateFile($file);
    }

    public function testValidateFileThrowsExceptionForInvalidExtension(): void
    {
        // Arrange
        $file = $this->createMockFile('test.exe', 512000, 'application/octet-stream');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Extension de fichier non autorisée : exe');

        // Act
        $this->securityService->validateFile($file);
    }

    public function testValidateFileThrowsExceptionForInvalidMimeType(): void
    {
        // Arrange
        $file = $this->createMockFile('test.jpg', 512000, 'application/octet-stream');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Type de fichier non autorisé : application/octet-stream');

        // Act
        $this->securityService->validateFile($file);
    }

    public function testGenerateSecureFilename(): void
    {
        // Act
        $result = $this->securityService->generateSecureFilename('original-file.jpg');

        // Assert
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.jpg$/', $result);
        $this->assertStringEndsWith('.jpg', $result);
    }

    public function testGenerateSecureFilenameWithSecurityDisabled(): void
    {
        // Arrange
        $config = $this->config;
        $config['security']['generate_secure_filename'] = false;
        $securityService = new SecurityService($config);

        // Act
        $result = $securityService->generateSecureFilename('test-file!@#.jpg');

        // Assert
        $this->assertEquals('test-file___.jpg', $result);
    }

    public function testSanitizeFilename(): void
    {
        // Act
        $result = $this->securityService->sanitizeFilename('test file!@#$%^&*().jpg');

        // Assert
        $this->assertEquals('test_file_________.jpg', $result);
    }

    public function testSanitizeFilenameRemovesMultipleDots(): void
    {
        // Act
        $result = $this->securityService->sanitizeFilename('test...file.jpg');

        // Assert
        $this->assertEquals('test.file.jpg', $result);
    }

    public function testSanitizeFilenameRemovesMultipleUnderscores(): void
    {
        // Act
        $result = $this->securityService->sanitizeFilename('test___file.jpg');

        // Assert
        $this->assertEquals('test_file.jpg', $result);
    }

    public function testIsFileAllowedReturnsTrueForValidFile(): void
    {
        // Arrange
        $file = $this->createMockFile('test.jpg', 512000, 'image/jpeg');

        // Act
        $result = $this->securityService->isFileAllowed($file);

        // Assert
        $this->assertTrue($result);
    }

    public function testIsFileAllowedReturnsFalseForInvalidFile(): void
    {
        // Arrange
        $file = $this->createMockFile('test.exe', 512000, 'application/octet-stream');

        // Act
        $result = $this->securityService->isFileAllowed($file);

        // Assert
        $this->assertFalse($result);
    }

    public function testGetAllowedExtensions(): void
    {
        // Act
        $result = $this->securityService->getAllowedExtensions();

        // Assert
        $this->assertEquals(['jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt'], $result);
    }

    public function testGetAllowedMimeTypes(): void
    {
        // Act
        $result = $this->securityService->getAllowedMimeTypes();

        // Assert
        $expected = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'application/pdf',
            'text/plain'
        ];
        $this->assertEquals($expected, $result);
    }

    public function testGetMaxFileSize(): void
    {
        // Act
        $result = $this->securityService->getMaxFileSize();

        // Assert
        $this->assertEquals(1048576, $result);
    }

    /**
     * @dataProvider maliciousFilenameProvider
     */
    public function testValidateFilenameThrowsExceptionForMaliciousNames(string $filename): void
    {
        // Arrange
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getClientOriginalName')->willReturn($filename);
        $uploadedFile->method('getSize')->willReturn(1000);
        $uploadedFile->method('getExtension')->willReturn('jpg');
        $uploadedFile->method('getMimeType')->willReturn('image/jpeg');
        $uploadedFile->method('getPathname')->willReturn('/tmp/test');

        // Assert
        $this->expectException(\InvalidArgumentException::class);

        // Act
        $this->securityService->validateFile($uploadedFile);
    }

    public function maliciousFilenameProvider(): array
    {
        return [
            ['test<script>.jpg'],
            ['test>redirect.jpg'],
            ['test:colon.jpg'],
            ['test"quote.jpg'],
            ['test|pipe.jpg'],
            ['test?question.jpg'],
            ['test*asterisk.jpg'],
            ["test\0null.jpg"],
        ];
    }

    /**
     * @dataProvider reservedNamesProvider
     */
    public function testValidateFilenameThrowsExceptionForReservedNames(string $filename): void
    {
        // Arrange
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getClientOriginalName')->willReturn($filename);
        $uploadedFile->method('getSize')->willReturn(1000);
        $uploadedFile->method('getExtension')->willReturn('jpg');
        $uploadedFile->method('getMimeType')->willReturn('image/jpeg');
        $uploadedFile->method('getPathname')->willReturn('/tmp/test');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le nom de fichier utilise un nom réservé par le système');

        // Act
        $this->securityService->validateFile($uploadedFile);
    }

    public function reservedNamesProvider(): array
    {
        return [
            ['CON.jpg'],
            ['PRN.jpg'],
            ['AUX.jpg'],
            ['NUL.jpg'],
            ['COM1.jpg'],
            ['LPT1.jpg'],
        ];
    }

    public function testValidateFilenameThrowsExceptionForTooLongFilename(): void
    {
        // Arrange
        $longFilename = str_repeat('a', 260) . '.jpg';
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getClientOriginalName')->willReturn($longFilename);
        $uploadedFile->method('getSize')->willReturn(1000);
        $uploadedFile->method('getExtension')->willReturn('jpg');
        $uploadedFile->method('getMimeType')->willReturn('image/jpeg');
        $uploadedFile->method('getPathname')->willReturn('/tmp/test');

        // Assert
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le nom de fichier est trop long');

        // Act
        $this->securityService->validateFile($uploadedFile);
    }

    private function createMockFile(string $filename, int $size, string $mimeType): File
    {
        $file = $this->createMock(File::class);
        $file->method('getSize')->willReturn($size);
        $file->method('getExtension')->willReturn(pathinfo($filename, PATHINFO_EXTENSION));
        $file->method('getMimeType')->willReturn($mimeType);
        $file->method('getPathname')->willReturn('/tmp/' . $filename);

        return $file;
    }
}
