<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Clip\Commands\Short;

use Mediatag\Core\MediaCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'short', description: 'Short Shorts to video file')]
final class ShortCommand extends MediaCommand
{
    public const USE_LIBRARY = false;

    public const USE_SEARCH  = false;

    public $command          = [
        'short' => [
            'init'  => null,
            'createShortFile' =>null ],
    ];
}
