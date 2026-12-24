<?php
/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue\Commands\Show;

use Mediatag\Commands\Queue\Lang;
use Mediatag\Core\MediaCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Description for Show Command
 *
 * @version 2026-12-24 07:04:15
 */
#[AsCommand(name: 'show', description: 'Description for Show Command')]
class ShowCommand extends MediaCommand
{
    use Lang;

    public const USE_LIBRARY = false;

    public const USE_SEARCH = false;

    public $command = ['show' => ['showMethod' => null]];
}
