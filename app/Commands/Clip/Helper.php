<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Clip;

use Mediatag\Commands\Clip\Markers\Markers as MarkerHelper;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\Storage;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem as Filesystem;
use Mediatag\Modules\VideoInfo\Section\Markers;
use Mediatag\Traits\ffmpegTransition;
use Mediatag\Traits\MediaFFmpeg;
use Mediatag\Utilities\Chooser;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableCell;
use Symfony\Component\Console\Helper\TableCellStyle;
use UTM\Utilities\Option;

use function array_key_exists;
use function count;
use function dirname;

use const DIRECTORY_SEPARATOR;

trait Helper
{
    use ffmpegTransition;

    // use MarkerHelper;
    use MediaFFmpeg;

    public $Marker;

    public $markerArray;

    // public function defaultCmd($options)
    // {
    //     $table = new Table(Mediatag::$output);

    //     //utmdump(Mediatag::$input->getFirstArgument());

    //     $table->setHeaders(
    //         [
    //             [
    //                 new TableCell(Mediatag::$input->getFirstArgument(),
    //                     ['colspan'  => 2,
    //                         'style' => new TableCellStyle(
    //                             ['align' => 'center', 'fg' => 'red']),
    //                     ]),
    //             ],
    //             ['name', 'desc'], ], );
    //     foreach ($options as $cmd => $info) {
    //         // $table->setHeaderTitle($cmd);
    //         $tableRows[] = [$cmd, $info['desc']];
    //     }

    //     $table->setRows($tableRows);
    //     // $table->setStyle($tableStyle);
    //     $table->setStyle('box');
    //     $table->render();
    //     Mediatag::$output->writeLn('<info> No option found </info>');
    // }

    public function timeCodetoSec($time, $mod = 0)
    {
        if (! str_contains($time, ':')) {

            return $time;
        }
        $pcs     = explode(':', $time);
        $seconds = 0;
        $minutes = 0;
        $hours   = 0;

        rsort($pcs);
        $seconds = $pcs[0];
        if (\array_key_exists(1, $pcs)) {
            $minutes = $pcs[1] * 60;

        }
        if (\array_key_exists(2, $pcs)) {
            $hours = $pcs[2] * 60 * 60;

        }

        $time    = ($seconds + $minutes + $hours);

        return $time + $mod;
    }

    public function getClipDirectory($filename, $level = 1)
    {
        // $outputFile = str_replace(__LIBRARY__ . '/', '', $filename);
        $outputFile = str_replace('/XXX', '/XXX/Clips', $filename);
        Filesystem::createDir(\dirname($outputFile));
        if ($level == 0) {
            return $outputFile;
        }

        return \dirname($outputFile, $level);
    }

    public function getClipFilename($filename)
    {
        return $this->getClipDirectory($filename) . \DIRECTORY_SEPARATOR . basename($filename);
    }

    public function setClipFilename($name)
    {
        $name     = str_replace(' ', '_', $name);

        $filename = __LIBRARY_HOME__ . \DIRECTORY_SEPARATOR . 'Home Videos' . \DIRECTORY_SEPARATOR . 'Compilation' . \DIRECTORY_SEPARATOR . $name . '.mp4';
        Filesystem::createDir(\dirname($filename));
        // utmdump($filename);
        if (file_exists($filename)) {
            if (! Option::istrue('yes')) {
                if (Chooser::changes(' Overwrite File ' . __LINE__, 'overwrite', __LINE__)) {
                    unlink($filename);
                }
                // } else {
                //     exit;
            } else {
                unlink($filename);
            }
        }

        $filename = MediaFile::getFilename($filename);

        return $filename;
    }

    public function setffmpegFilename($name)
    {
        return $this->getClipDirectory(__CURRENT_DIRECTORY__, 0) . \DIRECTORY_SEPARATOR . $name . '.txt';
    }

    public function getfileList()
    {
        $markerArray       = [];
        $this->FileIdx     = 0;

        $search            = Option::getValue('search', true);
        foreach ($this->VideoList['file'] as $key => $vidArray) {
            $this->Marker = new Markers();

            $this->Marker->getvideoId($key);

            if ($this->Marker->video_id !== null) {
                $query   = $this->Marker->videoQuery($this->Marker->video_id, $search);

                $result  = Storage::$DB->query($query);

                $markers = $this->getVideoChapters($result, 'markerText');
                if (\count($markers) > 0) {
                    $this->FileIdx++;

                    $markerArray[] = $markers;
                }
            }
        }
        $this->markerArray = $markerArray;

        return $this->markerArray;
    }

