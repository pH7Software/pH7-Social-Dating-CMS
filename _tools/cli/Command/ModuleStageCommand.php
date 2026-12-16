<?php

declare(strict_types=1);

namespace PH7\Cli\Command;

use PH7\Cli\Module\ModulePackage;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ModuleStageCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('module:stage')
            ->setDescription('Verify a trusted module ZIP and prepare it for Module Manager')
            ->addArgument('archive', InputArgument::REQUIRED, 'Path to the downloaded ZIP')
            ->addArgument('sha256', InputArgument::REQUIRED, 'Expected SHA-256 from the purchase or release page');
    }

    protected function execute(InputInterface $oInput, OutputInterface $oOutput): int
    {
        $oIo = new SymfonyStyle($oInput, $oOutput);
        try {
            $sModule = (new ModulePackage(PH7_ROOT_PROJECT))->stage(
                (string)$oInput->getArgument('archive'),
                (string)$oInput->getArgument('sha256')
            );
        } catch (\RuntimeException $oException) {
            $oIo->error($oException->getMessage());

            return Command::FAILURE;
        }

        $oIo->success("Module $sModule is ready in Module Manager.");
        $oIo->text('Open your administration panel, select Modules, and choose Install. Review the module instructions.');

        return Command::SUCCESS;
    }
}
