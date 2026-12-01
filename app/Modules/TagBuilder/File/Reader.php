<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\TagBuilder\File;

use Mediatag\Core\Mediatag;
use Mediatag\Modules\Filesystem\MediaFile as File;
use Mediatag\Modules\TagBuilder\File\StudioReader;
use Mediatag\Modules\TagBuilder\Patterns;
use Mediatag\Modules\TagBuilder\TagReader;
use Mediatag\Utilities\ScriptWriter;
use Nette\Utils\Strings;
use UTM\Bundle\Monolog\UTMLog;
use UTM\Utilities\Debug\Debug;
use UTM\Utilities\Option;

use function array_key_exists;
use function dirname;

include_once __DATA_MAPS__ . '/StudioMap.php';

class Reader extends TagReader
{
    use StudioReader;

    public $genre;

    public $title;

    public $studio;

    public $network;

    public $videoData;

    public $video_file;

    public $video_path;

    public $tag_array = [];

    public $video_key;

    public $className;

    public $video_library;

    private $PatternObject;

    public static $PatternClass;

    public static $PatternClassObj;

    public function __construct($videoData)
    {
        // utminfo(func_get_args());
        // if($this->videoData === null){
        //     $this->videoData = $videoData;
        // }
        $this->videoData = $videoData;
        $this->expandArray($videoData);

        $className       = $this->video_library;
        $classPath       = 'Mediatag\\Patterns\\';

        $networkName     = '';



        $this->getStudio();

        $studioName      = $this->getStudioClass($this->studio);


        $this->getnetwork();

        $networkName     = $this->getStudioClass($this->network);
        $studioClass     = $classPath . $this->video_library . $networkName . $studioName;

        // if (Option::isTrue('addNetwork')) {
        //     $networkName      = Option::getValue('addNetwork', 1);
        //     $networkClassName = $this->getStudioClass($networkName);
        //     $networkClass     = $classPath . $this->video_library . $networkClassName;
        //     if (! class_exists($networkClass)) {
        //         $classOption = [
        //             'Studio'  => $networkName,
        //             'network' => $networkName,
        //         ];
        //         ScriptWriter::addPattern($networkClassName, ucwords($networkName), $classOption);
        //     }
        // }

        $classAttm[]     = $studioClass;
        // // utmdump($this->video_key);
        if (str_starts_with($this->video_key, 'x')) {
            // utmdd($studioClass,class_exists($studioClass) );
            if ((! class_exists($studioClass) || Option::isTrue('addClass'))
                && ($this->video_library == 'Studios')
            ) { // || 'HomeVideos' == $this->video_library)) {
                // UTMlog::Logger('File Studio className', $className);
                //
                // if (Option::isTrue('addClass')) {

                // utmdump('Adding Studio Class', $studioClass, class_exists($studioClass));

                $this->writeStudioClass();
                // }

                $classAttm[] = $studioClass;

                if (! class_exists($studioClass)) {
                    $studioClass = 'Mediatag\\Modules\\TagBuilder\\Patterns';
                    $classAttm[] = $studioClass;
                }
            }
        }

        // utmdd('Studio Class', $studioClass, class_exists($studioClass));
        if (class_exists($studioClass)) {
            //  $this->PatternObject             = Patterns::getClassObject($studioClass, $this);
            // $this->PatternObject->video_file = $this->video_file;
            self::$PatternClass                = $studioClass;

            $this->PatternObject               = new $studioClass($this);

            // utmdd($this->PatternObject->network);
            $this->PatternObject->video_file   = $this->video_file;
            self::$PatternClassObj             = $this->PatternObject;

            foreach (ARTIST_MAP as $k => $v) {
                $key                  = $v['name'];
                $rep                  = $v['replacement'];
                if ($rep == '') {
                    $rep = $key;
                }
                $rep                  = ucwords(str_replace('_', ' ', $rep));
                $artist_matches[$key] = $rep;
            }
            foreach ($this->PatternObject->artist_match as $key => $rep) {
                if ($rep == '') {
                    $rep = $key;
                }
                $key                  = strtolower(str_replace(' ', '_', $key));
                $rep                  = ucwords(str_replace('_', ' ', $rep));
                $artist_matches[$key] = $rep;
            }
            $this->PatternObject->artist_match = $artist_matches;
        }
    }