    public function backupOrigFile($OriginalName, $NewName, $directory)
    {
        // utmdump(__METHOD__);
        $file_path       = \dirname($OriginalName);
        $backup_filepath = str_replace('XXX/', 'XXX/' . $directory . '/', $file_path);

        // utmdump($backup_filepath);

        if (! Mediatag::$filesystem->exists($backup_filepath)) {
            Mediatag::$filesystem->mkdir($backup_filepath);
        }
        $backup_filename = $backup_filepath . '/' . basename($OriginalName);
        // utmdump($backup_filename);
        // $outputFile      = str_replace('.mp4', '_chapters.mp4', $OriginalName);

        Filesystem::renameFile($OriginalName, $backup_filename);
        // utmdump($NewName);

        Filesystem::renameFile($NewName, $OriginalName);
    }

    public function getVideoChapters($videoInfo, $textField)
    {

        $videoKey    = 0;
        $chapterRow  = [];
        $chapters    = [];
        $chapterPos  = [];
        $chapterIdx  = 0;
        $rowIdx      = 0;
        foreach ($videoInfo as $k => $row) {
            if ($k == 0) {
                // utmdd($row);
            }
            if (! \array_key_exists('timeCode', $row)) {
                return null;
            }

            if ($row['video_key'] != $videoKey) {
                $videoKey   = $row['video_key'];
                $chapterIdx = 0;
            }

            $chapters[$row['video_key']]             = [
                'filename' => $row['filename'],
            ];

            if ($chapterIdx == 0) {
                $endTime =  $row['duration'] / 1000;
                if (\array_key_exists($rowIdx + 1, $videoInfo)) {
                    $endTime = $videoInfo[$rowIdx + 1]['timeCode'] - 1;
                }
                $chapterRow[] = [
                    'id' => $row['id'],
                    'start' => 0,
                    'end'   => $endTime,
                    'text'  => $row['text'],
                    'thumbnail' => $row['thumbnail'],
                ];
                $chapterIdx++;
                $rowIdx++;

                continue;
            }
            $chapterRow[$chapterIdx]['start']        = (int) $row['timeCode'];

            if (\array_key_exists($rowIdx + 1, $videoInfo)) {
                $chapterRow[$chapterIdx]['end'] = $videoInfo[$rowIdx + 1]['timeCode'] - 1;
            } else {
                $chapterRow[$chapterIdx]['end'] = $row['duration'] / 1000;
            }
            $chapterRow[$chapterIdx]['id'] = $row['id'];
            $chapterRow[$chapterIdx]['thumbnail'] = $row['thumbnail'];

            $chapterRow[$chapterIdx]['text']         = $row['text'];

            $chapters[$row['video_key']]['chapters'] = $chapterRow;
            $chapterIdx++;
            $rowIdx++;
        }

        return $chapters;
    }

    public function getVideoMarks($videoInfo)
    {
        $videoKey  = 0;
        $markers   = [];
        $markerPos = [];
        foreach ($videoInfo as $k => $row) {
            if (! \array_key_exists('timeCode', $row)) {
                return null;
            }

            if ($row['video_key'] != $videoKey) {
                $videoKey  = $row['video_key'];
                $markerIdx = 0;
            }

            $markers[$row['video_key']] = [
                'filename' => $row['filename'],
            ];

            [$markerText,$markerKey] = explode('_', $row['markerText']);

            if (str_contains(strtolower($markerKey), 'start')) {
                $start = $row['timeCode'];
                $start = $this->videoDuration($start);

            }

            if (str_contains(strtolower($markerKey), 'end')) {
                $end = $row['timeCode'];
                $end = $this->videoDuration($end);


                $markerPos[$markerIdx] = [
                    'text' => $markerText,
                    'start' => $start,
                    'end'  => $end];
                $markerIdx++;
            }

            $markers[$row['video_key']]['markers'] = $markerPos;
        }

        return $markers;
    }

    public function videoDuration($duration)
    {

         if (str_contains($duration, ':')) {

            return $duration;
        }

        $seconds = (int) round($duration);
        $secs    = $seconds % 60;
        $hrs     = $seconds / 60;
        $hrs     = floor($hrs);
        $mins    = $hrs % 60;
        $hrs /= 60;

        return \sprintf('%02d:%02d:%02d', $hrs, $mins, $secs);
    }
}
