<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\TagBuilder;

use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\Storage;
use Mediatag\Modules\TagBuilder\File\Reader as FileReader;
use Mediatag\Modules\TagBuilder\Json\Reader as JsonReader;
use Mediatag\Traits\MetaTags;
use Mediatag\Utilities\MediaArray;
use UTM\Bundle\Monolog\UTMLog;
use UTM\Utilities\DynamicProperty;
use UTM\Utilities\Option;

use function array_key_exists;
use function defined;
include_once __DATA_MAPS__ . '/StudioMap.php';
class TagBuilder
{
    use DynamicProperty;
    use MetaTags;

    public static $dbConn;

    public $videoInfo;

    public $video_key;

    public $ReaderObj;

    public function __construct($key, $tagObj)
    {
        $this->video_key = $key;
        $this->ReaderObj = $tagObj;
    }

    public function getTags($videoInfo)
    {
        // utminfo(func_get_args());
        $DbUpdates   = [];
        $updates     = [];
        // UTMlog::Logger('ReaderObj', $this->ReaderObj);
        $jsonupdates = [];
        if (! \defined('__UPDATE_SET_ONLY__') || OptionIsTrue('add')) {
// if (str_starts_with($this->video_key, 'x')) {
    $updates     = $this->ReaderObj->getFileValues();
// }
            // utmdump($updates);
            Mediatag::notice('updates {updates} ', ['updates' => $updates]);

            // }

            // if (! str_starts_with($this->video_key, 'x')) {
            $jsonupdates = $this->ReaderObj->getJsonValues();

            if (\count($jsonupdates) > 0) {
                Mediatag::notice('jsonupdates {jsonupdates} ', ['jsonupdates' => $jsonupdates]);

                // if ($updates !== null) {
                //     // if (Option::isFalse("update")) {
                //     $updates = self::mergetags($updates, $jsonupdates, $this->video_key, 'Combine');
                //     //
                //     // }
                // } else {
                //     $updates = $jsonupdates;
                // }
            }

            $DbUpdates   = $this->ReaderObj->getDbValues();
            // utmdd(['File Updates' => $updates,
            //     'json Updates'      => $jsonupdates,
            //     'Db Updates'        => $DbUpdates]);
        }

        // if (null !== $FileUpdates) {
        //     $updates = $FileUpdates;
        // }
        if ($jsonupdates !== null) {
            $updates              = $this->mergetags($updates, $jsonupdates, $this->video_key, 'Combine');
            // utmdd($updates);

            JsonReader::$HasField = [];
        }

        if ($DbUpdates !== null) {
            $updates = self::mergetags($updates, $DbUpdates, $this->video_key, 'Combine');
        }
        // utmdd($updates);

        if (isset($updates)) {
            // //
            // UTMlog::Logger('Reader', $updates);
        }

        if (OptionIsTrue('only')) {
            $AddMeta = new TagModify($videoInfo);
            // utmdump(OptionIsTrue('only'), Option::getValue('only'), __UPDATE_SET_ONLY__, Option::getValue('genre'), $AddMeta);

            foreach (Option::getValue('only') as $option => $value) {
                // if ($option == "only") {

                // utmdd($option, $value);
                // }

                $method    = 'set' . $value;
                $value     = strtolower($value);
                $metaValue = Option::getValue($value);

                if (method_exists($AddMeta, $method)) {
                    // UTMlog::Logger('Option ' . $option, $method, $value);
                    $OnlyUpdates[$value] = $AddMeta->{$method}($metaValue, $videoInfo['video_key']);
                    // utmdd([$updates, $metaValue, $value]);
                }
            }
            // utmdump([$OnlyUpdates, $updates]);
            $updates = self::mergetags($updates, $OnlyUpdates, $this->video_key);
        }
        // UTMlog::Logger('updates', $updates);

        if (Option::isTrue('update')) {
            $updates['studio']        = $this->addNetwork($updates, $updates);
            $videoInfo['updateTags']  = $updates;

            $videoInfo['currentTags'] = [];
        } else {
            $current                  = $this->ReaderObj->getMetaValues();
            $videoInfo['currentTags'] = $current;
            foreach ($updates as $tag => $value) {
                if ($tag == 'studio') {
                    $updates[$tag] = $this->addNetwork($current, $updates);
                }
            }
            if (\is_array($current) && \is_array($updates)) {
                $videoInfo['updateTags'] = self::compareTags($current, $updates);
            }
        }
        // utmdump(['File Updates' => $videoInfo]);

        return $videoInfo;
    }

    private function addNetwork($current, $updates)
    {
        $studio     = null;
        $tmpStudio  = null;
        $network    = null;
        $tmpNetwork = null;
        // utmdd([$current, $updates, $studio]);

        foreach ($current as $tag => $value) {
            if ($value === null) {
                unset($current[$tag]);
            }
        }
        foreach ($updates as $tag => $value) {
            if ($value === null) {
                unset($updates[$tag]);
            }
        }

        if (\array_key_exists('studio', $current)) {
            $studio = $current['studio'];
        }

        if (\array_key_exists('studio', $updates)) {
            $tmpStudio = $updates['studio'];
        }

        if (\array_key_exists('network', $updates)) {
            $tmpNetwork = $updates['network'];

            if ($tmpNetwork !== null) {
                // // utmdump([$tmpNetwork,$tmpStudio]);
                if ($tmpStudio != $tmpNetwork) {
                    $studio = $tmpStudio . '/' . $tmpNetwork;
                } else {
                    $studio = $tmpStudio;
                }
            }
        } else {
            if (\array_key_exists('network', $current)) {
                $tmpNetwork = $current['network'];
                if ($tmpNetwork !== null) {
                    if ($tmpStudio != $tmpNetwork) {
                        $studio = $tmpStudio . '/' . $tmpNetwork;
                    }
                } else {
                    $studio = $tmpStudio;
                }
            } else {
                $studio = $tmpStudio;
            }
        }

        if (! isset($studio)) {
            // // utmdump([$current, $updates, $tmpStudio]);

            return null;
        }
        $arr        = explode('/', $studio);
        $arr        = MediaArray::array_iunique($arr);
        $studio     = implode('/', $arr);

        $studio     = trim($studio, '/');

        if (! str_starts_with($this->video_key, 'x')) {
            $storage = new Storage();

            if ($res = $storage->lookupStudio('studio', $studio)) {
                return $res;
            }
        }

        return $studio;
    }
    // /**
    //  * @return array|mixed
    //  */
    // public function getTagValues()
    // {
    //     utmdd("afdsfasdfsd");

