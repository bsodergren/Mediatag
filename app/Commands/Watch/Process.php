<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Watch;

use Amp\File\File;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Display\Display;
use Mediatag\Modules\Display\MediaIndicator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process as SymfonyProcess;
use Mediatag\Bundle\Watcher\Configuration;
use Mediatag\Bundle\Watcher\Event\Event;
use Mediatag\Bundle\Watcher\Event\EventType;
use Mediatag\Bundle\Watcher\Watcher;
use Revolt\EventLoop;

use function array_map;
use function array_slice;
use function array_unique;
use function dirname;
use function memory_get_peak_usage;
use function Amp\File\getSize;

use const SIGINT;

class Process extends Mediatag
{
    use Helper;

    public $VideoList       = [];

    // public $defaultCommands = [
    //     'exec' => null,
    // ];

    // public $commandList     = [
    //     'colors' => [
    //         'colors' => null,
    //     ],
    // ];

    public static $progressIndicator;

    public static $progressIndicator3;

    public static $outLn;

    public static $outCmd;

    public static $out_e;

    public static $out_x;

    public Configuration $configuration;

    public $watcher;

    public function __construct(?InputInterface $input = null, ?OutputInterface $output = null, $args = null)
    {
        parent::boot($input, $output);

        $display                  = new Display(Mediatag::$output);
        //    self::$outCmd = $display->BarBottom;

        self::$progressIndicator  = new MediaIndicator('Top');
        self::$progressIndicator3 = new MediaIndicator('second');
        self::$progressIndicator->startIndicator('watching folder ' . __CURRENT_DIRECTORY__);
        self::$outLn              = $display->MetaBlockSection;
        self::$outCmd             = $display->VideoInfoSection;
        $this->configuration = Configuration::createForDirectories([__CURRENT_DIRECTORY__])
            ->withPollInterval(.5)
    // // do not watch directories
            ->withWatchDirectories(false)
    // // include only PHP files
            // ->withExtensions(['mp4'])
    // // do not watch for access
            // ->withWatchForAccess(true)
    // // do not watch for changes
            ->withWatchForChanges(true)
            ->withWatchForModifications(true);

    }
}
