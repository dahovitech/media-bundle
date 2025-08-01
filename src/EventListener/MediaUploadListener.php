<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\EventListener;

use DahoviTech\MediaBundle\Entity\Media;
use DahoviTech\MediaBundle\Service\FileProcessorService;
use Vich\UploaderBundle\Event\Event;

class MediaUploadListener
{
    public function __construct(
        private FileProcessorService $fileProcessor
    ) {
    }

    public function onVichUploaderPostUpload(Event $event): void
    {
        $entity = $event->getObject();

        if (!$entity instanceof Media) {
            return;
        }

        // Traitement post-upload du fichier
        $this->fileProcessor->processFile($entity);
    }
}