    public function getStudioClass($studio)
    {
        // utminfo(func_get_args());

        if (str_contains($studio, ':')) {
            $studio = Strings::before($studio, ':');
        }

        $className = ucwords($studio);
        $className = str_replace(' ', '', $className);
        $className = str_replace('-', '', $className);

        $className = str_replace('&', '_', $className);

        $className = str_replace("'", '', $className);
        $className = str_replace('’', '', $className);
        $className = trim($className);
        if ($className == '') {
            return '';
        }

        return '\\' . $this->mapStudio($className);
    }

    /**
     * Summary of __call.
     */
    public function __call($method, $arg)
    {
        // utminfo(func_get_args());

        $getMethod = 'get' . ucfirst($method);
        Mediatag::notice("__call method =>'{method}' ", ['method' => $getMethod]);
        if (method_exists($this, $getMethod)) {
            $this->tag_array[$method] = $this->{$getMethod}();
            // utmdump([$this->tag_array, $method]);
        } else {
            if ($this->PatternObject !== null) {
                if (method_exists($this->PatternObject, $getMethod)) {
                    $this->tag_array[$method] = $this->PatternObject->{$getMethod}($arg);
                }
                if (method_exists($this->PatternObject, $method)) {
                    return $this->PatternObject->{$method}($arg[0]);
                }
                // } else {
            }
        }

        return null;
        // //
    }

    public function mapStudio($studio)
    {
        // utminfo(func_get_args());

        $key = strtolower($studio);
        if (\array_key_exists($key, STUDIO_MAP)) {
            return STUDIO_MAP[$key];
        }

        return $studio;
    }

    public function getNetwork()
    {
        // utminfo(func_get_args());

        if ($this->network === null) {
            $this->network = $this->getFileTag('Network');
        }


        if ($this->network === null) {
            $tags = $this->getJsonValues('network');


            if ($tags !== null) {
                if(array_key_exists('network', $tags)){
                    $this->network = $tags['network'];
                } else {
                    $this->network = null;
                }
            }

        }

        if ($this->network === null) {
            $networkPath    = str_replace(__LIBRARY_HOME__ . '/', '', \dirname($this->video_path));
            $networkPathPcs = explode('/', $networkPath);
            if (\count($networkPathPcs) > 1) {
                $this->network = $networkPathPcs[0];
            }
        }

        foreach (__SKIP_STUDIOS__ as $k) {
            if ($this->network == $k) {
                $this->network = null;
            }
        }

        return $this->network;
    }

    public function getStudio()
    {
        // utminfo(func_get_args());
        if ($this->studio === null) {
            if (File::isPornhubfile($this->video_file) == false) {
                //  utmdd('Not PH File', $this->video_file,$this->video_key);
                $this->notPhFile();
            }

            if (File::isPornhubfile($this->video_file) == true) {

                $this->isPhFile();
            }
        }

        return $this->studio;
    }

    public function getGenre()
    {
        // utminfo(func_get_args());

        $genre = '';
        if ($this->genre === null) {
            $res      = $this->getFileTag('genre');
            $filename = \dirname($this->video_file);

            $success  = preg_match(__GENRE_REGEX__, $filename, $matches);
            if ($success == true) {
                $this->genre = $matches[1];
                //  $genre = $matches[1];
            }
        }

        return $this->genre;
    }

    public function getTitle()
    {
        // utminfo(func_get_args());
        if ($this->title === null) {
            $res = $this->getFileTag('title');
            if ($res !== false) {
                $this->title = $res;

                return $res;
            }
        }

        return null;
    }

  public function getSeason()
    {
        // utminfo(func_get_args());
        $res = $this->getFileTag('season');
        if ($res === false) {
            return null;
        }
        return $res;
    }
    public function getEpisode()
    {
        // utminfo(func_get_args());
        $res = $this->getFileTag('episode');
        if ($res === false) {
            return null;
        }

        return $res;
    }

    public function getArtist()
    {
        // utminfo(func_get_args());

        $res = $this->getFileTag('artist');
        // utmdump($res);
        if ($res === false) {
            return null;
        }

        return $res;
    }

    public function getKeyword()
    {
        // utminfo(func_get_args());
    }

    public function getFileTag($tag)
    {
        // utminfo(func_get_args());

        $result = null;
        $method = 'get' . $tag;
        $use    = 0;
        //  // UTMlog::Logger('Class', $className);
        // UTMlog::Logger('method', $method);

        if ($this->PatternObject !== null) {
            // utmdump([get_class($this->PatternObject), $method]);
            $result = $this->PatternObject->{$method}();
            $use    = 1;
            //  } else {
            //     $result =  $this->{$method}();
        }
        return $result;
    }
}
