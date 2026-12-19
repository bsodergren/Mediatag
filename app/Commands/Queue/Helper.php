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

use function array_key_exists;
use function count;

use const DIRECTORY_SEPARATOR;
use const PHP_EOL;

trait Helper {}
