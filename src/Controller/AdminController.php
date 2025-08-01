<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Controller;

use DahoviTech\MediaBundle\Service\MediaManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/media', name: 'dahovi_tech_media_admin_')]
#[IsGranted('ROLE_USER')]
class AdminController extends AbstractController
{
    public function __construct(
        private MediaManager $mediaManager
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = 20;
        $type = $request->query->get('type');
        $search = $request->query->get('search');

        $filters = [];
        if ($type) {
            $filters['type'] = $type;
        }
        if ($search) {
            $filters['search'] = $search;
        }

        $result = $this->mediaManager->getPaginated($filters, $page, $limit);
        $statistics = $this->mediaManager->getStatistics();

        return $this->render('@DahoviTechMedia/admin/index.html.twig', [
            'medias' => $result['results'],
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'totalPages' => $result['totalPages']
            ],
            'filters' => [
                'type' => $type,
                'search' => $search
            ],
            'statistics' => $statistics
        ]);
    }

    #[Route('/upload', name: 'upload', methods: ['GET']))]
    public function uploadForm(): Response
    {
        return $this->render('@DahoviTechMedia/admin/upload.html.twig');
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): Response
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            throw $this->createNotFoundException('Média non trouvé');
        }

        return $this->render('@DahoviTechMedia/admin/show.html.twig', [
            'media' => $media
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET'])]
    public function edit(int $id): Response
    {
        $media = $this->mediaManager->findById($id);
        
        if (!$media) {
            throw $this->createNotFoundException('Média non trouvé');
        }

        return $this->render('@DahoviTechMedia/admin/edit.html.twig', [
            'media' => $media
        ]);
    }

    #[Route('/gallery', name: 'gallery', methods: ['GET'])]
    public function gallery(Request $request): Response
    {
        $type = $request->query->get('type', 'image');
        $medias = $this->mediaManager->getByType($type);

        return $this->render('@DahoviTechMedia/admin/gallery.html.twig', [
            'medias' => $medias,
            'currentType' => $type
        ]);
    }

    #[Route('/statistics', name: 'statistics', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function statistics(): Response
    {
        $statistics = $this->mediaManager->getStatistics();
        
        return $this->render('@DahoviTechMedia/admin/statistics.html.twig', [
            'statistics' => $statistics
        ]);
    }
}
