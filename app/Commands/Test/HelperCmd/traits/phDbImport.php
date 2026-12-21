<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Test\HelperCmd\traits;

use FFMpeg\FFMpeg;
use Symfony\Component\Process\Process;
use Exception;
use Mediatag\Bundle\Dialog\Options\Common;
use Mediatag\Bundle\Dialog\Widgets\Buildlist;
use Mediatag\Bundle\Dialog\Widgets\Gauge;
use Mediatag\Bundle\Dialog\Widgets\Menu;
use Mediatag\Bundle\WhipTail\Controller as WhipTail;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem;
use Mediatag\Modules\Filesystem\Traits\ScriptWriterHelper;
use Mediatag\Modules\Metatags\MetaTagInfo;
use Mediatag\Modules\TagBuilder\Json\Reader;
use Mediatag\Modules\TagBuilder\TagReader;
use Mediatag\Modules\TagBuilder\VideoPattern;
use Mediatag\Modules\VideoInfo\VideoInfo;
use Mediatag\Traits\MediaFFmpeg;
use Nette\Utils\FileSystem;
use Nette\Utils\Finder as NetteFinder;
use Nette\Utils\Strings;
use Symfony\Component\Console\Helper\FormatterHelper;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use UTM\Bundle\mysql\MysqliDb;
use UTM\Utilities\Option;
use UTMDbLib\Metatags\Artist;
use UTMDbLib\VideoInfo\VideoInfo as LibVinfo;
use Nette\Utils\FileSystem as NetteFile;
use Isaacdew\LoadData\LoadData;

trait phDbImport
{
    public $db;

    public $MetaBlockSection;

    public $DbResponse;

    public $DbResponseError;

    private $dbDir = '/home/bjorn/phDatabase';

    public function importCSV()
    {

        // "TRUNCATE TABLE `plex_web`.`phdatabase`"
        $this->db  = MysqliDb::getInstance();
        $this->MetaBlockSection = Mediatag::$output->section();
        $this->DbResponse = Mediatag::$output->section();
        $this->DbResponseError = Mediatag::$output->section();
        // $data[] =            ['admin', 'John', 'Doe'];
        //     $data[] =            ['other', 'Another', 'User'];

        $max = Option::getValue('max');
        $fileIndex = 0;
        $rowsInserted = 0;
        $files = (new Finder())->files()->name('phdb_*.csv')->in($this->dbDir)->sortByName(true)->depth('< 1');
        foreach ($files as $file) {
            $rounds = 0;
            Mediatag::$Console->write('<info> Counting lines in ' . basename($file->getRealPath()));
            $fileCount = Strings::before( shell_exec("wc -l ".$file->getRealPath())," ");
            Mediatag::$Console->writeln(' - Counted ' . $fileCount .' lines </info>');
            $csvFile = $file->getRealPath();
            $csvFinished = $this->dbDir . \DIRECTORY_SEPARATOR . 'imported' . \DIRECTORY_SEPARATOR . basename($file->getRealPath());
            $data = [];
            $query = "select count(*) as cnt from phdatabase where csv_file = '" . basename($file->getRealPath()) . "'";
            $cnt = $this->db->rawQueryOne($query);
            $count = $cnt['cnt'];

            if ($count == $fileCount) {
                Mediatag::$Console->writeln('<info>counts the same</info>');
                Mediatag::$Console->writeln('<file>' . $csvFile . ' -> ' . $csvFinished . '</>');
                FileSystem::rename($csvFile, $csvFinished);
                continue;
            }

            if ($fileCount > $count && $count != 0) {
                Mediatag::$Console->writeln('<error>Removing data for '. basename($file->getRealPath()).'</>');
                $this->db->rawQueryOne("delete from phdatabase where csv_file = '" . basename($file->getRealPath()) . "'");
                // $lines = \array_slice($lines, $count);
            }
            if ($fileCount < $count) {
                                Mediatag::$Console->writeln('<error>why oh why</>');

                utmdd(['fileCount' => $fileCount, 'count' => $count, 'lines' => \count($lines)]);
                //  $this->db->rawQueryOne("delete from phdatabase where csv_file = '" . basename($file->getRealPath()) . "'");
                // $lines = \array_slice($lines, $count);
            }

            $lines = FileSystem::readLines($file->getRealPath());
            $lines = iterator_to_array($lines, true);

            foreach ($lines as $lineNum => $line) {

                $rowsInserted++;
                $csvData = str_getcsv($line, '|');
                $csvData = array_pad($csvData, 5, '');

                preg_match('/".*\/([a-z0-9]+)"/', $csvData[0], $output_array);
                $data[] = [
                    mb_convert_encoding($output_array[1], 'UTF-8', 'HTML-ENTITIES'),
                    mb_convert_encoding($csvData[1], 'UTF-8', 'HTML-ENTITIES'),
                    mb_convert_encoding(str_replace(';', ',', $csvData[2]), 'UTF-8', 'HTML-ENTITIES'),
                    mb_convert_encoding(str_replace(';', ',', $csvData[3]), 'UTF-8', 'HTML-ENTITIES'),
                    mb_convert_encoding($csvData[4], 'UTF-8', 'HTML-ENTITIES'),
                    $this->db->now(),
                    basename($file->getRealPath()),
                ];

                if (($lineNum + 1) % 10000 === 0) {
                    $this->MetaBlockSection->writeln('<info> chunk ' . $rounds . ' => ' . $rowsInserted . '</info>');
                    // utmdd($data);
                    $this->insertData($data);
                    $data = [];
                    $rounds++;
                    // $rowsInserted = 0;

                }

            }
            if (\count($data) > 0) {
                $this->insertData($data);
                $data = [];
                $rounds++;
                $this->MetaBlockSection->overwrite('<info> final ' . $rowsInserted . '</info>');

            }
            Mediatag::$Console->writeln('<info>' . $csvFile . ' -> ' . $csvFinished . '</info>');
            FileSystem::rename($csvFile, $csvFinished);
            $fileIndex++;
             if ($max !== null) {
                if ($max == $fileIndex) {
                    Mediatag::$Console->writeln('<info> Max itterations </info>');
                    return false;
                }
            }
        }
    }

