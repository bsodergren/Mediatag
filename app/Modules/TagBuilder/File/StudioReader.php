<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\TagBuilder\File;

use Mediatag\Modules\TagBuilder\Json\Reader as jsonReader;
use Mediatag\Utilities\ScriptWriter;
use Symfony\Component\Filesystem\Filesystem;
use UTM\Utilities\Option;

use function array_key_exists;
use function count;

trait StudioReader
{



public function getGenres()
    {
        // utminfo(func_get_args());

        if ($this->genre == '' || is_null($this->genre)) {
            $filename = $this->video_file;

            $success  = preg_match(__GENRE_REGEX__, $filename, $matches);
            if ($success == true) {
                $this->genre = $matches[1];
            }
        }

        return $this->genre;
    }    private function studioParse()
    {
        $studio_dir   = (new Filesystem())->makePathRelative($this->video_path, __PLEX_HOME__ . '/' . __LIBRARY__);
        $studio_dir   = str_replace('/' . $this->getGenres() . '/', '', $studio_dir);

        $studio_dir = rtrim($studio_dir, '/');
        $arr          = explode('/', $studio_dir);

        $studio_array = [];
        foreach ($arr as $idx => $studio_string) {
            foreach (__SKIP_STUDIOS__ as $k) {
                if ($studio_string == $k) {
                    unset($studio_array[$idx]);

                    continue 2;
                }
                $studio_array[$idx] = $studio_string;
            }
        }

        return implode('/', $studio_array);
    }

    private function isPhFile()
    {
        // $json   = new jsonReader($this->videoData);
        // $return = $json->studio();


        // if (count($return) > 0) {
        //     if (array_key_exists('studio', $return)) {
        //         $this->studio = $return['studio'];
        //     }
        // }

        if ($this->studio === null) {
            $string       = $this->studioParse();

            $studio_array = explode('/', $string);

            if ($studio_array[0] !== null) {
                $this->studio = $studio_array[0];
                if (\array_key_exists('1', $studio_array)) {
                    $this->network =  $this->studio;
                    $this->studio  = $studio_array[1];
                }
                // $this->network = "Pornhub";
            }
        }

        // utmdd([$this->network, $this->studio]);
    }

    private function notPhFile()
    {
        $json         = new jsonReader($this->videoData);
// utmdd(__METHOD__);
        $return       = $json->studio();
        if (\count($return) > 0) {
            if (\array_key_exists('studio', $return)) {
                $this->studio = $return['studio'];
            }
        }
        if ($this->studio !== null) {
            return;
        }

        $studio_dir   = $this->studioParse();

        $studio       = '';
        if ($studio_dir != '') {
            $studio_dir = '/' . $studio_dir;
            $studio_dir = str_replace('//', '/', $studio_dir);
        }
        //        $studio_dir       = $this->studioParse();

        $success      = preg_match('/\/([\w& ]+)\/?([\w\W]+)?/i', $studio_dir, $matches);

        // UTMlog::Logger('File Studio Dir', $matches);
        if ($success == true) {
            if (\array_key_exists(2, $matches)) {
                $network = $matches[1];
                $studio  = $matches[2];
                foreach (__SKIP_STUDIOS__ as $k) {
                    if ($studio == $k) {
                        $studio = null;
                    }
                }
            } else {
                $studio = $matches[1];
                if ($studio != '') {
                    foreach (__SKIP_STUDIOS__ as $k) {
                        if ($studio == $k) {
                            $studio = null;
                        }
                    }
                }
            }
        }
        // utmdump($studio);
        $this->studio = $studio;
    }

    public function writeStudioClass()
    {
        $networkName = '';
        $studioName  = $this->getStudioClass($this->studio);

        $this->getnetwork();
        $networkName = trim($this->getStudioClass($this->network), '\\');

        $options     = Option::getValue('addClass', 1);
        if ($options === null) {
            $options = $this->studio;
        }

        if ($networkName != '') {
            $options = $this->network . '=' . $options;
        }

        $classOption = [];
        // utmdd($options);
        if ($options !== null) {
            $opt = explode('=', $options);
            if (\count($opt) > 1) {
                $classOption = [
                    'Studio'      => $opt[1],
                    'ExtendClass' => $this->getStudioClass($opt[0]),
                    'network'     => $opt[0],
                    'networkName' => $networkName,
                ];
            }
            //  utmdd($classOption);
            ScriptWriter::addPattern($studioName, ucwords($this->studio), $classOption);
        }
    }
}
