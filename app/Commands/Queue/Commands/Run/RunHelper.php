<?php

namespace Mediatag\Commands\Queue\Commands\Run;

use Mediatag\Core\Mediatag;

trait RunHelper
{
    public function execQueue()
    {
        Mediatag::$Console->writeln("Hello ". __METHOD__);
        exit;
    }
}
