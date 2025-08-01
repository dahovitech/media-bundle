<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Service;

use DahoviTech\MediaBundle\Entity\Media;
use DahoviTech\MediaBundle\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class MediaManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MediaRepository $mediaRepository,
        private SluggerInterface $slugger,
        private FileProcessorService $fileProcessor,
        private SecurityService $securityService,
        private array $config
    ) {
    }

    /**
     * Crée un nouveau média à partir d'un fichier uploadé
     */
    public function createFromUploadedFile(
        UploadedFile $uploadedFile,
        ?string $name = null,
        ?string $description = null,
        bool $isPublic = true
    ): Media {
        // Validation de sécurité
        $this->securityService->validateFile($uploadedFile);

        $media = new Media();
        $media->setFile($uploadedFile);
        $media->setName($name ?: $this->generateNameFromFilename($uploadedFile->getClientOriginalName()));
        $media->setDescription($description);
        $media->setIsPublic($isPublic);

        // Traitement du fichier (extraction de métadonnées, etc.)
        $this->fileProcessor->processFile($media);

        $this->entityManager->persist($media);
        $this->entityManager->flush();

        return $media;
    }

    /**
     * Crée un nouveau média à partir d'un fichier local
     */
    public function createFromFile(
        File $file,
        string $name,
        ?string $description = null,
        bool $isPublic = true
    ): Media {
        $media = new Media();
        $media->setFile($file);
        $media->setName($name);
        $media->setDescription($description);
        $media->setIsPublic($isPublic);

        $this->fileProcessor->processFile($media);

        $this->entityManager->persist($media);
        $this->entityManager->flush();

        return $media;
    }

    /**
     * Met à jour un média existant
     */
    public function updateMedia(Media $media, array $data = []): Media
    {
        if (isset($data['name'])) {
            $media->setName($data['name']);
        }

        if (isset($data['description'])) {
            $media->setDescription($data['description']);
        }

        if (isset($data['altText'])) {
            $media->setAltText($data['altText']);
        }

        if (isset($data['isPublic'])) {
            $media->setIsPublic($data['isPublic']);
        }

        if (isset($data['expiresAt'])) {
            $media->setExpiresAt($data['expiresAt']);
        }

        // Si un nouveau fichier est fourni
        if (isset($data['file']) && $data['file'] instanceof File) {
            $this->securityService->validateFile($data['file']);
            $media->setFile($data['file']);
            $this->fileProcessor->processFile($media);
        }

        $this->entityManager->flush();

        return $media;
    }

    /**
     * Supprime un média
     */
    public function deleteMedia(Media $media): void
    {
        // Supprimer le fichier physique
        $this->fileProcessor->deleteFile($media);

        // Supprimer l'entité
        $this->entityManager->remove($media);
        $this->entityManager->flush();
    }

    /**
     * Trouve un média par son ID
     */
    public function findById(int $id): ?Media
    {
        return $this->mediaRepository->find($id);
    }

    /**
     * Trouve un média par son hash
     */
    public function findByHash(string $hash): ?Media
    {
        return $this->mediaRepository->findByHash($hash);
    }

    /**
     * Recherche des médias
     */
    public function search(string $query, array $filters = [], int $page = 1, int $limit = 20): array
    {
        $filters['search'] = $query;
        return [
            'results' => $this->mediaRepository->findWithPagination($filters, $page, $limit),
            'total' => $this->mediaRepository->countWithFilters($filters),
            'page' => $page,
            'limit' => $limit,
            'totalPages' => ceil($this->mediaRepository->countWithFilters($filters) / $limit)
        ];
    }

    /**
     * Obtient les médias avec pagination
     */
    public function getPaginated(array $filters = [], int $page = 1, int $limit = 20): array
    {
        return [
            'results' => $this->mediaRepository->findWithPagination($filters, $page, $limit),
            'total' => $this->mediaRepository->countWithFilters($filters),
            'page' => $page,
            'limit' => $limit,
            'totalPages' => ceil($this->mediaRepository->countWithFilters($filters) / $limit)
        ];
    }

    /**
     * Obtient les statistiques des médias
     */
    public function getStatistics(): array
    {
        return $this->mediaRepository->getStatistics();
    }

    /**
     * Nettoie les médias expirés
     */
    public function cleanupExpiredMedia(): int
    {
        $expiredMedia = $this->mediaRepository->findExpired();
        $count = count($expiredMedia);

        foreach ($expiredMedia as $media) {
            $this->deleteMedia($media);
        }

        return $count;
    }

    /**
     * Duplique un média
     */
    public function duplicateMedia(Media $originalMedia): Media
    {
        $duplicatedMedia = new Media();
        $duplicatedMedia->setName($originalMedia->getName() . ' (Copie)');
        $duplicatedMedia->setDescription($originalMedia->getDescription());
        $duplicatedMedia->setAltText($originalMedia->getAltText());
        $duplicatedMedia->setIsPublic($originalMedia->isPublic());
        $duplicatedMedia->setType($originalMedia->getType());
        $duplicatedMedia->setMimeType($originalMedia->getMimeType());
        $duplicatedMedia->setSize($originalMedia->getSize());
        $duplicatedMedia->setWidth($originalMedia->getWidth());
        $duplicatedMedia->setHeight($originalMedia->getHeight());
        $duplicatedMedia->setMetadata($originalMedia->getMetadata());

        // Copier le fichier physique
        $this->fileProcessor->duplicateFile($originalMedia, $duplicatedMedia);

        $this->entityManager->persist($duplicatedMedia);
        $this->entityManager->flush();

        return $duplicatedMedia;
    }

    /**
     * Obtient les médias par type
     */
    public function getByType(string $type): array
    {
        return $this->mediaRepository->findByType($type);
    }

    /**
     * Obtient uniquement les images
     */
    public function getImages(): array
    {
        return $this->mediaRepository->findImages();
    }

    /**
     * Obtient uniquement les documents
     */
    public function getDocuments(): array
    {
        return $this->mediaRepository->findDocuments();
    }

    /**
     * Génère un nom à partir du nom de fichier
     */
    private function generateNameFromFilename(string $filename): string
    {
        $name = pathinfo($filename, PATHINFO_FILENAME);
        return ucfirst($this->slugger->slug($name)->toString());
    }

    /**
     * Vérifie si un média existe
     */
    public function exists(int $id): bool
    {
        return null !== $this->findById($id);
    }

    /**
     * Obtient l'URL publique d'un média
     */
    public function getPublicUrl(Media $media): ?string
    {
        if (!$media->isPublic()) {
            return null;
        }

        $cdnUrl = $this->config['cdn']['url'] ?? '';
        if (!empty($cdnUrl)) {
            return rtrim($cdnUrl, '/') . '/' . $media->getFilename();
        }

        return $media->getUrl();
    }

    /**
     * Obtient l'URL de thumbnail d'un média
     */
    public function getThumbnailUrl(Media $media, string $format = 'thumbnail'): ?string
    {
        if (!$media->isImage()) {
            return null;
        }

        return "/media/cache/{$format}/" . $media->getFilename();
    }
}
