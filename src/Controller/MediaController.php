<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Controller;

use DahoviTech\MediaBundle\Entity\Media;
use DahoviTech\MediaBundle\Service\MediaManager;
use DahoviTech\MediaBundle\Service\SecurityService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/media', name: 'dahovi_tech_media_api_')]
class MediaController extends AbstractController
{
    public function __construct(
        private MediaManager $mediaManager,
        private SecurityService $securityService,
        private SerializerInterface $serializer
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));
        
        $filters = [];
        if ($type = $request->query->get('type')) {
            $filters['type'] = $type;
        }
        if ($search = $request->query->get('search')) {
            $filters['search'] = $search;
        }
        if ($isPublic = $request->query->get('isPublic')) {
            $filters['isPublic'] = filter_var($isPublic, FILTER_VALIDATE_BOOLEAN);
        }
        if ($mimeType = $request->query->get('mimeType')) {
            $filters['mimeType'] = $mimeType;
        }

        $result = $this->mediaManager->getPaginated($filters, $page, $limit);

        return new JsonResponse([
            'data' => $result['results'],
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'totalPages' => $result['totalPages']
            ]
        ], Response::HTTP_OK, [], ['groups' => ['media:read']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            return new JsonResponse(['error' => 'Média non trouvé'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($media, Response::HTTP_OK, [], ['groups' => ['media:read', 'media:detail']]);
    }

    #[Route('/upload', name: 'upload', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function upload(Request $request): JsonResponse
    {
        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $request->files->get('file');
        
        if (!$uploadedFile) {
            return new JsonResponse(['error' => 'Aucun fichier fourni'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $name = $request->request->get('name');
            $description = $request->request->get('description');
            $isPublic = filter_var($request->request->get('isPublic', 'true'), FILTER_VALIDATE_BOOLEAN);

            $media = $this->mediaManager->createFromUploadedFile(
                $uploadedFile,
                $name,
                $description,
                $isPublic
            );

            return new JsonResponse($media, Response::HTTP_CREATED, [], ['groups' => ['media:read']]);

        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'upload du fichier'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/upload/multiple', name: 'upload_multiple', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function uploadMultiple(Request $request): JsonResponse
    {
        $uploadedFiles = $request->files->get('files', []);
        
        if (empty($uploadedFiles)) {
            return new JsonResponse(['error' => 'Aucun fichier fourni'], Response::HTTP_BAD_REQUEST);
        }

        $results = [];
        $errors = [];

        foreach ($uploadedFiles as $index => $uploadedFile) {
            if (!$uploadedFile instanceof UploadedFile) {
                $errors[$index] = 'Fichier invalide';
                continue;
            }

            try {
                $media = $this->mediaManager->createFromUploadedFile(
                    $uploadedFile,
                    null,
                    null,
                    true
                );
                $results[$index] = $media;

            } catch (\InvalidArgumentException $e) {
                $errors[$index] = $e->getMessage();
            } catch (\Exception $e) {
                $errors[$index] = 'Erreur lors de l\'upload';
            }
        }

        return new JsonResponse([
            'uploaded' => $results,
            'errors' => $errors,
            'summary' => [
                'total' => count($uploadedFiles),
                'success' => count($results),
                'failed' => count($errors)
            ]
        ], Response::HTTP_OK, [], ['groups' => ['media:read']]);
    }

    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_USER')]
    public function update(int $id, Request $request): JsonResponse
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            return new JsonResponse(['error' => 'Média non trouvé'], Response::HTTP_NOT_FOUND);
        }

        try {
            $data = json_decode($request->getContent(), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return new JsonResponse(['error' => 'JSON invalide'], Response::HTTP_BAD_REQUEST);
            }

            $updatedMedia = $this->mediaManager->updateMedia($media, $data);

            return new JsonResponse($updatedMedia, Response::HTTP_OK, [], ['groups' => ['media:read']]);

        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la mise à jour'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_USER')]
    public function delete(int $id): JsonResponse
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            return new JsonResponse(['error' => 'Média non trouvé'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->mediaManager->deleteMedia($media);
            return new JsonResponse(['message' => 'Média supprimé avec succès'], Response::HTTP_OK);

        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la suppression'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/{id}/download', name: 'download', methods: ['GET'])]
    public function download(int $id): Response
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            return new JsonResponse(['error' => 'Média non trouvé'], Response::HTTP_NOT_FOUND);
        }

        if (!$media->isPublic() && !$this->isGranted('ROLE_USER')) {
            return new JsonResponse(['error' => 'Accès non autorisé'], Response::HTTP_FORBIDDEN);
        }

        $filePath = $media->getUrl();
        if (!file_exists($filePath)) {
            return new JsonResponse(['error' => 'Fichier non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $response = new StreamedResponse(function () use ($filePath) {
            $stream = fopen($filePath, 'rb');
            fpassthru($stream);
            fclose($stream);
        });

        $response->headers->set('Content-Type', $media->getMimeType());
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $media->getOriginalFilename() . '"');
        $response->headers->set('Content-Length', (string) $media->getSize());

        return $response;
    }

    #[Route('/{id}/duplicate', name: 'duplicate', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function duplicate(int $id): JsonResponse
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            return new JsonResponse(['error' => 'Média non trouvé'], Response::HTTP_NOT_FOUND);
        }

        try {
            $duplicatedMedia = $this->mediaManager->duplicateMedia($media);
            return new JsonResponse($duplicatedMedia, Response::HTTP_CREATED, [], ['groups' => ['media:read']]);

        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors de la duplication'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/search', name: 'search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(100, max(1, (int) $request->query->get('limit', 20)));

        if (strlen($query) < 2) {
            return new JsonResponse(['error' => 'La recherche doit contenir au moins 2 caractères'], Response::HTTP_BAD_REQUEST);
        }

        $filters = [];
        if ($type = $request->query->get('type')) {
            $filters['type'] = $type;
        }
        if ($isPublic = $request->query->get('isPublic')) {
            $filters['isPublic'] = filter_var($isPublic, FILTER_VALIDATE_BOOLEAN);
        }

        $result = $this->mediaManager->search($query, $filters, $page, $limit);

        return new JsonResponse([
            'query' => $query,
            'data' => $result['results'],
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'totalPages' => $result['totalPages']
            ]
        ], Response::HTTP_OK, [], ['groups' => ['media:read']]);
    }

    #[Route('/statistics', name: 'statistics', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function statistics(): JsonResponse
    {
        $stats = $this->mediaManager->getStatistics();
        return new JsonResponse($stats);
    }

    #[Route('/types', name: 'types', methods: ['GET'])]
    public function getTypes(): JsonResponse
    {
        return new JsonResponse([
            'types' => ['image', 'document', 'pdf', 'other'],
            'image_formats' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'document_formats' => ['txt', 'doc', 'docx'],
            'other_formats' => ['pdf']
        ]);
    }

    #[Route('/config', name: 'config', methods: ['GET'])]
    public function getConfig(): JsonResponse
    {
        return new JsonResponse([
            'maxFileSize' => $this->securityService->getMaxFileSize(),
            'allowedExtensions' => $this->securityService->getAllowedExtensions(),
            'allowedMimeTypes' => $this->securityService->getAllowedMimeTypes(),
        ]);
    }

    #[Route('/cleanup/expired', name: 'cleanup_expired', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function cleanupExpired(): JsonResponse
    {
        try {
            $count = $this->mediaManager->cleanupExpiredMedia();
            return new JsonResponse([
                'message' => sprintf('%d médias expirés supprimés', $count),
                'count' => $count
            ]);

        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Erreur lors du nettoyage'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
