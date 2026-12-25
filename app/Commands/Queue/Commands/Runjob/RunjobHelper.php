<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue\Commands\Runjob;

use Mediatag\Commands\Queue\Helper;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Executable\MediatagExec;
use Mediatag\Modules\Filesystem\MediaFile;
use Nette\Utils\Callback;

trait RunjobHelper
{
    use Helper;

    public $currentJob;

    public $QueueItemList;

    public function execQueue()
    {
        $jobListing = $this->getNextJob();
        foreach ($jobListing->JobListing as $i => $JobGroup) {
            $this->currentJob = $JobGroup['JobGroup'];
            $this->getGroupItems();
            foreach ($this->QueueItemList as $j => $itemRow) {
                $this->runJob($itemRow);
                $this->setJobExecuted($itemRow);
            }
            $this->JobQueueInfoSecion->writeln('<file>Completed Job '. $this->currentJob.' </>');
        }



        exit;
    }

    private function runJob($queueItem)
    {
        $CommandArray = $this->getCommandArray($queueItem);
        // utmdd($CommandArray);
        $MediaExec = new MediatagExec();
        $callback = Callback::check([$this, 'callback_queue']);
        $len = $this->message['end'] - $this->message['start'];
        $this->JobQueueInfoSecion->writeln('<file>' . basename($this->message['videofile']) . '  </><file>' . $len . ' second clip</>');

        $this->CallbackSection->writeln('');
        $MediaExec->exec($CommandArray, $callback);

    }

    public function callback_queue($type, $buffer)
    {
        // utmdump($buffer);
        // $buffer = MediatagExec::cleanBuffer($buffer);
        $buffer = trim($buffer);
        MediaFile::file_append_file(__LOGFILE_DIR__ . '/log_' . __SCRIPT_NAME__ . '_job_queue.log', $type . '=>' . $buffer . \PHP_EOL);


        if (str_contains($buffer, 'Creating Clip')) {
            // utmdump($buffer);
            $this->CallbackSection->overwrite('<update>' . $buffer . '</>');
        } else {
            // $this->JobQueueInfoSecion->writeln('<file>'.$buffer.'</file>');
        }



        // echo $buffer;
    }
}
