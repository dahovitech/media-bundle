<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Service;

use DahoviTech\MediaBundle\Entity\Media;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\File;

class FileProcessorService
{
    private ImageManager $imageManager;
    private Filesystem $filesystem;

    public function __construct(
        private array $config
    ) {
        $this->imageManager = new ImageManager(new Driver());
        $this->filesystem = new Filesystem();
    }

    /**
     * Traite un fichier média (extraction de métadonnées, etc.)
     */
    public function processFile(Media $media): void
    {
        $file = $media->getFile();
        if (!$file) {
            return;
        }

        // Extraction des métadonnées de base
        $this->extractBasicMetadata($media, $file);

        // Traitement spécifique selon le type
        if ($media->isImage()) {
            $this->processImage($media, $file);
        } elseif ($media->isPdf()) {
            $this->processPdf($media, $file);
        } elseif ($media->isDocument()) {
            $this->processDocument($media, $file);
        }
    }

    /**
     * Extrait les métadonnées de base d'un fichier
     */
    private function extractBasicMetadata(Media $media, File $file): void
    {
        $metadata = [
            'file_extension' => $file->getExtension(),
            'file_path' => $file->getPath(),
            'uploaded_at' => new \DateTime(),
        ];

        // Informations sur le fichier
        if (file_exists($file->getPathname())) {
            $metadata['file_permissions'] = substr(sprintf('%o', fileperms($file->getPathname())), -4);
            $metadata['file_owner'] = fileowner($file->getPathname());
            $metadata['file_group'] = filegroup($file->getPathname());
        }

        $media->setMetadata($metadata);
    }

    /**
     * Traite les images
     */
    private function processImage(Media $media, File $file): void
    {
        try {
            $image = $this->imageManager->read($file->getPathname());
            
            // Dimensions
            $media->setWidth($image->width());
            $media->setHeight($image->height());

            // Métadonnées supplémentaires pour les images
            $metadata = $media->getMetadata() ?? [];
            
            // Informations EXIF si disponibles
            if (function_exists('exif_read_data') && in_array($media->getMimeType(), ['image/jpeg', 'image/tiff'])) {
                $exifData = @exif_read_data($file->getPathname());
                if ($exifData !== false) {
                    $metadata['exif'] = $this->cleanExifData($exifData);
                }
            }

            // Informations sur l'image
            $metadata['colorspace'] = $this->getImageColorspace($file->getPathname());
            $metadata['bit_depth'] = $this->getImageBitDepth($file->getPathname());
            
            // Calcul du ratio d'aspect
            if ($media->getWidth() && $media->getHeight()) {
                $metadata['aspect_ratio'] = round($media->getWidth() / $media->getHeight(), 2);
                $metadata['orientation'] = $media->getWidth() > $media->getHeight() ? 'landscape' : 
                                          ($media->getWidth() < $media->getHeight() ? 'portrait' : 'square');
            }

            $media->setMetadata($metadata);

        } catch (\Exception $e) {
            // En cas d'erreur, on continue sans les métadonnées d'image
            $metadata = $media->getMetadata() ?? [];
            $metadata['image_processing_error'] = $e->getMessage();
            $media->setMetadata($metadata);
        }
    }

    /**
     * Traite les fichiers PDF
     */
    private function processPdf(Media $media, File $file): void
    {
        $metadata = $media->getMetadata() ?? [];

        try {
            // Informations basiques du PDF (nécessite une extension comme PdfParser)
            $metadata['pdf_info'] = $this->extractPdfInfo($file->getPathname());
        } catch (\Exception $e) {
            $metadata['pdf_processing_error'] = $e->getMessage();
        }

        $media->setMetadata($metadata);
    }

    /**
     * Traite les documents
     */
    private function processDocument(Media $media, File $file): void
    {
        $metadata = $media->getMetadata() ?? [];

        // Informations sur le document
        $metadata['encoding'] = $this->detectFileEncoding($file->getPathname());
        
        if ($media->getMimeType() === 'text/plain') {
            $metadata['line_count'] = $this->countFileLines($file->getPathname());
            $metadata['word_count'] = $this->countFileWords($file->getPathname());
        }

        $media->setMetadata($metadata);
    }

    /**
     * Supprime le fichier physique d'un média
     */
    public function deleteFile(Media $media): void
    {
        if (!$media->getFilename()) {
            return;
        }

        $uploadPath = $this->config['upload_path'];
        $filePath = $uploadPath . '/' . $media->getFilename();

        if ($this->filesystem->exists($filePath)) {
            $this->filesystem->remove($filePath);
        }

        // Supprimer aussi les versions en cache (thumbnails, etc.)
        $this->deleteCachedVersions($media);
    }

