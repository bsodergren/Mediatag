<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Patterns\Studios\AdultMobile;

use Mediatag\Modules\TagBuilder\Patterns;

class DpTheWifeWithMe extends AdultMobile
{
    public $studio = 'Dp The Wife With Me';

    public $network = 'Adult Mobile';

    public $regex           = [
        'dpthewifewithme' => [
            'episode'  => [
                'pattern' => '/[a-zA-Z-]+([\d]{0,2})-scene-([\d]{0,2})/i',
                // 'pattern' => '/(([a-zA-Z0-9]+))\_s[0-9]{2,3}\_(.*)\_[0-9]{1,4}.*/i',
                'delim'   => '_',
                'match'   => 1,
            ],
            'scene'  => [
                'pattern' => '/[a-zA-Z-]+([\d]{0,2})-scene-([\d]{0,2})/i',
                // 'pattern' => '/(([a-zA-Z0-9]+))\_s[0-9]{2,3}\_(.*)\_[0-9]{1,4}.*/i',
                'delim'   => '_',
                'match'   => 2,
            ],
        ],
    ];

    private function parseFileForDVDParams($type)
    {
        $value = null;
        $regex =  $this->getKeyValue($type, 'pattern');
        $matchIdx =  $this->getKeyValue($type, 'match');
        if (preg_match($regex, basename($this->video_file), $output_array)) {
            $value = $output_array[$matchIdx];
            if ($value == '' || $value === null) {
                $value = '1';
            }
            $value = ltrim($value, ' 0');
        }

        return $value;

    }

    public function getepisode()
    {

        return $this->parseFileForDVDParams('episode');
    }

    public function getscene()
    {
        return $this->parseFileForDVDParams('scene');

    }
}


// const DPMYWIFE_REGEX_COMMON = '/([a-z\-]+)-?([0-9]{1,2})?-scene-([0-9]+)_?(.*)?\_[0-9pk]{1,5}.mp4/i';

// use Mediatag\Patterns\Studios\MileHighMedia\MileHighMedia;

// class DpMyWifeWithMe extends MileHighMedia
// {
//     public $studio = 'Dp My Wife With Me';

//     // public $network = 'Mile High Media';

//     public $regex  = [
//         'dpmywifewithme' => [
//             'artist' => [
//                 'pattern'             => DPMYWIFE_REGEX_COMMON,
//                 'delim'               => '-',
//                 'match'               => 4,
//                 'artistFirstNameOnly' => true,
//             ],
//             'title'  => [
//                 'pattern' => DPMYWIFE_REGEX_COMMON,
//                 'delim'   => '-',
//                 'match'   => 1,
//             ],
//         ],
//     ];

//     public function __construct($object)
//     {
//         parent::boot($this);
//         parent::__construct($object);
//     }
// }
