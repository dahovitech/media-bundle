<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle;

use DahoviTech\MediaBundle\DependencyInjection\DahoviTechMediaExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class DahoviTechMediaBundle extends AbstractBundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        if (null === $this->extension) {
            $this->extension = new DahoviTechMediaExtension();
        }

        return $this->extension;
    }
}
