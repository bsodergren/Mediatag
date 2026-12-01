<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Metatags;

use Mediatag\Modules\TagBuilder\TagBuilder;
use Mediatag\Utilities\MediaArray;

class Artist extends TagBuilder
{
    public static function clean($text, $file = null)
    {
        if ($text === '') {
            return null;
        }
        if ($text === false) {
            return null;
        }
        if ($text === 0) {
            return null;
        }
        if ($text === '0') {
            return null;
        }
        if ($text === null) {
            return null;
        }

        $delim     = ',';

        $artist_array = explode($delim, $text);

        foreach ($artist_array as $key => $name) {
            if (self::ignoreArtist($name)) {
                unset($artist_array[$key]);
            }
        }

        $artists = implode($delim, $artist_array);

        return $artists;
    }

    public static function ignoreArtist($name)
    {
        // utminfo(func_get_args());

        $name_key = strtolower($name);
        $name_key = str_replace(' ', '_', $name_key);
        $name_key = str_replace('.', '', $name_key);
        // utmdd(['ignoreArtist' => $name_key]);
        if (MediaArray::search(IGNORE_NAME_MAP, $name_key, true, true)) {
            return true;
        }

        return false;
    }
}
