<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue\Commands\Runjob;

use Mediatag\Commands\Queue\Commands\Runjob\RunjobHelper;
use Mediatag\Commands\Queue\Process;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Console\Helper\FormatterHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RunjobProcess extends Process
{
    use RunjobHelper;

    public $dbConn;

    public $CallbackSection;

    public $JobQueueInfoSecion;

    public function __construct(InputInterface $input, OutputInterface $output)
    {
        parent::boot($input, $output);
        $this->dbConn = new StorageDB();

        $this->formatter        = new FormatterHelper();

        $outputStyle            = new OutputFormatterStyle('red');
        Mediatag::$output->getFormatter()->setStyle('indent', $outputStyle);

        $currentTagStyle        = new OutputFormatterStyle('magenta');
        Mediatag::$output->getFormatter()->setStyle('current', $currentTagStyle);

        $updateTagStyle         = new OutputFormatterStyle('bright-green');
        Mediatag::$output->getFormatter()->setStyle('update', $updateTagStyle);

        $this->CallbackSection = Mediatag::$output->section('Callback');
        $this->JobQueueInfoSecion = Mediatag::$output->section('Queue');

        $this->JobQueueInfoSecion->setMaxHeight(2);
        $this->CallbackSection->setMaxHeight(2);

        $this->flushCompletedJobs();


    }
}