    /**
     * Duplique un fichier physique
     */
    public function duplicateFile(Media $originalMedia, Media $duplicatedMedia): void
    {
        if (!$originalMedia->getFilename()) {
            return;
        }

        $uploadPath = $this->config['upload_path'];
        $originalPath = $uploadPath . '/' . $originalMedia->getFilename();

        if (!$this->filesystem->exists($originalPath)) {
            throw new \RuntimeException('Le fichier original n\'existe pas : ' . $originalPath);
        }

        // Générer un nouveau nom de fichier
        $extension = pathinfo($originalMedia->getFilename(), PATHINFO_EXTENSION);
        $newFilename = uniqid('copy_', true) . '.' . $extension;
        $newPath = $uploadPath . '/' . $newFilename;

        // Copier le fichier
        $this->filesystem->copy($originalPath, $newPath);

        // Mettre à jour le média dupliqué
        $duplicatedMedia->setFilename($newFilename);
        $duplicatedMedia->setOriginalFilename($originalMedia->getOriginalFilename());
    }

    /**
     * Nettoie les données EXIF en supprimant les informations sensibles
     */
    private function cleanExifData(array $exifData): array
    {
        $allowedKeys = [
            'DateTime', 'DateTimeOriginal', 'DateTimeDigitized',
            'Make', 'Model', 'Software',
            'ImageWidth', 'ImageLength', 'BitsPerSample',
            'Compression', 'PhotometricInterpretation',
            'Orientation', 'SamplesPerPixel', 'XResolution', 'YResolution',
            'ResolutionUnit', 'ColorSpace', 'ExifImageWidth', 'ExifImageLength'
        ];

        $cleanedData = [];
        foreach ($allowedKeys as $key) {
            if (isset($exifData[$key])) {
                $cleanedData[$key] = $exifData[$key];
            }
        }

        return $cleanedData;
    }

    /**
     * Obtient l'espace colorimétrique d'une image
     */
    private function getImageColorspace(string $imagePath): ?string
    {
        $imageInfo = getimagesize($imagePath);
        if (isset($imageInfo['channels'])) {
            return $imageInfo['channels'] === 3 ? 'RGB' : 'CMYK';
        }
        return null;
    }

    /**
     * Obtient la profondeur de bit d'une image
     */
    private function getImageBitDepth(string $imagePath): ?int
    {
        $imageInfo = getimagesize($imagePath);
        return $imageInfo['bits'] ?? null;
    }

    /**
     * Extrait les informations d'un PDF
     */
    private function extractPdfInfo(string $pdfPath): array
    {
        // Implémentation basique - nécessiterait une librairie comme PdfParser
        $info = [
            'pages' => null,
            'title' => null,
            'author' => null,
            'subject' => null,
            'keywords' => null,
            'creator' => null,
            'producer' => null,
            'creation_date' => null,
            'modification_date' => null
        ];

        // Tentative d'extraction avec pdfinfo si disponible
        if (function_exists('shell_exec')) {
            $output = @shell_exec("pdfinfo " . escapeshellarg($pdfPath) . " 2>/dev/null");
            if ($output) {
                $lines = explode("\n", $output);
                foreach ($lines as $line) {
                    if (preg_match('/^Pages:\s+(\d+)/', $line, $matches)) {
                        $info['pages'] = (int) $matches[1];
                    }
                    if (preg_match('/^Title:\s+(.+)/', $line, $matches)) {
                        $info['title'] = trim($matches[1]);
                    }
                    if (preg_match('/^Author:\s+(.+)/', $line, $matches)) {
                        $info['author'] = trim($matches[1]);
                    }
                }
            }
        }

        return array_filter($info);
    }

    /**
     * Détecte l'encodage d'un fichier
     */
    private function detectFileEncoding(string $filePath): ?string
    {
        if (!function_exists('mb_detect_encoding')) {
            return null;
        }

        $content = file_get_contents($filePath, false, null, 0, 1024); // Lire les premiers 1024 octets
        return mb_detect_encoding($content, ['UTF-8', 'ASCII', 'ISO-8859-1', 'Windows-1252'], true);
    }

    /**
     * Compte les lignes d'un fichier texte
     */
    private function countFileLines(string $filePath): int
    {
        $lineCount = 0;
        $handle = fopen($filePath, 'r');
        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                $lineCount++;
            }
            fclose($handle);
        }
        return $lineCount;
    }

    /**
     * Compte les mots d'un fichier texte
     */
    private function countFileWords(string $filePath): int
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            return 0;
        }
        
        return str_word_count($content);
    }

    /**
     * Supprime les versions en cache d'un média
     */
    private function deleteCachedVersions(Media $media): void
    {
        if (!$media->isImage()) {
            return;
        }

        $cacheBasePath = '/var/cache/liip_imagine/';
        $filename = $media->getFilename();

        // Supprimer tous les formats en cache
        $formats = ['thumbnail', 'medium', 'large'];
        foreach ($formats as $format) {
            $cachePath = $cacheBasePath . $format . '/' . $filename;
            if ($this->filesystem->exists($cachePath)) {
                $this->filesystem->remove($cachePath);
            }
        }
    }
}
