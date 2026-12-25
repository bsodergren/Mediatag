<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue;

use Mediatag\Core\MediaOptions;
use Mediatag\Traits\Translate;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class Options extends MediaOptions
{
    use Lang;
    use Translate;

    // public $options = ['Test'];
    public $options = ['Default'];

    public function Definitions()
    {
        // utminfo(func_get_args());

        self::$Class = __CLASS__;

        return [
            // ['paths', 'P', InputOption::VALUE_NONE, self::text('L__DB_PATH_UPDATE')],
            // ['all', 'a', InputOption::VALUE_NONE, self::text('L__DB_ADD')],
            // ['break'],

        ];
    }

    // public function Arguments($varName = null, $description = null)
    // {
    //     // utminfo(func_get_args());

    //     return [$varName, InputArgument::OPTIONAL, $description];
    // }
}
