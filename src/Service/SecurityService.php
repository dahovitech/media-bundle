<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Service;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SecurityService
{
    public function __construct(
        private array $config
    ) {
    }

    /**
     * Valide un fichier selon les règles de sécurité configurées
     */
    public function validateFile(File $file): void
    {
        $this->validateFileSize($file);
        $this->validateFileExtension($file);
        $this->validateMimeType($file);
        $this->validateFileContent($file);
        
        if ($this->config['security']['scan_for_viruses'] ?? false) {
            $this->scanForViruses($file);
        }
    }

    /**
     * Valide la taille du fichier
     */
    private function validateFileSize(File $file): void
    {
        $maxSize = $this->config['max_file_size'] ?? 10485760; // 10MB par défaut
        
        if ($file->getSize() > $maxSize) {
            throw new \InvalidArgumentException(
                sprintf('Le fichier est trop volumineux. Taille maximale autorisée : %s Mo', 
                round($maxSize / 1024 / 1024, 2))
            );
        }

        if ($file->getSize() === 0) {
            throw new \InvalidArgumentException('Le fichier est vide');
        }
    }

    /**
     * Valide l'extension du fichier
     */
    private function validateFileExtension(File $file): void
    {
        $allowedExtensions = $this->config['allowed_extensions'] ?? [];
        
        if (empty($allowedExtensions)) {
            return; // Pas de restriction si aucune extension n'est configurée
        }

        $extension = strtolower($file->getExtension());
        
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new \InvalidArgumentException(
                sprintf('Extension de fichier non autorisée : %s. Extensions autorisées : %s', 
                $extension, implode(', ', $allowedExtensions))
            );
        }
    }

    /**
     * Valide le type MIME du fichier
     */
    private function validateMimeType(File $file): void
    {
        $allowedMimeTypes = $this->config['security']['mime_types'] ?? [];
        
        if (empty($allowedMimeTypes)) {
            return; // Pas de restriction si aucun type MIME n'est configuré
        }

        $mimeType = $file->getMimeType();
        
        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            throw new \InvalidArgumentException(
                sprintf('Type de fichier non autorisé : %s. Types autorisés : %s', 
                $mimeType, implode(', ', $allowedMimeTypes))
            );
        }
    }

    /**
     * Valide le contenu du fichier pour détecter les fichiers malveillants
     */
    private function validateFileContent(File $file): void
    {
        // Vérification que l'extension correspond au contenu réel du fichier
        $realMimeType = $this->getRealMimeType($file);
        $declaredMimeType = $file->getMimeType();

        if ($realMimeType && $declaredMimeType && !$this->areMimeTypesCompatible($realMimeType, $declaredMimeType)) {
            throw new \InvalidArgumentException(
                sprintf('Le contenu du fichier ne correspond pas à son extension. Type détecté : %s, type déclaré : %s', 
                $realMimeType, $declaredMimeType)
            );
        }

        // Vérification de signatures de fichiers malveillants
        $this->checkMaliciousSignatures($file);

        // Vérifications spécifiques par type de fichier
        if (str_starts_with($declaredMimeType, 'image/')) {
            $this->validateImageFile($file);
        } elseif ($declaredMimeType === 'application/pdf') {
            $this->validatePdfFile($file);
        }
    }

    /**
     * Obtient le vrai type MIME basé sur le contenu du fichier
     */
    private function getRealMimeType(File $file): ?string
    {
        if (!function_exists('finfo_open')) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file->getPathname());
        finfo_close($finfo);

        return $mimeType ?: null;
    }

    /**
     * Vérifie si deux types MIME sont compatibles
     */
    private function areMimeTypesCompatible(string $realMimeType, string $declaredMimeType): bool
    {
        // Types MIME identiques
        if ($realMimeType === $declaredMimeType) {
            return true;
        }

        // Correspondances connues
        $compatibleMimeTypes = [
            'image/jpeg' => ['image/jpg'],
            'image/jpg' => ['image/jpeg'],
            'text/plain' => ['text/x-generic'],
            'application/zip' => ['application/x-zip-compressed'],
        ];

        if (isset($compatibleMimeTypes[$realMimeType])) {
            return in_array($declaredMimeType, $compatibleMimeTypes[$realMimeType], true);
        }

        if (isset($compatibleMimeTypes[$declaredMimeType])) {
            return in_array($realMimeType, $compatibleMimeTypes[$declaredMimeType], true);
        }

        return false;
    }

    /**
     * Vérifie les signatures de fichiers malveillants
     */
    private function checkMaliciousSignatures(File $file): void
    {
        $content = file_get_contents($file->getPathname(), false, null, 0, 1024); // Lire les premiers 1024 octets
        
        if ($content === false) {
            throw new \InvalidArgumentException('Impossible de lire le contenu du fichier');
        }

        // Signatures de fichiers exécutables
        $maliciousSignatures = [
            'MZ',           // PE/DOS executable
            '#!/bin/',      // Script shell
            '<?php',        // Script PHP
            '<script',      // Script JavaScript/HTML
            'javascript:',  // JavaScript URL
            'vbscript:',   // VBScript URL
        ];

        foreach ($maliciousSignatures as $signature) {
            if (str_contains($content, $signature)) {
                throw new \InvalidArgumentException(
                    'Le fichier contient du code potentiellement malveillant'
                );
            }
        }

        // Vérification de l'injection de code dans les noms de fichiers
        if ($file instanceof UploadedFile) {
            $this->validateFilename($file->getClientOriginalName());
        }
    }

    /**
     * Valide spécifiquement les fichiers image
     */
    private function validateImageFile(File $file): void
    {
        // Vérifier que le fichier est bien une image valide
        $imageInfo = @getimagesize($file->getPathname());
        
        if ($imageInfo === false) {
            throw new \InvalidArgumentException('Le fichier image n\'est pas valide ou est corrompu');
        }

        // Vérifier les dimensions minimales et maximales
        $minWidth = 1;
        $minHeight = 1;
        $maxWidth = 10000;
        $maxHeight = 10000;

        if ($imageInfo[0] < $minWidth || $imageInfo[1] < $minHeight) {
            throw new \InvalidArgumentException(
                sprintf('L\'image est trop petite. Dimensions minimales : %dx%d pixels', $minWidth, $minHeight)
            );
        }

        if ($imageInfo[0] > $maxWidth || $imageInfo[1] > $maxHeight) {
            throw new \InvalidArgumentException(
                sprintf('L\'image est trop grande. Dimensions maximales : %dx%d pixels', $maxWidth, $maxHeight)
            );
        }
    }

    /**
     * Valide spécifiquement les fichiers PDF
     */
    private function validatePdfFile(File $file): void
    {
        $content = file_get_contents($file->getPathname(), false, null, 0, 1024);
        
        if (!str_starts_with($content, '%PDF-')) {
            throw new \InvalidArgumentException('Le fichier PDF n\'est pas valide');
        }

        // Vérifier la présence de JavaScript dans le PDF (potentiellement malveillant)
        $fullContent = file_get_contents($file->getPathname());
        if (str_contains($fullContent, '/JavaScript') || str_contains($fullContent, '/JS')) {
            throw new \InvalidArgumentException('Les fichiers PDF contenant du JavaScript ne sont pas autorisés');
        }
    }

    /**
     * Valide le nom de fichier
     */
    private function validateFilename(string $filename): void
    {
        // Caractères interdits dans les noms de fichiers
        $forbiddenChars = ['<', '>', ':', '"', '|', '?', '*', "\0"];
        
        foreach ($forbiddenChars as $char) {
            if (str_contains($filename, $char)) {
                throw new \InvalidArgumentException(
                    sprintf('Le nom de fichier contient des caractères interdits : %s', $char)
                );
            }
        }

        // Vérifier la longueur du nom de fichier
        if (strlen($filename) > 255) {
            throw new \InvalidArgumentException('Le nom de fichier est trop long (maximum 255 caractères)');
        }

        // Vérifier les noms réservés (Windows)
        $reservedNames = ['CON', 'PRN', 'AUX', 'NUL', 'COM1', 'COM2', 'COM3', 'COM4', 'COM5', 'COM6', 'COM7', 'COM8', 'COM9', 'LPT1', 'LPT2', 'LPT3', 'LPT4', 'LPT5', 'LPT6', 'LPT7', 'LPT8', 'LPT9'];
        $nameWithoutExtension = pathinfo($filename, PATHINFO_FILENAME);
        
        if (in_array(strtoupper($nameWithoutExtension), $reservedNames, true)) {
            throw new \InvalidArgumentException('Le nom de fichier utilise un nom réservé par le système');
        }
    }

    /**
     * Scanne un fichier à la recherche de virus (nécessite ClamAV ou similar)
     */
    private function scanForViruses(File $file): void
    {
        if (!function_exists('shell_exec')) {
            return; // Pas de scan possible sans shell_exec
        }

        // Tentative de scan avec ClamAV
        $output = @shell_exec('clamscan --stdout --no-summary ' . escapeshellarg($file->getPathname()) . ' 2>/dev/null');
        
        if ($output && !str_contains($output, 'OK')) {
            throw new \InvalidArgumentException('Le fichier a été identifié comme potentiellement dangereux par l\'antivirus');
        }
    }

    /**
     * Génère un nom de fichier sécurisé
     */
    public function generateSecureFilename(string $originalFilename): string
    {
        if (!$this->config['security']['generate_secure_filename'] ?? true) {
            return $this->sanitizeFilename($originalFilename);
        }

        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $hash = hash('sha256', $originalFilename . uniqid('', true) . microtime());
        
        return substr($hash, 0, 32) . '.' . $extension;
    }

    /**
     * Assainit un nom de fichier en supprimant les caractères dangereux
     */
    public function sanitizeFilename(string $filename): string
    {
        // Supprimer les caractères dangereux
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // Supprimer les points multiples
        $filename = preg_replace('/\.+/', '.', $filename);
        
        // Supprimer les underscores multiples
        $filename = preg_replace('/_+/', '_', $filename);
        
        // Trimmer les caractères spéciaux en début/fin
        $filename = trim($filename, '._-');
        
        return $filename;
    }

    /**
     * Vérifie si un fichier est autorisé selon la configuration
     */
    public function isFileAllowed(File $file): bool
    {
        try {
            $this->validateFile($file);
            return true;
        } catch (\InvalidArgumentException $e) {
            return false;
        }
    }

    /**
     * Obtient la liste des extensions autorisées
     */
    public function getAllowedExtensions(): array
    {
        return $this->config['allowed_extensions'] ?? [];
    }

    /**
     * Obtient la liste des types MIME autorisés
     */
    public function getAllowedMimeTypes(): array
    {
        return $this->config['security']['mime_types'] ?? [];
    }

    /**
     * Obtient la taille maximale autorisée pour un fichier
     */
    public function getMaxFileSize(): int
    {
        return $this->config['max_file_size'] ?? 10485760;
    }
}
