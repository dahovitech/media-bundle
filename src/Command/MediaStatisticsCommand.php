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
    name: 'dahovi-tech:media:statistics',
    description: 'Affiche les statistiques des médias'
)]
class MediaStatisticsCommand extends Command
{
    public function __construct(
        private MediaManager $mediaManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Statistiques des médias');

        try {
            $stats = $this->mediaManager->getStatistics();

            $io->section('Vue d\'ensemble');
            $io->table(
                ['Métrique', 'Valeur'],
                [
                    ['Total des médias', $stats['total']],
                    ['Taille totale', $this->formatBytes($stats['total_size'])],
                    ['Taille moyenne', $this->formatBytes($stats['average_size'])],
                ]
            );

            if (!empty($stats['by_type'])) {
                $io->section('Répartition par type');
                $typeData = [];
                foreach ($stats['by_type'] as $typeInfo) {
                    $typeData[] = [$typeInfo['type'], $typeInfo['count']];
                }
                $io->table(['Type', 'Nombre'], $typeData);
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error('Erreur lors de la récupération des statistiques : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = $bytes > 0 ? floor(log($bytes, 1024)) : 0;
        return number_format($bytes / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
    }
}
