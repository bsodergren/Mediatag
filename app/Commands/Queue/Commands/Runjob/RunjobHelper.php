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

    public $OldestJob;

    public $QueueItemList;

    public function execQueue()
    {
        $this->getNextJob()->getGroupItems();
        foreach ($this->QueueItemList as $i => $itemRow) {
            $this->runJob($itemRow);
            $this->setJobExecuted($itemRow);
        }
        Mediatag::$Console->writeln('Hello ' . __METHOD__);
        exit;
    }

    private function runJob($queueItem)
    {
        $CommandArray = $this->getCommandArray($queueItem);
        // utmdd($CommandArray);
        $MediaExec = new MediatagExec();
        $callback = Callback::check([$this, 'callback_queue']);
        $this->JobQueueInfoSecion->writeln('<file>' . basename($this->message['videofile']) . '</>');
        $len = $this->message['end'] - $this->message['start'];
        $this->JobQueueInfoSecion->writeln('<file>' . $len . '</>');
        $this->CallbackSection->writeln('');
        $MediaExec->exec($CommandArray, $callback);

    }

    public function callback_queue($type, $buffer)
    {
        // utmdump($buffer);
        // $buffer = MediatagExec::cleanBuffer($buffer);
        $buffer = trim($buffer);
        MediaFile::file_append_file(__LOGFILE_DIR__ . '/log_' . __SCRIPT_NAME__ . '_job_queue.log', $buffer . \PHP_EOL);

        if (str_contains($buffer, 'Creating Clip')) {
            $this->CallbackSection->overwrite(['<update>' . $buffer . '</>'], [$type]);
        } else {
            // $this->JobQueueInfoSecion->writeln('<file>'.$buffer.'</file>');
        }



        // echo $buffer;
    }
}
