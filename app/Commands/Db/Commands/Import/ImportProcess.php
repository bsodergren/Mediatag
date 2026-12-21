<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Db\Commands\Import;

use Mediatag\Commands\Db\Commands\Import\ImportHelper;
use Mediatag\Commands\Db\Process;
use Mediatag\Modules\Database\StorageDB;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ImportProcess extends Process
{
    use ImportHelper;

    public function __construct(InputInterface $input, OutputInterface $output)
    {
        parent::boot($input, $output);
        $this->dbConn = new StorageDB();
        //
        // parent::$SearchArray;
    }
}