    //     // utminfo(func_get_args());
    //     foreach (__META_TAGS__ as $tag) {
    //         if (\array_key_exists($tag, $tagList)) {
    //             if ('' == $tagList[$tag]) {
    //                 $getTags[] = $tag;
    //             } else {
    //                 $value         = $this->CleanMetaValue($tag, $tagList[$tag]);
    //                 $tagList[$tag] = $value;

    //                 if ('genre' == $tag && '' != $value) {
    //                     if (\array_key_exists('genre', $tagList)) {
    //                         if ('' != $tagList['genre']) {
    //                             $tagList['genre'] .= ',' . $value;
    //                         } else {
    //                             $tagList['genre'] = $value;
    //                         }
    //                         $tagList['genre'] .= ',' . $this->fileReader->getGenre();
    //                         $tagList['genre'] = $this->CleanMetaValue('genre', $tagList['genre']);
    //                     }
    //                 }

    //                 if ('studio' == $tag) {
    //                     $tagList['studio'] = $this->fileReader->getStudio() . '/' . $tagList['studio'];
    //                     $tagList['studio'] = $this->CleanMetaValue('studio', $tagList['studio']);
    //                     $tagList['studio'] = trim($tagList['studio'], '/');
    //                 }
    //             }
    //         } else {
    //             $getTags[] = $tag;
    //         }
    //     }

    //     if (\count($getTags) > 0) {
    //         foreach ($getTags as $tag) {
    //             $value = $this->getNewTagValue($tag);

    //             if ('' != $value) {
    //                 $value         = $this->CleanMetaValue($tag, $value);

    //                 $tagList[$tag] = $value;
    //             }
    //         }
    //     }

    //     return $tagList;
    // }

    public static function compareTags(array $Current, array $New)
    {
        // utminfo(func_get_args());
        Mediatag::notice("compareTags {Current} => '{new_tag}'", ['Current' => $Current, 'new_tag' => $New]);
        $updates = [];
        foreach (__META_TAGS__ as $tag) {
            $current_tag    = $tag . '_current';
            ${$current_tag} = null;
            $new_tag        = $tag . '_new';
            ${$new_tag}     = null;

            if (\array_key_exists($tag, $Current)) {
                ${$current_tag} = $Current[$tag];
            }

            if (\array_key_exists($tag, $New)) {
                ${$new_tag} = $New[$tag];
            }

            Mediatag::notice("Metatags {tag} {current_tag} => '{new_tag}'", ['tag' => $tag, 'current_tag' => ${$current_tag}, 'new_tag' => ${$new_tag}]);

            if (${$current_tag} === null) {
                if (${$new_tag} === null) {
                    unset($updates[$tag]);
                } else {
                    $updates[$tag] = ${$new_tag};
                }

                continue;
            }

            if (${$new_tag} != '') {
                $lev           = levenshtein(${$current_tag}, ${$new_tag});
                $sim           = similar_text(${$current_tag}, ${$new_tag});
                $updates[$tag] = ${$new_tag};
                // // UTMlog::logNotice('Lev------------------------');
                // // UTMlog::logNotice('Lev Current', $$current_tag);
                // // UTMlog::logNotice('Lev New', $$new_tag);
                // // UTMlog::logNotice('Lev', $lev);
                // // UTMlog::logNotice('sim', $sim);
                // // UTMlog::logNotice('Lev------------------------');

                // utmdump([
                //     'current' => $$current_tag,
                //     'new'     => $$new_tag,
                //     'lev'     => $lev,
                //     'sim'     => $sim
                // ]);
                if ($lev == 0) {
                    unset($updates[$tag]);
                }
            } else {
                unset($updates[$tag]);
            }
        }

        return $updates;
    }

    public static function dumpTag($tag, $source, ...$array)
    {
        // utmdump(['DumpTag' => $source, 'tag' => $tag, 'array' => $array[0]]);

        $dump = [];

        foreach ($array[0] as $k => $v) {
            if (\is_array($v)) {
                $keys = array_keys($v);

                // utmdump(['DumpTag' => $source, 'tag' => $tag, 'keys' => $keys]);
                foreach ($keys as $key) {
                    if (\is_array($v[$key])) {
                        $second_key                = array_keys($v[$key]);
                        $dump[$source][$tag][$key] = $v[$key][$tag];
                    } else {
                        if ($key == $tag) {
                            $dump[$source][$tag][] = $v[$key];
                        }
                    }
                }
            } else {
                $dump[$source][$tag][$k] = $v;
            }
        }

        if (\count($dump) > 0) {
            // utmdump($dump);
        }
    }
}
