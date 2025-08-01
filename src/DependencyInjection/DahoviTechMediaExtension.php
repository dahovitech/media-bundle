<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class DahoviTechMediaExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Enregistrement des paramètres de configuration
        $container->setParameter('dahovi_tech_media.config', $config);
        $container->setParameter('dahovi_tech_media.upload_path', $config['upload_path']);
        $container->setParameter('dahovi_tech_media.max_file_size', $config['max_file_size']);
        $container->setParameter('dahovi_tech_media.allowed_extensions', $config['allowed_extensions']);
        $container->setParameter('dahovi_tech_media.image_formats', $config['image_formats']);
        $container->setParameter('dahovi_tech_media.storage_adapter', $config['storage']['adapter']);
        $container->setParameter('dahovi_tech_media.cdn_url', $config['cdn']['url']);

        // Chargement des services
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'dahovi_tech_media';
    }
}
