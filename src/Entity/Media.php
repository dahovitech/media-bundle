<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use DahoviTech\MediaBundle\Repository\MediaRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Annotation as Vich;

#[ORM\Entity(repositoryClass: MediaRepository::class)]
#[ORM\Table(name: 'dahovi_media')]
#[ORM\HasLifecycleCallbacks]
#[Vich\Uploadable]
#[ApiResource(
    operations: [
        new GetCollection(normalizationContext: ['groups' => ['media:read']]),
        new Get(normalizationContext: ['groups' => ['media:read', 'media:detail']]),
        new Post(
            inputFormats: ['multipart' => ['multipart/form-data']],
            denormalizationContext: ['groups' => ['media:write']],
            normalizationContext: ['groups' => ['media:read']]
        ),
        new Put(denormalizationContext: ['groups' => ['media:update']]),
        new Delete()
    ],
    normalizationContext: ['groups' => ['media:read']],
    denormalizationContext: ['groups' => ['media:write']]
)]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['media:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['media:read', 'media:write', 'media:update'])]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['media:read', 'media:write', 'media:update'])]
    #[Assert\Length(max: 500)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    #[Groups(['media:read'])]
    private ?string $filename = null;

    #[ORM\Column(length: 255)]
    #[Groups(['media:read'])]
    private ?string $originalFilename = null;

    #[ORM\Column(length: 100)]
    #[Groups(['media:read'])]
    private ?string $mimeType = null;

    #[ORM\Column]
    #[Groups(['media:read'])]
    private ?int $size = null;

    #[ORM\Column(length: 50)]
    #[Groups(['media:read'])]
    private ?string $type = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['media:read', 'media:detail'])]
    private ?array $metadata = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['media:read'])]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['media:read'])]
    private ?\DateTimeInterface $updatedAt = null;

    #[Vich\UploadableField(mapping: 'media_files', fileNameProperty: 'filename', originalName: 'originalFilename', size: 'size', mimeType: 'mimeType')]
    #[Groups(['media:write'])]
    #[Assert\File(
        maxSize: '10M',
        mimeTypes: [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'text/plain',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]
    )]
    private ?File $file = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['media:read', 'media:write', 'media:update'])]
    private ?string $altText = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['media:read', 'media:detail'])]
    private ?int $width = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['media:read', 'media:detail'])]
    private ?int $height = null;

    #[ORM\Column(length: 32)]
    #[Groups(['media:read'])]
    private ?string $hash = null;

    #[ORM\Column(options: ['default' => true])]
    #[Groups(['media:read', 'media:write', 'media:update'])]
    private bool $isPublic = true;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Groups(['media:read', 'media:write', 'media:update'])]
    private ?\DateTimeInterface $expiresAt = null;

    #[Groups(['media:read'])]
    public function getUrl(): ?string
    {
        return $this->filename ? '/uploads/media/' . $this->filename : null;
    }

    #[Groups(['media:read'])]
    public function getThumbnailUrl(): ?string
    {
        if (!$this->isImage()) {
            return null;
        }
        return '/media/cache/thumbnail/' . $this->filename;
    }

    #[Groups(['media:read'])]
    public function isImage(): bool
    {
        return in_array($this->type, ['image']);
    }

    #[Groups(['media:read'])]
    public function isPdf(): bool
    {
        return $this->type === 'pdf';
    }

    #[Groups(['media:read'])]
    public function isDocument(): bool
    {
        return in_array($this->type, ['document', 'text']);
    }

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
        $this->generateHash();
        $this->determineType();
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new \DateTime();
    }

    private function generateHash(): void
    {
        $this->hash = md5(uniqid('', true));
    }

    private function determineType(): void
    {
        if (!$this->mimeType) {
            return;
        }

        if (str_starts_with($this->mimeType, 'image/')) {
            $this->type = 'image';
        } elseif ($this->mimeType === 'application/pdf') {
            $this->type = 'pdf';
        } elseif (str_starts_with($this->mimeType, 'text/') || 
                  str_contains($this->mimeType, 'document') || 
                  str_contains($this->mimeType, 'word')) {
            $this->type = 'document';
        } else {
            $this->type = 'other';
        }
    }

    // Getters and Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(?string $filename): static
    {
        $this->filename = $filename;
        return $this;
    }

    public function getOriginalFilename(): ?string
    {
        return $this->originalFilename;
    }

    public function setOriginalFilename(?string $originalFilename): static
    {
        $this->originalFilename = $originalFilename;
        return $this;
    }

    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(?string $mimeType): static
    {
        $this->mimeType = $mimeType;
        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(?int $size): static
    {
        $this->size = $size;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getFile(): ?File
    {
        return $this->file;
    }

    public function setFile(?File $file): static
    {
        $this->file = $file;
        if (null !== $file) {
            $this->updatedAt = new \DateTime();
        }
        return $this;
    }

    public function getAltText(): ?string
    {
        return $this->altText;
    }

    public function setAltText(?string $altText): static
    {
        $this->altText = $altText;
        return $this;
    }

    public function getWidth(): ?int
    {
        return $this->width;
    }

    public function setWidth(?int $width): static
    {
        $this->width = $width;
        return $this;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function setHeight(?int $height): static
    {
        $this->height = $height;
        return $this;
    }

    public function getHash(): ?string
    {
        return $this->hash;
    }

    public function setHash(?string $hash): static
    {
        $this->hash = $hash;
        return $this;
    }

    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeInterface $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }
}