    private function insertData($data)
    {


        $fields = ['video_key', 'title', 'genre',
            'keywords',
            'cast',
            'updatedAt', 'csv_file'];
        // $this->db->startTransaction();
        // $updateColumns =  ['updatedAt'];
        // $lastInsertId = 'id';
        // $this->db->onDuplicate($updateColumns, $lastInsertId);
        $ids = $this->db->insertMulti('phdatabase', $data, $fields);
        // $ids = $this->db->insert('phdatabase', $data);
        if (! $ids) {
            // $this->DbResponseError->overwrite('insert failed: ' . $this->db->getLastQuery());

            // $this->db->rollback();
        } else {
            // $this->DbResponse->overwrite('new users inserted ' . $this->db->getLastQuery());
            // $this->db->commit();
        }
        // utmdd($ids);
    }

    // public function insertMulti($tableName, array $multiInsertData, ?array $dataKeys = null)
    // {
    //     // only auto-commit our inserts, if no transaction is currently running
    //     $autoCommit = (isset($this->db->_transaction_in_progress) ? ! $this->db->_transaction_in_progress : true);
    //     $ids = [];

    //     if ($autoCommit) {
    //         // $this->db->startTransaction();
    //     }

    //     foreach ($multiInsertData as $insertData) {
    //         if ($dataKeys !== null) {
    //             // apply column-names if given, else assume they're already given in the data
    //             $insertData = array_combine($dataKeys, $insertData);
    //         }

    //         $id = $this->db->setQueryOption(['IGNORE'])->insert($tableName, $insertData);
    //         if (! $id) {
    //             if ($autoCommit) {
    //                 // $this->db->rollback();
    //             }

    //             return false;
    //         }
    //         $ids[] = $id;
    //     }

    //     if ($autoCommit) {
    //         // $this->db->commit();
    //     }

    //     return $ids;
    // }
}
