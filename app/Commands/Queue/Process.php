<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Queue;

use Mediatag\Core\Helper\MediaExecute;
use Mediatag\Core\Helper\MediaProcess;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Mediatag\Modules\Filesystem\MediaFile as File;
use Mediatag\Modules\VideoInfo\Section\VideoFileInfo;
use Mediatag\Traits\Translate;
use Nette\Utils\FileSystem as nFileSystem;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem as SfSystem;
use UTM\Utilities\DynamicProperty;
use UTM\Utilities\Option;

use function array_key_exists;
use function count;
use function dirname;

use const DIRECTORY_SEPARATOR;

class Process extends Mediatag
{
    use DynamicProperty;
    use Helper;
    use Lang;
    use MediaExecute;
    use MediaProcess;
    use Translate;

    public $dbConn;

    protected $useFuncs     =[];// ['addMeta', 'setupMap'];
    //  protected $useFuncs     = ['addMeta'];

    public $db_array        = [];

    public $file_array      = [];

    public $Search_Array;

    public $read;

    public $meta;

    public $OutputText      = [];

    public $New_Array       = [];

    public $Deleted_Array   = [];

    public $Changed_Array   = [];

    public $allDbFiles      = [];

    public $defaultCommands = [
        // 'init' => null,
        // 'exec' => null,
    ];

    public $commandList     = [
    ];
    private $jobTable = __MYSQL_JOB_QUEUE__;
    private $JobCols = ['id','JobGroup','cmdhash','command','argument','options','path','executed'];

    public function __construct(InputInterface $input, OutputInterface $output)
    {
        parent::boot($input, $output);
        $this->dbConn = new StorageDB();
        //
        // parent::$SearchArray;
    }
}
