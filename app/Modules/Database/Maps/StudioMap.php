<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Database\Maps;

use UTM\Utilities\Option;

trait StudioMap
{

    public  function getStudioMap()
    {
        $map=[];
        $query     = 'SELECT name,studio FROM mediatag_studio_map ';
        $result    = $this->query($query);
        foreach ($result as $row) {
            $key = strtolower($row['name']);
            $map[$key] = $row['studio'];
        }
        return $map;
        // utmdd(['getStudioMap', $map]);
    }
    public function getStudioPathMap($tag, $text) {}

    public function lookupStudio($tag, $text, $returnPath = false)
    {
        $queryTerm = str_replace(' ', '', $text);
        $query     = 'SELECT library, path,studio,name FROM ' . __MYSQL_STUDIOS__ . " WHERE name LIKE '" . $queryTerm . "'";
        $result    = $this->queryOne($query);
// utmdump(['lookupStudio', $query, $result]);
        if ($result !== null) {
            if ($returnPath === true) {
                if ($result['library'] == 'Pornhub') {
                    $result['library'] = 'New';
                }


                if ($result['path'] === null || $result['path'] == '') {
                    //                  return false;

                    utmdump(['lookupStudio', $result, $text,$queryTerm]);
                    if($result['studio'] == $result['name'] && $text != $result['studio']){
                            $result['studio'] = $text;
                    }
                    utmdump($result);
                    unset($result['path']);
                } else {
                    unset($result['studio']);
                }
                if(__LIBRARY__ != 'Pornhub'){
                    unset($result['library']);
                }
                unset($result['name']);
                $path = implode('/', $result);
utmdump($path);
                return rtrim($path, '/');
            } else {
                return $result['studio'];
            }

            // return rtrim($result['path'], '/');
        }
        $this->addStudioToMap($tag, ['library' => 'New', 'name' => $queryTerm, 'studio' => $text, 'path' => null]);

        return false;
    }

    public function addStudioToMap($tag, $array)
    {
        if (Option::istrue('sublibrary')) {
            $array['library'] = Option::getValue('sublibrary');
        }
        $library = trim("'" . $array['library'] . "'");
        $name    = trim("'" . $array['name'] . "'");
        $studio  = trim("'" . $array['studio'] . "'");

        if ($array['path'] !== null) {
            $path = "'" . $array['path'] . "'";
        } else {
            $path = 'NULL';
        }

        $query   = 'INSERT IGNORE INTO ' . __MYSQL_STUDIOS__ . '  (library, name, studio, path) VALUES (' . $library . ',' . $name . ',' . $studio . ', ' . $path . ') ';
        $query   = $query . ' ON DUPLICATE KEY UPDATE library=' . $library . ',studio=' . $studio . ',path=' . $path;
        // utmdump($query);
        $this->query($query);
    }

    public function dropStudio($library, $name) // $library,$name, $path, $studio)
    {
        // utminfo(func_get_args());

        $library = "'" . $library . "'";
        $name    = "'" . $name . "'";
        $query   = 'DELETE FROM ' . __MYSQL_STUDIOS__ . ' WHERE Library = ' . $library . ' and name = ' . $name . '';
        $this->query($query);
    }
}
