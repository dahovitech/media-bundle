<?php

declare(strict_types=1);

namespace DahoviTech\MediaBundle\Command;

use DahoviTech\MediaBundle\Service\MediaManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'dahovi-tech:media:cleanup-expired',
    description: 'Supprime les médias expirés'
)]
class CleanupExpiredMediaCommand extends Command
{
    public function __construct(
        private MediaManager $mediaManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Nettoyage des médias expirés');

        try {
            $count = $this->mediaManager->cleanupExpiredMedia();
            
            if ($count > 0) {
                $io->success(sprintf('%d médias expirés ont été supprimés.', $count));
            } else {
                $io->info('Aucun média expiré trouvé.');
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors du nettoyage : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
