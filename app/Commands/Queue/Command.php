<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue;

use Mediatag\Core\MediaCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'queue', description: 'Add files to Database', aliases: ['update'])]
final class Command extends MediaCommand
{
    public const USE_LIBRARY   = false;

    public const USE_SEARCH    = false;

    public static $DEFAULT_CMD = true;

    public $command            = [
        'queue'     => [
            'init' => null,
            'exec' => null,
        ],


    ];
}
