<?php

namespace Mediatag\Commands\Queue\Commands\Show;

use Mediatag\Core\Mediatag;

trait ShowHelper
{
    public function showMethod()
    {
        Mediatag::$Console->writeln("Hello ". __METHOD__);
        exit;
    }
}
