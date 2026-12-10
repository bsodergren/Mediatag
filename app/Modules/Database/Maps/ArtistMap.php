<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Database\Maps;

trait ArtistMap
{
    public function addArtist($artist, $ignore = 0, $replacement = null)
    {
        // utminfo(func_get_args());

        if ($replacement !== null) {
            $replacement = '"' . $replacement . '"';
        } else {
            $replacement = 'NULL';
        }

        $query = 'INSERT IGNORE INTO ' . __MYSQL_ARTISTS__ . ' (name,hide,replacement) VALUES ("' . $artist . '",' . $ignore . ',' . $replacement . ')';
        $query = $query . ' ON DUPLICATE KEY UPDATE name="' . $artist . '",hide=' . $ignore . ',replacement=' . $replacement;
        $this->query($query);
    }

    public function dropArtist($artist)
    {
        // utminfo(func_get_args());

        $query = 'DELETE FROM ' . __MYSQL_ARTISTS__ . ' WHERE name = "' . $artist . '"';
        $this->query($query);
    }

    public function getArtistMatch($name)
    {
        $name = str_replace('_', ' ', $name);
        $key = strtolower($name);
        $query = 'SELECT * FROM ' . __MYSQL_ARTISTS__ . ' WHERE name = "' . $key . '"  order by name';
        //   $query = 'SELECT name FROM '.__MYSQL_ARTISTS__.' WHERE hide = 0';
        $res   = $this->queryOne($query);
        if(is_null($res))
        {
            return null;
        }
        if($res['replacement'] != ""){

            return $res['replacement'];
        }

            return ucwords($name);


    }

    public function getArtistMap()
    {
        // utminfo(func_get_args());
        $query = 'SELECT * FROM ' . __MYSQL_ARTISTS__ . ' WHERE hide = 0 order by name';
        //   $query = 'SELECT name FROM '.__MYSQL_ARTISTS__.' WHERE hide = 0';
        $res   = $this->query($query);
        foreach ($res as $k => $val) {
            // $namesArray[] = $val['name'];//,$val['replacement']];
            $namesArray[] = [$val['name'], $val['replacement']];
        }

        return $namesArray;
    }

    public function getIgnoredArists()
    {
        // utminfo(func_get_args());

        $query = 'SELECT name FROM ' . __MYSQL_ARTISTS__ . ' WHERE hide = 1';
        $res   = $this->query($query);
        foreach ($res as $k => $val) {
            $namesArray[] = $val['name'];
        }

        return $namesArray;
    }
}
