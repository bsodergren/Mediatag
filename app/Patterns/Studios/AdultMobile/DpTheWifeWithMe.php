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
            'artist' => [
                'pattern'             => '/([a-zA-Z]{1,})[_-]([sSeE_0-9]{1,})_([a-zA-Z_]{1,})_([0-9p]{0,5}_?.*)/i',
                'delim'               => '_',
                'match'               => 3,
                'artistFirstNameOnly' => false,
            ],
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

    public function getepisode()
    {
        $regex =  $this->getKeyValue('episode', 'pattern');
        $matchIdx =  $this->getKeyValue('episode', 'match');
        $success = preg_match($regex, basename($this->video_file), $output_array);
        $episode = $output_array[$matchIdx];
        if ($episode == '') {
            $episode = '01';        }

        return $episode;
    }

    public function getscene()
    {
        $regex =  $this->getKeyValue('scene', 'pattern');
        $matchIdx =  $this->getKeyValue('scene', 'match');

        $success = preg_match($regex, basename($this->video_file), $output_array);

        $episode = $output_array[$matchIdx];
if ($episode == '') {
    $episode = '01';
}

        return $episode;
    }
}
