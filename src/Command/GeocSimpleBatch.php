<?php

namespace App\Command;

use App\Service\GeocodeurBatchService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class GeocSimpleBatch extends \Symfony\Component\Console\Command\Command
{


    protected static $defaultName = 'geoc_simple_batch';
    protected static $defaultDescription = 'Géocodeur batch vision progression';

    private $batchService;

    public function __construct(string $name = null, GeocodeurBatchService $batchService)
    {
        $this->batchService = $batchService;
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this

//            ->addArgument('suffixe', InputArgument::REQUIRED, 'Suffixe de la table temporaire')
            //->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $io = new SymfonyStyle($input, $output);

        $ret = $this->batchService->geocodeSimple();


        $io->success('You have a new command! Now make it your own! Pass --help to see your options.');

        $output->writeln('Geocodage terminé '.$ret);


        return Command::SUCCESS;
    }
}