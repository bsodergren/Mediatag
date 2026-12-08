<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Clip\Commands\Short;

// use Mediatag\Commands\Clip\Lang;
use Mediatag\Commands\Clip\Options;
use Mediatag\Traits\Translate;
use Symfony\Component\Console\Input\InputOption;

class ShortOptions extends Options
{
    use Lang;
    use Translate;

    // public $options = ['Test'];

    public function Definitions()
    {
        self::$Class   = __CLASS__;
        $parentOptions = []; // parent::Definitions();
        $options       = [
            ['start', 'S', InputOption::VALUE_REQUIRED, self::text('L_CLIP_START_TIME')],
            ['end', 'E', InputOption::VALUE_REQUIRED, self::text('L_CLIP_END_TIME')],
            ['output', 'o', InputOption::VALUE_REQUIRED, self::text('L__CLIP_OUTPUT')],
            ['overwrite', 'y', InputOption::VALUE_NONE, self::text('L__CLIP_MERGED_OVERWRITE')],
            ['break'],
        ];

        return array_merge($parentOptions, $options);
    }
}
