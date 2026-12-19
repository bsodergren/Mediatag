<?php

namespace Mediatag\Commands\Queue\Commands\Run;

use Mediatag\Commands\Queue\Lang;
use Mediatag\Core\MediaCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Description for Run Command
 *
 * @package Mediatag\Commands\Queue\Commands\Run
 * @version 2026-12-19 13:59:12
 */
#[AsCommand(name: 'run', description: 'Description for Run Command')]
class RunCommand extends MediaCommand
{
    use Lang;

    public const USE_LIBRARY = false;
    public const USE_SEARCH = true;

    public $command = ['run' => ['execQueue' => null]];
}
