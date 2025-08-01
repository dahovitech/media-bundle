<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Tests\Functional\Controller;

use DahoviTech\MediaBundle\Entity\Media;
use DahoviTech\MediaBundle\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MediaControllerTest extends WebTestCase
{
    private $client;
    private EntityManagerInterface $entityManager;
    private MediaRepository $mediaRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->mediaRepository = $this->entityManager->getRepository(Media::class);
        
        // Clean up database before each test
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        $this->cleanDatabase();
        parent::tearDown();
    }

    public function testGetMediaList(): void
    {
        // Create test media
        $media1 = $this->createTestMedia('Test Image 1', 'image');
        $media2 = $this->createTestMedia('Test Document 1', 'document');
        
        $this->entityManager->flush();

        // Test GET /api/media
        $this->client->request('GET', '/api/media');
        
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertArrayHasKey('data', $responseData);
        $this->assertArrayHasKey('pagination', $responseData);
        $this->assertCount(2, $responseData['data']);
        $this->assertEquals(2, $responseData['pagination']['total']);
    }

    public function testGetMediaListWithFilters(): void
    {
        // Create test media
        $media1 = $this->createTestMedia('Test Image', 'image');
        $media2 = $this->createTestMedia('Test Document', 'document');
        
        $this->entityManager->flush();

        // Test filtering by type
        $this->client->request('GET', '/api/media?type=image');
        
        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertCount(1, $responseData['data']);
        $this->assertEquals('image', $responseData['data'][0]['type']);
    }

    public function testGetMediaListWithSearch(): void
    {
        // Create test media
        $media1 = $this->createTestMedia('Searchable Image', 'image');
        $media2 = $this->createTestMedia('Other Document', 'document');
        
        $this->entityManager->flush();

        // Test search
        $this->client->request('GET', '/api/media?search=Searchable');
        
        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertCount(1, $responseData['data']);
        $this->assertStringContainsString('Searchable', $responseData['data'][0]['name']);
    }

    public function testGetSingleMedia(): void
    {
        // Create test media
        $media = $this->createTestMedia('Test Media', 'image');
        $this->entityManager->flush();

        // Test GET /api/media/{id}
        $this->client->request('GET', '/api/media/' . $media->getId());
        
        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals($media->getId(), $responseData['id']);
        $this->assertEquals('Test Media', $responseData['name']);
        $this->assertEquals('image', $responseData['type']);
    }

    public function testGetNonExistentMedia(): void
    {
        $this->client->request('GET', '/api/media/999');
        
        $this->assertResponseStatusCodeSame(404);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
    }

    public function testUploadMedia(): void
    {
        // Create a temporary test file
        $testFile = $this->createTestImageFile();

        // Test POST /api/media/upload
        $this->client->request('POST', '/api/media/upload', [
            'name' => 'Uploaded Test Image',
            'description' => 'Test description',
            'isPublic' => 'true'
        ], [
            'file' => $testFile
        ]);

        $this->assertResponseStatusCodeSame(201);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('Uploaded Test Image', $responseData['name']);
        $this->assertEquals('Test description', $responseData['description']);
        $this->assertTrue($responseData['isPublic']);
        $this->assertEquals('image', $responseData['type']);
        
        // Verify the media was saved to database
        $media = $this->mediaRepository->find($responseData['id']);
        $this->assertInstanceOf(Media::class, $media);
        
        // Clean up
        unlink($testFile->getPathname());
    }

    public function testUploadMediaWithoutFile(): void
    {
        $this->client->request('POST', '/api/media/upload', [
            'name' => 'Test without file'
        ]);

        $this->assertResponseStatusCodeSame(400);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertStringContainsString('Aucun fichier fourni', $responseData['error']);
    }

    public function testUploadMultipleMedia(): void
    {
        // Create test files
        $testFile1 = $this->createTestImageFile('test1.jpg');
        $testFile2 = $this->createTestImageFile('test2.jpg');

        // Test POST /api/media/upload/multiple
        $this->client->request('POST', '/api/media/upload/multiple', [], [
            'files' => [$testFile1, $testFile2]
        ]);

        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertArrayHasKey('uploaded', $responseData);
        $this->assertArrayHasKey('errors', $responseData);
        $this->assertArrayHasKey('summary', $responseData);
        
        $this->assertEquals(2, $responseData['summary']['total']);
        $this->assertEquals(2, $responseData['summary']['success']);
        $this->assertEquals(0, $responseData['summary']['failed']);
        
        // Clean up
        unlink($testFile1->getPathname());
        unlink($testFile2->getPathname());
    }

    public function testUpdateMedia(): void
    {
        // Create test media
        $media = $this->createTestMedia('Original Name', 'image');
        $this->entityManager->flush();

        // Test PUT /api/media/{id}
        $this->client->request('PUT', '/api/media/' . $media->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode([
            'name' => 'Updated Name',
            'description' => 'Updated description',
            'isPublic' => false
        ]));

        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('Updated Name', $responseData['name']);
        $this->assertEquals('Updated description', $responseData['description']);
        $this->assertFalse($responseData['isPublic']);
    }

    public function testDeleteMedia(): void
    {
        // Create test media
        $media = $this->createTestMedia('To Delete', 'image');
        $this->entityManager->flush();
        
        $mediaId = $media->getId();

        // Test DELETE /api/media/{id}
        $this->client->request('DELETE', '/api/media/' . $mediaId);

        $this->assertResponseIsSuccessful();
        
        // Verify the media was deleted
        $deletedMedia = $this->mediaRepository->find($mediaId);
        $this->assertNull($deletedMedia);
    }

    public function testSearchMedia(): void
    {
        // Create test media
        $media1 = $this->createTestMedia('Searchable Item', 'image');
        $media2 = $this->createTestMedia('Another Item', 'document');
        $this->entityManager->flush();

        // Test GET /api/media/search
        $this->client->request('GET', '/api/media/search?q=Searchable');

        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertEquals('Searchable', $responseData['query']);
        $this->assertCount(1, $responseData['data']);
        $this->assertStringContainsString('Searchable', $responseData['data'][0]['name']);
    }

    public function testSearchMediaWithShortQuery(): void
    {
        $this->client->request('GET', '/api/media/search?q=a');

        $this->assertResponseStatusCodeSame(400);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $responseData);
        $this->assertStringContainsString('au moins 2 caractères', $responseData['error']);
    }

    public function testGetTypes(): void
    {
        $this->client->request('GET', '/api/media/types');

        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertArrayHasKey('types', $responseData);
        $this->assertArrayHasKey('image_formats', $responseData);
        $this->assertArrayHasKey('document_formats', $responseData);
        $this->assertArrayHasKey('other_formats', $responseData);
        
        $this->assertContains('image', $responseData['types']);
        $this->assertContains('document', $responseData['types']);
        $this->assertContains('pdf', $responseData['types']);
    }

    public function testGetConfig(): void
    {
        $this->client->request('GET', '/api/media/config');

        $this->assertResponseIsSuccessful();
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertArrayHasKey('maxFileSize', $responseData);
        $this->assertArrayHasKey('allowedExtensions', $responseData);
        $this->assertArrayHasKey('allowedMimeTypes', $responseData);
        
        $this->assertIsInt($responseData['maxFileSize']);
        $this->assertIsArray($responseData['allowedExtensions']);
        $this->assertIsArray($responseData['allowedMimeTypes']);
    }

    public function testDuplicateMedia(): void
    {
        // Create test media
        $originalMedia = $this->createTestMedia('Original Media', 'image');
        $this->entityManager->flush();

        // Test POST /api/media/{id}/duplicate
        $this->client->request('POST', '/api/media/' . $originalMedia->getId() . '/duplicate');

        $this->assertResponseStatusCodeSame(201);
        
        $responseData = json_decode($this->client->getResponse()->getContent(), true);
        
        $this->assertStringContainsString('Copie', $responseData['name']);
        $this->assertEquals($originalMedia->getType(), $responseData['type']);
        $this->assertNotEquals($originalMedia->getId(), $responseData['id']);
    }

    private function createTestMedia(string $name, string $type): Media
    {
        $media = new Media();
        $media->setName($name);
        $media->setType($type);
        $media->setFilename('test-' . uniqid() . '.jpg');
        $media->setOriginalFilename('original.jpg');
        $media->setMimeType('image/jpeg');
        $media->setSize(1024);
        $media->setIsPublic(true);
        
        $this->entityManager->persist($media);
        
        return $media;
    }

    private function createTestImageFile(string $filename = 'test.jpg'): UploadedFile
    {
        // Create a small test image (1x1 pixel JPEG)
        $imageData = base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/2wBDAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQEBAQH/wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAv/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwA/8A8A');
        
        $tempFile = tempnam(sys_get_temp_dir(), 'test_image');
        file_put_contents($tempFile, $imageData);
        
        return new UploadedFile(
            $tempFile,
            $filename,
            'image/jpeg',
            null,
            true
        );
    }

    private function cleanDatabase(): void
    {
        $medias = $this->mediaRepository->findAll();
        foreach ($medias as $media) {
            $this->entityManager->remove($media);
        }
        $this->entityManager->flush();
    }
}
