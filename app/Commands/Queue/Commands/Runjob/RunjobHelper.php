<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue\Commands\Runjob;

use Mediatag\Core\Mediatag;
use Mediatag\Modules\Executable\MediatagExec;
use Nette\Utils\Callback;

trait RunjobHelper
{
    public $OldestJob;

    public $QueueItemList;

    public function execQueue()
    {
        $this->getJobgroups()->getJobQueue();
        foreach ($this->QueueItemList as $i => $itemRow) {
            $this->runJob($itemRow);
        }
        Mediatag::$Console->writeln('Hello ' . __METHOD__);
        exit;
    }

    private function getJobgroups()
    {
        $query = 'SELECT DISTINCT(`JobGroup`)  FROM mediatag_job_queue  order by id limit 1';
        $results = $this->dbConn->query($query);
        if (\count($results) == 0) {
            return false;
        }
        $this->OldestJob = $results[0]['JobGroup'];

        return $this;


    }

    private function getJobQueue()
    {

        $query = 'SELECT * FROM mediatag_job_queue  where `JobGroup` = "' . $this->OldestJob . '" and executed = 0 ORDER by id';
        $results = $this->dbConn->query($query);
        if (\count($results) == 0) {
            return false;
        }
        $this->QueueItemList = $results;

        return $this;
    }

    private function runJob($queueItem)
    {
        $command = [__ROOT_DIRECTORY__ . \DIRECTORY_SEPARATOR . 'bin' . \DIRECTORY_SEPARATOR . $queueItem['command']];

        $path = ['--path', $queueItem['path']];
        $options = unserialize($queueItem['options']);
        if ($queueItem['argument'] !== null) {
            $command = array_merge($command, [$queueItem['argument']]);
        }
        if (\is_array($options)) {
            $command = array_merge($command, $options);
        }
        $CommandArray =  array_merge($command, $path);

        $MediaExec = new MediatagExec();
$callback = Callback::check([$MediaExec, 'Output']);

        $MediaExec->exec($CommandArray,$callback );
        // $query = 'update  mediatag_job_queue set executed = 1  where id  = ' . $queueItem['id'];
        // $this->dbConn->query($query);
    }
}
