<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue\Commands\Runjob;

use Mediatag\Commands\Queue\Lang;
use Mediatag\Core\MediaCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Description for Runjob Command
 *
 * @version 2026-12-19 13:59:12
 */
#[AsCommand(name: 'runjob', description: 'Description for Runjob Command')]
class RunjobCommand extends MediaCommand
{
    use Lang;

    public const USE_LIBRARY = false;

    public const USE_SEARCH = false;

    public $command = ['runjob' => ['execQueue' => null]];
}
