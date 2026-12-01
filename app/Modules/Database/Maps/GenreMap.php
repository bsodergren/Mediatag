<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Database\Maps;

trait GenreMap
{
    public function addGenreToMap($tag, $text)
    {

        $table = $this->getTagTable($tag);
        $key   = $this->makeKey($text);
        if ($text == '') {
            return;
        }
         $text = self::$DB->escape( $text);

        $query = 'INSERT IGNORE INTO ' . $table . '  (' . $tag . ", replacement) VALUES ('" . $key . "','" . $text . "')";
//  utmdd($query);
        $this->query($query);
    }

    public function lookupGenre($tag, $string, $bypass = false)
    {

        $table  = $this->getTagTable($tag);
        $where  = $this->getTagWhere($tag, $string);
        $query  = 'SELECT * FROM ' . $table . ' WHERE ' . $where;

        $result = $this->query($query);
        //  utmdump([$string,$query,$result]);
        if (is_array($result)) {
            if (count($result) == 0) {
                $this->addTag($tag, $string);
                // if(strlen($string) < 2) {
                //     utmdd("added new genre: " . $string);
                // }
                //     utmdump("added new genre: " . $string);

                // utmdump("added new genre: " . $string);
                return $string;
            }
            if (count($result) > 1) {
                utmdd($result);

                return $result;
            }
            if ($result[0]['keep'] == 0 && $bypass === false) {
                return '';
            }

            if ($result[0]['replacement'] != '') {
                $text = $result[0]['replacement'];
            } else {
                $text = $result[0]['genre'];
            }
        }
//          if(strlen($text) < 2) {
//                     utmdd("added new genre: " . $text);
//                 }
// utmdump("lookup genre: " . $text);
        return $text;
    }
}
