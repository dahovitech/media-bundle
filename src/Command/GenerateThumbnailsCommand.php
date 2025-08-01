<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Command;

use DahoviTech\MediaBundle\Service\MediaManager;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Liip\ImagineBundle\Imagine\Data\DataManager;
use Liip\ImagineBundle\Imagine\Filter\FilterManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'dahovi-tech:media:generate-thumbnails',
    description: 'Génère les thumbnails pour tous les médias images'
)]
class GenerateThumbnailsCommand extends Command
{
    public function __construct(
        private MediaManager $mediaManager,
        private CacheManager $cacheManager,
        private DataManager $dataManager,
        private FilterManager $filterManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Force la régénération des thumbnails existants')
            ->addOption('filter', null, InputOption::VALUE_OPTIONAL, 'Filtre spécifique à appliquer', 'thumbnail');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = $input->getOption('force');
        $filter = $input->getOption('filter');

        $io->title('Génération des thumbnails');

        try {
            $images = $this->mediaManager->getImages();
            $total = count($images);

            if ($total === 0) {
                $io->info('Aucune image trouvée.');
                return Command::SUCCESS;
            }

            $io->progressStart($total);
            $generated = 0;
            $skipped = 0;
            $errors = 0;

            foreach ($images as $media) {
                try {
                    $path = $media->getFilename();
                    
                    if (!$path) {
                        $skipped++;
                        $io->progressAdvance();
                        continue;
                    }

                    // Vérifier si le thumbnail existe déjà
                    if (!$force && $this->cacheManager->isStored($path, $filter)) {
                        $skipped++;
                        $io->progressAdvance();
                        continue;
                    }

                    // Générer le thumbnail
                    $binary = $this->dataManager->find($filter, $path);
                    $filteredBinary = $this->filterManager->applyFilter($binary, $filter);
                    $this->cacheManager->store($filteredBinary, $path, $filter);

                    $generated++;

                } catch (\Exception $e) {
                    $errors++;
                    if ($output->isVerbose()) {
                        $io->error(sprintf('Erreur pour %s: %s', $media->getName(), $e->getMessage()));
                    }
                }

                $io->progressAdvance();
            }

            $io->progressFinish();

            $io->section('Résultats');
            $io->table(
                ['Statut', 'Nombre'],
                [
                    ['Générés', $generated],
                    ['Ignorés', $skipped],
                    ['Erreurs', $errors],
                    ['Total', $total],
                ]
            );

            if ($errors > 0) {
                $io->warning(sprintf('%d erreurs sont survenues lors de la génération.', $errors));
                return Command::FAILURE;
            }

            $io->success('Génération des thumbnails terminée avec succès.');
            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la génération des thumbnails : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
