<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue;

use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Mediatag\Modules\Display\MediaBar;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFinder;
use Mediatag\Utilities\MediaArray;
use Nette\Utils\FileSystem;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use UTM\Utilities\Option;
use UTM\Utilities\UTMArray;

use function array_key_exists;
use function count;

use const DIRECTORY_SEPARATOR;
use const PHP_EOL;

trait Helper
{
    public $QueueItemList;

    public $QueueItem= [];
    public $currentJob;


    public $JobListing= [];

    public $message;

    private function flushCompletedJobs()
    {
        $query = 'delete FROM mediatag_job_queue WHERE executed not like 0';
        $this->dbConn->query($query);
          $this->JobQueueInfoSecion->writeln('<file> flushed all jobs </>');
    }

    private function setJobExecuted($item)
    {
        $query = 'update mediatag_job_queue set executed = 1  where id  = ' . $item['id'];
        $this->dbConn->query($query);
    }

    private function getNextJob()
    {
        $maxResults = Option::getValue('max', true,1);
        $query = 'SELECT DISTINCT(`JobGroup`)  FROM mediatag_job_queue WHERE  executed = 0 order by id limit '. $maxResults;
        $results = $this->dbConn->query($query);
        if (\count($results) == 0) {
            return false;
        }

        $this->JobListing = $results;

        return $this;
    }

    private function getGroupItems()
    {

        $query = 'SELECT * FROM mediatag_job_queue  where `JobGroup` = "' . $this->currentJob . '" and executed = 0 ORDER by id';
        $results = $this->dbConn->query($query);
        if (\count($results) == 0) {
            return false;
        }
        $this->QueueItemList = $results;

        return $this;
    }

    private function getCommandArray($item)
    {
        $useEqualSigns = false;


        if (UTMArray::get($item, 'command') == 'mediaupdate') {
            $useEqualSigns = true;
        }


        $mediaCommand = [__ROOT_DIRECTORY__ . \DIRECTORY_SEPARATOR . 'bin' . \DIRECTORY_SEPARATOR . UTMArray::get($item, 'command')];
        $path = UTMArray::get($item, 'path');
        $argument = UTMArray::get($item, 'argument', null);
        $options = unserialize(UTMArray::get($item, 'options'));

        if ($argument !== null) {
            $mediaCommand =  array_merge($mediaCommand, [$argument]);
        }

        if (\is_array($options)) {

            foreach ($options as $i => $opt) {
                if($opt == '-S'){
                    $this->message['start'] = $options[$i + 1];
                }
                if($opt == '-E'){
                    $this->message['end'] = $options[$i + 1];
                }
                if ($opt == '-f') {
                    $videoFile =  self::EscPath($options[$i + 1]);
                    $this->message['videofile'] = $videoFile;
                     $options[$i + 1] = $videoFile;

                    if ($useEqualSigns === true) {
                        $options[$i] = $opt . '="' . $videoFile . '"';
                        unset($options[$i + 1]);
                    }
                }
                // if ($opt == '-o') {
                //     $videoFile =  self::EscPath($options[$i + 1]);
                //     if ($useEqualSigns === true) {
                //         $options[$i] = $opt . '=' . $videoFile;
                //         unset($options[$i + 1]);
                //     } else {
                //         $options[$i + 1] = $videoFile;
                //     }
                // }
            }


            $mediaCommand =  array_merge($mediaCommand, $options);
            // \Utmdd($mediaCommand);

        }

        if (UTMArray::get($item, 'command') == 'mediaclip') {
            $mediaCommand =  array_merge($mediaCommand, ['-y']);
        }

        if ($path !== null) {
            $path = self::EscPath($path);
            $PathOption = ['--path', $path];
            if ($useEqualSigns === true) {
                $PathOption = ['--path=' . $path];
            }

            $mediaCommand =  array_merge($mediaCommand, $PathOption);
        }

        if ($useEqualSigns === true) {
            // utmdd($options, $mediaCommand);
        }

        return $mediaCommand;
    }

    private static function EscPath($path)
    {
        return  $path;
    }
}
