<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Clip\Commands\Short;

use FFMpeg\FFMpeg;
use FFMpeg\FFProbe;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\Storage;
use Mediatag\Modules\Display\MediaIndicator;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem as Filesystem;
use Mediatag\Modules\VideoInfo\Section\Markers;
use Mediatag\Modules\VideoInfo\Section\Shorts;
use Mediatag\Modules\VideoInfo\Section\VideoTags;
use Mediatag\Modules\VideoInfo\VideoInfo;
use Mediatag\Traits\MediaFFmpeg;
use Mhor\MediaInfo\MediaInfo;
use UTM\Utilities\Option;
use Nette\Utils\FileSystem as nFileSystem;

use function array_key_exists;
use function count;
use function dirname;

use const PHP_EOL;

trait ShortHelper
{
    use MediaFFmpeg;

    private $overwrite = false;

    private $StartTime = 0;

    private $EndTime = 0;

    private $OutputFilename = '';

    private $InputFile = '';

    private $required = ['StartTime', 'EndTime', 'OutputFilename'];

    public function init()
    {
        $this->progress      = Mediatag::$output->section();
        $this->overwrite        =   Option::getValue('overwrite', true);
        $this->StartTime        =   Option::getValue('start', true);
        $this->EndTime          =   Option::getValue('end', true);
        $this->OutputFilename   =   Option::getValue('output', true);
        $this->InputFile        =   Option::getValue('filelist', true);

        $outputPath = $this->getClipDirectory($this->InputFile, 1);
        // $outputPath = $outputPath . \DIRECTORY_SEPARATOR . 'Clips';
        //  nFileSystem::createDir($outputPath, 0755);
        $this->OutputFilename = str_replace(' ', '_', $this->OutputFilename);
        $this->OutputFilename = $outputPath . \DIRECTORY_SEPARATOR . basename($this->OutputFilename, '.mp4') . '.mp4';
        // Mediatag::$output->writeLn("<info>".$this->OutputFilename . "</>");

        // utmdd([$this->overwrite,$this->StartTime, $this->EndTime, $this->OutputFilename, $this->InputFile]);
        $exit = false;
        foreach ($this->required as $variable) {
            $value = $this->{$variable};
            if ($value === null) {
                Mediatag::$output->writeLn('<error> ' . $variable . '</> is not set ');
                $exit = true;
            }
        }

        if ($exit == true) {
            exit('need values' . \PHP_EOL);

            return false;
        }


    }

    public function createShortFile()
    {
        // $this->progress->writeln("<info>Creating new Clip</info>");
        // utmdd('');
        if (! file_exists($this->InputFile)) {
            throw new \Exception("[Error] Input file does not exist: $this->InputFile");
        }

        if ($this->overwrite && file_exists($this->OutputFilename)) {
            unlink($this->OutputFilename);
            $this->progress->overwrite('Removing existing file');
        }

        // utmdd($this->OutputFilename);

        $ffmpeg           = FFMpeg::create(['timeout' => 36000]);
        //    $this->progress->overwrite('New class');
        $video  = $ffmpeg->open($this->InputFile);
        // $this->progress->overwrite('Opening Video');
        $format = new \FFMpeg\Format\Video\X264('aac', 'libx264');
        $format->setInitialParameters(['-nostdin', '-hide_banner']);

        $format->on('progress', function ($video, $format, $percentage) {
            $this->progress->overwrite('<comment>' . $percentage . '% </>');
            utmdump($percentage);

        });

        // $format->setKiloBitrate(1000);
        $startTime = $this->StartTime;
        $duration = ($this->EndTime - $this->StartTime);
        $video->filters()->clip(
            \FFMpeg\Coordinate\TimeCode::fromSeconds($startTime),
            \FFMpeg\Coordinate\TimeCode::fromSeconds($duration),
        );
        // $this->progress->overwrite('Writing file');
        $video->save($format, $this->OutputFilename);
        // $this->progress->overwrite('Finished writing file');

    }
}
