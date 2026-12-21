<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Db\Commands\Import;

use Mediatag\Commands\Db\Commands\Export\ExportHelper;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem;
use Mediatag\Modules\Filesystem\MediaFinder;
use Nette\Utils\FileSystem;
use UTM\Utilities\Option;

trait ImportHelper
{
    private $dbBackupPath       = __DB_BACKUP_ROOT__ . \DIRECTORY_SEPARATOR;

    private $video_file_csv     = 'file.csv';

    private $video_metadata_csv = 'meta.csv';

    private $video_info_csv     = 'info.csv';

    private $video_custon_csv   = 'custom.csv';

    private $TableCols = [['video_key' => 'id'], 'uploader', 'studio', 'network', 'title', 'tags',
        'categories', 'cast', 'actiontags', 'extractor', 'video_file', 'duration'];

    public function importMethod()
    {
        // Mediatag::$output->writeln(Option::isTrue('pornhub'));

        $cacheDir = __STUDIO_JSON_CACHE_DIR__;
        if (Option::isTrue('pornhub')) {
            $cacheDir = __JSON_CACHE_DIR__;
        }
        //  Mediatag::$output->writeln($cacheDir);

        // utmdd($cacheDir);
        // $jsonCacheDir = ExportHelper::$EXPORT_DIR . MediaFile::videoPath(__CURRENT_DIRECTORY__);
        // $file_array   = (new MediaFinder())->search(__STUDIO_JSON_CACHE_DIR__, '/\.json$/i');
        $file_array   = (new MediaFinder())->search($cacheDir, '/\.json$/i');

        // utmdd($file_array);

        $this->getJsonInfo($file_array);
    }

    public function getJsonInfo($fileArray)
    {
        foreach ($fileArray as $idx => $file) {

utmquery(true,false);
            $video_key           = basename($file, '.info.json');
            $fileContent         = MediaFilesystem::readLines($file);
            $jsonArray           = json_decode($fileContent[0], 1);
            $jsonArray = array_change_key_case($jsonArray, \CASE_LOWER);
            // utmdd($jsonArray);
            $sql = "SELECT filename FROM `mediatag_video_file` WHERE `video_key` LIKE '" . $video_key . "' ORDER BY `filename` DESC;";

            $res = StorageDB::$DB->queryOne($sql);

            if ($res !== null) {
                $jsonArray['video_file'] =  $res['filename'];
            }

            $data = [];
            foreach ($this->TableCols as $ki => $colName) {
                $value = '';

                if (\is_array($colName)) {
                    $jsonKey = $colName[array_key_first($colName)];
                    $field =  array_key_first($colName);
                } else {
                    $jsonKey = $colName;
                    $field =  $colName;
                }



                if (\array_key_exists($jsonKey, $jsonArray)) {
                    $value = $jsonArray[$jsonKey];
                    if (\is_array($value)) {
                        $tmp = $value;
                        unset($value);
                        $value =  json_encode($tmp, \JSON_UNESCAPED_SLASHES);
                        unset($tmp);
                    }

                    $data[$field] = mb_convert_encoding($value, 'UTF-8', 'HTML-ENTITIES');

                }
            }
            if (! \array_key_exists('video_key', $data)) {
                $data['video_key'] = $video_key;
            }

            $videoinfo           = StorageDB::$DB->videoExists($video_key, table: __MYSQL_JSON_DATA__, useLibrary: false);

            if ($videoinfo === null) {
                $data['create_time'] = StorageDB::$DB->mysqllib->now();

                // utmquery(false);
                $this->importData($data, $video_key);

            } else {

                // utmquery(false);
                $this->updateData($data, $videoinfo, $video_key);
            }

            break;
        }


    }

    public function updateData($updates, $existing, $video_key)
    {
        foreach ($existing as $key => $value) {
            if ($value === null) {
                unset($existing[$key]);
            }
        }

        $data = array_diff_assoc($updates, $existing);
        if (\count($data) == 0) {

            return true;
        }
        Mediatag::$output->writeln('update => ' . $video_key);

        StorageDB::$DB->update($data, ['video_key' => $video_key], __MYSQL_JSON_DATA__);
    }

    public function importData($data, $key)
    {
        // $data['video_key'] = $key;
        // $data['Library']   = __LIBRARY__;
        $insertData        = [];
        Mediatag::$output->writeln('import => ' . $key);
        foreach ($data as $field => $value) {
            $insertData[$field] = $value;
        }
        StorageDB::$DB->insert($insertData, __MYSQL_JSON_DATA__, 'video_key');
    }
}
