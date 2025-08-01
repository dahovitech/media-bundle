<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Tests\Unit\Service;

use DahoviTech\MediaBundle\Entity\Media;
use DahoviTech\MediaBundle\Repository\MediaRepository;
use DahoviTech\MediaBundle\Service\FileProcessorService;
use DahoviTech\MediaBundle\Service\MediaManager;
use DahoviTech\MediaBundle\Service\SecurityService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class MediaManagerTest extends TestCase
{
    private MediaManager $mediaManager;
    private MockObject|EntityManagerInterface $entityManager;
    private MockObject|MediaRepository $mediaRepository;
    private MockObject|SluggerInterface $slugger;
    private MockObject|FileProcessorService $fileProcessor;
    private MockObject|SecurityService $securityService;
    private array $config;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->mediaRepository = $this->createMock(MediaRepository::class);
        $this->slugger = $this->createMock(SluggerInterface::class);
        $this->fileProcessor = $this->createMock(FileProcessorService::class);
        $this->securityService = $this->createMock(SecurityService::class);
        
        $this->config = [
            'upload_path' => '/tmp/uploads',
            'max_file_size' => 10485760,
            'cdn' => ['url' => 'https://cdn.example.com']
        ];

        $this->mediaManager = new MediaManager(
            $this->entityManager,
            $this->mediaRepository,
            $this->slugger,
            $this->fileProcessor,
            $this->securityService,
            $this->config
        );
    }

    public function testCreateFromUploadedFile(): void
    {
        // Arrange
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getClientOriginalName')->willReturn('test-image.jpg');
        
        $this->securityService->expects($this->once())
            ->method('validateFile')
            ->with($uploadedFile);

        $this->slugger->expects($this->once())
            ->method('slug')
            ->willReturn($this->createMockSlug('test-image'));

        $this->fileProcessor->expects($this->once())
            ->method('processFile')
            ->with($this->isInstanceOf(Media::class));

        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Media::class));

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->mediaManager->createFromUploadedFile(
            $uploadedFile,
            'Test Image',
            'A test image',
            true
        );

        // Assert
        $this->assertInstanceOf(Media::class, $result);
        $this->assertEquals('Test Image', $result->getName());
        $this->assertEquals('A test image', $result->getDescription());
        $this->assertTrue($result->isPublic());
    }

    public function testCreateFromUploadedFileWithDefaultName(): void
    {
        // Arrange
        $uploadedFile = $this->createMock(UploadedFile::class);
        $uploadedFile->method('getClientOriginalName')->willReturn('test-file.pdf');
        
        $this->securityService->expects($this->once())
            ->method('validateFile');

        $this->slugger->expects($this->once())
            ->method('slug')
            ->with('test-file')
            ->willReturn($this->createMockSlug('test-file'));

        $this->fileProcessor->expects($this->once())
            ->method('processFile');

        $this->entityManager->expects($this->once())
            ->method('persist');

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->mediaManager->createFromUploadedFile($uploadedFile);

        // Assert
        $this->assertEquals('Test-file', $result->getName());
    }

    public function testFindById(): void
    {
        // Arrange
        $media = new Media();
        $media->setName('Test Media');
        
        $this->mediaRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($media);

        // Act
        $result = $this->mediaManager->findById(1);

        // Assert
        $this->assertSame($media, $result);
    }

    public function testFindByIdNotFound(): void
    {
        // Arrange
        $this->mediaRepository->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        // Act
        $result = $this->mediaManager->findById(999);

        // Assert
        $this->assertNull($result);
    }

    public function testUpdateMedia(): void
    {
        // Arrange
        $media = new Media();
        $media->setName('Original Name');
        $media->setDescription('Original Description');

        $updateData = [
            'name' => 'Updated Name',
            'description' => 'Updated Description',
            'isPublic' => false
        ];

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->mediaManager->updateMedia($media, $updateData);

        // Assert
        $this->assertEquals('Updated Name', $result->getName());
        $this->assertEquals('Updated Description', $result->getDescription());
        $this->assertFalse($result->isPublic());
    }

    public function testDeleteMedia(): void
    {
        // Arrange
        $media = new Media();
        $media->setFilename('test-file.jpg');

        $this->fileProcessor->expects($this->once())
            ->method('deleteFile')
            ->with($media);

        $this->entityManager->expects($this->once())
            ->method('remove')
            ->with($media);

        $this->entityManager->expects($this->once())
            ->method('flush');

        // Act
        $this->mediaManager->deleteMedia($media);

        // Assert - Le test passe si aucune exception n'est levée
        $this->assertTrue(true);
    }

    public function testGetPaginated(): void
    {
        // Arrange
        $filters = ['type' => 'image'];
        $page = 1;
        $limit = 20;
        
        $medias = [new Media(), new Media()];
        $total = 25;

        $this->mediaRepository->expects($this->once())
            ->method('findWithPagination')
            ->with($filters, $page, $limit)
            ->willReturn($medias);

        $this->mediaRepository->expects($this->once())
            ->method('countWithFilters')
            ->with($filters)
            ->willReturn($total);

        // Act
        $result = $this->mediaManager->getPaginated($filters, $page, $limit);

        // Assert
        $this->assertEquals($medias, $result['results']);
        $this->assertEquals($total, $result['total']);
        $this->assertEquals($page, $result['page']);
        $this->assertEquals($limit, $result['limit']);
        $this->assertEquals(2, $result['totalPages']); // ceil(25/20) = 2
    }

    public function testGetStatistics(): void
    {
        // Arrange
        $stats = [
            'total' => 100,
            'by_type' => [
                ['type' => 'image', 'count' => 60],
                ['type' => 'document', 'count' => 40]
            ],
            'total_size' => 1048576,
            'average_size' => 10485
        ];

        $this->mediaRepository->expects($this->once())
            ->method('getStatistics')
            ->willReturn($stats);

        // Act
        $result = $this->mediaManager->getStatistics();

        // Assert
        $this->assertEquals($stats, $result);
    }

    public function testGetPublicUrl(): void
    {
        // Arrange
        $media = new Media();
        $media->setIsPublic(true);
        $media->setFilename('test-file.jpg');

        // Act
        $result = $this->mediaManager->getPublicUrl($media);

        // Assert
        $this->assertEquals('https://cdn.example.com/test-file.jpg', $result);
    }

    public function testGetPublicUrlForPrivateMedia(): void
    {
        // Arrange
        $media = new Media();
        $media->setIsPublic(false);
        $media->setFilename('test-file.jpg');

        // Act
        $result = $this->mediaManager->getPublicUrl($media);

        // Assert
        $this->assertNull($result);
    }

    public function testGetThumbnailUrl(): void
    {
        // Arrange
        $media = new Media();
        $media->setType('image');
        $media->setFilename('test-image.jpg');

        // Act
        $result = $this->mediaManager->getThumbnailUrl($media);

        // Assert
        $this->assertEquals('/media/cache/thumbnail/test-image.jpg', $result);
    }

    public function testGetThumbnailUrlForNonImage(): void
    {
        // Arrange
        $media = new Media();
        $media->setType('document');
        $media->setFilename('test-doc.pdf');

        // Act
        $result = $this->mediaManager->getThumbnailUrl($media);

        // Assert
        $this->assertNull($result);
    }

    public function testExists(): void
    {
        // Arrange
        $media = new Media();
        
        $this->mediaRepository->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($media);

        // Act
        $result = $this->mediaManager->exists(1);

        // Assert
        $this->assertTrue($result);
    }

    public function testExistsReturnsFalse(): void
    {
        // Arrange
        $this->mediaRepository->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        // Act
        $result = $this->mediaManager->exists(999);

        // Assert
        $this->assertFalse($result);
    }

    private function createMockSlug(string $value): MockObject
    {
        $slug = $this->createMock(\Symfony\Component\String\AbstractUnicodeString::class);
        $slug->method('toString')->willReturn(ucfirst($value));
        return $slug;
    }
}
