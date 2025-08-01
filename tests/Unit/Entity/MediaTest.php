<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Tests\Unit\Entity;

use DahoviTech\MediaBundle\Entity\Media;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;

class MediaTest extends TestCase
{
    private Media $media;

    protected function setUp(): void
    {
        $this->media = new Media();
    }

    public function testGettersAndSetters(): void
    {
        // Test name
        $this->media->setName('Test Media');
        $this->assertEquals('Test Media', $this->media->getName());

        // Test description
        $this->media->setDescription('Test Description');
        $this->assertEquals('Test Description', $this->media->getDescription());

        // Test filename
        $this->media->setFilename('test-file.jpg');
        $this->assertEquals('test-file.jpg', $this->media->getFilename());

        // Test original filename
        $this->media->setOriginalFilename('original-file.jpg');
        $this->assertEquals('original-file.jpg', $this->media->getOriginalFilename());

        // Test mime type
        $this->media->setMimeType('image/jpeg');
        $this->assertEquals('image/jpeg', $this->media->getMimeType());

        // Test size
        $this->media->setSize(1024);
        $this->assertEquals(1024, $this->media->getSize());

        // Test type
        $this->media->setType('image');
        $this->assertEquals('image', $this->media->getType());

        // Test alt text
        $this->media->setAltText('Alt text for image');
        $this->assertEquals('Alt text for image', $this->media->getAltText());

        // Test dimensions
        $this->media->setWidth(800);
        $this->media->setHeight(600);
        $this->assertEquals(800, $this->media->getWidth());
        $this->assertEquals(600, $this->media->getHeight());

        // Test hash
        $this->media->setHash('abc123');
        $this->assertEquals('abc123', $this->media->getHash());

        // Test public status
        $this->media->setIsPublic(false);
        $this->assertFalse($this->media->isPublic());

        // Test expiration date
        $expirationDate = new \DateTime('2024-12-31');
        $this->media->setExpiresAt($expirationDate);
        $this->assertEquals($expirationDate, $this->media->getExpiresAt());
    }

    public function testMetadata(): void
    {
        $metadata = [
            'camera' => 'Canon EOS R5',
            'iso' => 400,
            'focal_length' => '85mm'
        ];

        $this->media->setMetadata($metadata);
        $this->assertEquals($metadata, $this->media->getMetadata());
    }

    public function testFile(): void
    {
        $file = $this->createMock(File::class);
        
        // Mock datetime for testing
        $beforeSet = new \DateTime();
        
        $this->media->setFile($file);
        $this->assertSame($file, $this->media->getFile());
        
        // Check that updatedAt was set when file was set
        $this->assertInstanceOf(\DateTimeInterface::class, $this->media->getUpdatedAt());
        $this->assertGreaterThanOrEqual($beforeSet, $this->media->getUpdatedAt());
    }

    public function testGetUrl(): void
    {
        $this->media->setFilename('test-image.jpg');
        
        $expectedUrl = '/uploads/media/test-image.jpg';
        $this->assertEquals($expectedUrl, $this->media->getUrl());
    }

    public function testGetUrlWithoutFilename(): void
    {
        $this->assertNull($this->media->getUrl());
    }

    public function testGetThumbnailUrl(): void
    {
        $this->media->setType('image');
        $this->media->setFilename('test-image.jpg');
        
        $expectedUrl = '/media/cache/thumbnail/test-image.jpg';
        $this->assertEquals($expectedUrl, $this->media->getThumbnailUrl());
    }

    public function testGetThumbnailUrlForNonImage(): void
    {
        $this->media->setType('document');
        $this->media->setFilename('test-doc.pdf');
        
        $this->assertNull($this->media->getThumbnailUrl());
    }

    public function testIsImage(): void
    {
        $this->media->setType('image');
        $this->assertTrue($this->media->isImage());

        $this->media->setType('document');
        $this->assertFalse($this->media->isImage());
    }

    public function testIsPdf(): void
    {
        $this->media->setType('pdf');
        $this->assertTrue($this->media->isPdf());

        $this->media->setType('image');
        $this->assertFalse($this->media->isPdf());
    }

    public function testIsDocument(): void
    {
        $this->media->setType('document');
        $this->assertTrue($this->media->isDocument());

        $this->media->setType('text');
        $this->assertTrue($this->media->isDocument());

        $this->media->setType('image');
        $this->assertFalse($this->media->isDocument());
    }

    public function testPrePersist(): void
    {
        $this->media->setMimeType('image/jpeg');
        
        // Call prePersist manually
        $this->media->prePersist();
        
        // Check that dates were set
        $this->assertInstanceOf(\DateTimeInterface::class, $this->media->getCreatedAt());
        $this->assertInstanceOf(\DateTimeInterface::class, $this->media->getUpdatedAt());
        
        // Check that hash was generated
        $this->assertNotNull($this->media->getHash());
        $this->assertEquals(32, strlen($this->media->getHash()));
        
        // Check that type was determined
        $this->assertEquals('image', $this->media->getType());
    }

    public function testPreUpdate(): void
    {
        // Set initial updated date
        $initialDate = new \DateTime('2023-01-01');
        $this->media->setUpdatedAt($initialDate);
        
        // Wait a moment to ensure time difference
        usleep(1000);
        
        // Call preUpdate
        $this->media->preUpdate();
        
        // Check that updatedAt was changed
        $this->assertGreaterThan($initialDate, $this->media->getUpdatedAt());
    }

    /**
     * @dataProvider mimeTypeProvider
     */
    public function testDetermineType(string $mimeType, string $expectedType): void
    {
        $this->media->setMimeType($mimeType);
        $this->media->prePersist();
        
        $this->assertEquals($expectedType, $this->media->getType());
    }

    public function mimeTypeProvider(): array
    {
        return [
            ['image/jpeg', 'image'],
            ['image/png', 'image'],
            ['image/gif', 'image'],
            ['image/webp', 'image'],
            ['application/pdf', 'pdf'],
            ['text/plain', 'document'],
            ['application/msword', 'document'],
            ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'document'],
            ['application/zip', 'other'],
            ['video/mp4', 'other'],
        ];
    }

    public function testDefaultValues(): void
    {
        $media = new Media();
        
        $this->assertNull($media->getId());
        $this->assertNull($media->getName());
        $this->assertNull($media->getDescription());
        $this->assertNull($media->getFilename());
        $this->assertNull($media->getOriginalFilename());
        $this->assertNull($media->getMimeType());
        $this->assertNull($media->getSize());
        $this->assertNull($media->getType());
        $this->assertNull($media->getMetadata());
        $this->assertNull($media->getCreatedAt());
        $this->assertNull($media->getUpdatedAt());
        $this->assertNull($media->getFile());
        $this->assertNull($media->getAltText());
        $this->assertNull($media->getWidth());
        $this->assertNull($media->getHeight());
        $this->assertNull($media->getHash());
        $this->assertTrue($media->isPublic()); // Default should be true
        $this->assertNull($media->getExpiresAt());
    }

    public function testFluentInterface(): void
    {
        $result = $this->media
            ->setName('Test')
            ->setDescription('Test Description')
            ->setIsPublic(false);
            
        $this->assertSame($this->media, $result);
        $this->assertEquals('Test', $this->media->getName());
        $this->assertEquals('Test Description', $this->media->getDescription());
        $this->assertFalse($this->media->isPublic());
    }
}
