<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Test\HelperCmd;

use FFMpeg\FFMpeg;
use Exception;
use Mediatag\Bundle\Dialog\Options\Common;
use Mediatag\Bundle\Dialog\Widgets\Buildlist;
use Mediatag\Bundle\Dialog\Widgets\Gauge;
use Mediatag\Bundle\Dialog\Widgets\Menu;
use Mediatag\Bundle\WhipTail\Controller as WhipTail;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Database\StorageDB;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem;
use Mediatag\Modules\Filesystem\Traits\ScriptWriterHelper;
use Mediatag\Modules\Metatags\MetaTagInfo;
use Mediatag\Modules\TagBuilder\Json\Reader;
use Mediatag\Modules\TagBuilder\TagReader;
use Mediatag\Modules\TagBuilder\VideoPattern;
use Mediatag\Modules\VideoInfo\VideoInfo;
use Mediatag\Traits\MediaFFmpeg;
use Nette\Utils\FileSystem;
use Nette\Utils\Finder as NetteFinder;
use Nette\Utils\Strings;
use Symfony\Component\Console\Helper\FormatterHelper;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Finder\Finder;
use UTM\Bundle\mysql\MysqliDb;
use UTM\Utilities\Option;
use UTMDbLib\Metatags\Artist;
use UTMDbLib\VideoInfo\VideoInfo as LibVinfo;
use Nette\Utils\FileSystem as NetteFile;
use Mediatag\Commands\Test\HelperCmd\traits\jsonExporter;
use Mediatag\Commands\Test\HelperCmd\traits\BackupVideos;
use Mediatag\Commands\Test\HelperCmd\traits\phDbImport;

use Amp\Pipeline\Pipeline;
use Amp\Process\Process;
use Amp\ByteStream;

use function count;
use function dirname;
use function Amp\ByteStream\getStdout;
    use Mediatag\Commands\Clip\Helper;

use const __LIBRARY__;
use const __PLEX_DOWNLOAD__;
use const __PLEX_DOWNLOADED__;
use const DIRECTORY_SEPARATOR;
use const FILTER_VALIDATE_URL;
use const PHP_URL_PATH;

class TestCommands
{
    use BackupVideos;
    use jsonExporter;
    use MediaFFmpeg;
    use ScriptWriterHelper;
    use Helper;
    use phDbImport;


    private $CorruptedFiles =   __DATA_LISTS__ . '/corrupted_files.txt';

    private $existingFiles = '/home/bjorn/ExistingStudioFiles.txt';

    private static $BAD_FILE = __PLEX_VAR_DIR__ . '/bad_files.txt';

    public function testffmpeg()
    {
        $start = '00:01:00';
        $duration = '00:00:30';
        $ffmpeg = '/usr/bin/ffmpeg';
        $ffprobe = '/usr/bin/ffprobe';
        $source = '/media/Videos/Plex/XXX/Studios/Mom Lover/Moms Family Secrets/Single/momsfamilysecrets_my_stepmoms_huge_tits_have_healing_powers_1920.mp4';
        $destination = '/media/Videos/Plex/XXX/Clips/Mom Lover/Moms Family Secrets/Single/momsfamilysecrets__Cumshot_0.mp4';

        $marker['text'] = '__Cumshot_0';
        $marker['start'] = $start;
         $marker['end'] = $duration;
 $this->ffmpegCreateClip($source, $marker, 2);

exit;
$command = \sprintf( "%s -v error -select_streams v:0 -show_entries stream=nb_read_frames -of csv=p=0 '%s'",
 $ffprobe,
            $source,);

   $process = Process::start($command);
        echo $process->getCommand() . PHP_EOL;

 $stream = $process->getStderr();
        while (null !== $chunk = $stream->read()) {
            echo $chunk;

        }
        $exitCode = $process->join();
        echo "Process exited with {$exitCode}.\n";

exit();


        $command = \sprintf( "%s -y -nostdin  -progress - -nostats -ss %s -i '%s' -t %s -c:v libx264 -c:a aac '%s'",
            $ffmpeg,
            $source,
            $start,
            $duration,
            $destination,
        );
        $process = Process::start($command);
        echo $process->getCommand() . PHP_EOL;

        $stream = $process->getStderr();
        while (null !== $chunk = $stream->read()) {
            echo $chunk;

        }
        $exitCode = $process->join();
        echo "Process exited with {$exitCode}.\n";

    }

    private function copyWithProgress($source, $destination, $chunkSize = 1048576) // 1 MB chunks
    {
        // Mediatag::$Console->writeln("Starting copy with progress...");
        // Mediatag::$Console->writeln($source);
        // Mediatag::$Console->writeln($destination);
        if (! file_exists($source)) {
            throw new \Exception("Source file does not exist: $source");
        }

        $sourceSize = filesize($source);
        if ($sourceSize === false || $sourceSize === 0) {
            throw new \Exception('Unable to get file size or file is empty.');
        }

        $totalChunks = ceil($sourceSize / $chunkSize);
        // utmdump($totalChunks);


        // ProgressBar::setFormatDefinition(
        //     'minimal',
        //     '<info>%progress%</info><fg=white;bg=blue>%bar%</>'
        // );


        $progressBar = new ProgressBar(Mediatag::$output, $totalChunks);
        // $progressBar->setRedrawFrequency(100);
        // $progressBar->maxSecondsBetweenRedraws(0.2);
        // $progressBar->minSecondsBetweenRedraws(0.1);



        // the finished part of the bar
        $progressBar->setBarCharacter('<comment>=</comment>');

        // the unfinished part of the bar
        $progressBar->setEmptyBarCharacter(' ');

        // the progress character
        $progressBar->setProgressCharacter('|');

        $progressBar->setBarWidth(77);
        $progressBar->setFormat('[%bar%] %progress%');

        if (file_exists($destination)) {
            $destFileSize =  filesize($destination);
            if ($destFileSize >= $sourceSize) {
                // Mediatag::$Console->writeln('Destination file is newer or same size, skipping copy.');

                return false; // Skip copying if destination is newer or same size
            }
            Mediatag::$Console->writeln('<warning>Deleting destination file.</warning>');
            rename($destination, $destination . '.bak');

            //    utmdd([$source, $sourceSize, $destination,$destFileSize , "Destination file exists"]);
        }
        // Mediatag::$Console->writeln('Destination file does not exist.');
        // utmdd([$source, $destination, filesize($destination),    "Destination does not file exists"]);
        $src = fopen($source, 'r');
        if (! $src) {
            throw new \Exception('Failed to open source file.');
        }
        // if (is_file($destination)) {
        FileSystem::createDir(\dirname($destination));
        // } else {
        // FileSystem::createDir($destination);
        // }

        $dest = fopen($destination, 'w');
        if (! $dest) {
            fclose($src);
            throw new \Exception('Failed to open destination file.');
        }
        Mediatag::$Console->writeln('<info>' . $this->i . '</info><comment> copying ' . basename($source) . '</comment>');

        $progressBar->start();

        $copied = 0;
        while (! feof($src)) {
            $buffer = fread($src, $chunkSize);
            if ($buffer === false) {
                fclose($src);
                fclose($dest);
                $progressBar->finish();
                Mediatag::$Console->writeln('');

                Mediatag::$Console->writeln('Error reading source file. ' . basename($source));
                Mediatag::$Console->writeln('Removing destination file. ' . $destination);
                unlink($destination); // Remove the incomplete destination file

                file_put_contents(self::$BAD_FILE, basename($source) . \PHP_EOL, \FILE_APPEND);
                utmdump("adding $source to bad files list");

                return false;
            }

            $written = fwrite($dest, $buffer);
            if ($written === false) {
                fclose($src);
                fclose($dest);
                throw new \Exception('Error writing to destination file.');
            }

            $copied += $written;

            // utmdump($written);
            // Calculate and display progress
            $progress = ($copied / $sourceSize) * 100;
            // echo "\rCopying: " . number_format($progress, 2) . "%";

            $progressBar->setMessage(number_format($progress, 2) . '%', 'progress');
            $progressBar->advance();
            flush();
        }

        fclose($src);
        fclose($dest);
        $progressBar->finish();
        Mediatag::$Console->writeln('');

        return true; // Indicate that the copy was successful
        //    echo "\nCopy complete!\n";
    }

    private function is_dir_empty(string $dir): bool
    {

        if (! is_dir($dir)) {
            return false; // Not a directory
        }
        $entries = scandir($dir);

        //  utmdump($entries);
        // An empty directory has only '.' and '..'
        return \count($entries) === 2;
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, \count($units) - 1);
        $bytes /= 1024 ** $pow;

        return round($bytes, $precision) . ' ' . $units[$pow];
    }

    public function sortDirs()
    {

        $max = Option::getValue('max');
        $range = Option::getValue('range', true);
        // utmdd($range);
        $total_files =  0;
        if ($max !== null && $range !== null) {
            $total_files = $max * $range;
        }


        $fileArray = [];
        $dirArray = [];

        $fileInfoSection  = Mediatag::$output->section();
        $MetaBlockSection = Mediatag::$output->section();
        $BarBottom        = Mediatag::$output->section();
        $formatter = new FormatterHelper();

        $finder      = new Finder();
        $baseDir = __CURRENT_DIRECTORY__;
        $dirs        = $finder->directories()->in($baseDir)->depth('1')->sortByName(true);

        $x = 1;
        foreach ($dirs as $dir) {
            $dirArray[] = $dir->getPathname();
            if ($max !== null && $max == $x) {
                break;
            }
            $x++;
        }

        foreach ($dirArray as $dirPath) {
            $n = 1;
            $files = (new Finder())->files()->in($dirPath)->sortByName(true);
            $dirIndex = Strings::after($dirPath, '/', -1);
            foreach ($files as $file) {
                $fileArray[$dirIndex][] = ['filename' => $file->getFilename(), 'root' => $dirPath, 'filesize' => $file->getSize()];
                if ($range !== null && $n >= $range) {
                    break;
                }
                $n++;
            }
        }
        $keys = array_keys($fileArray);
        $count = 0;
        foreach ($keys as $key) {
            $count += \count($fileArray[$key]);
        }

        $MetaBlockSection->setMaxHeight(9);
        foreach ($fileArray as $i => $files) {
            $currentDir = $files[0]['root'];
            $fileInfoSection->writeln('<id>   </> <info> Current Directory:    ' . $currentDir . '</info>');

            foreach ($files as $file) {
                $id = str_pad($count, 3, ' ', \STR_PAD_LEFT);
                $count--;

                $filename = FileSystem::joinPaths($currentDir, $file['filename']);
                $filesize = $file['filesize'];

                $newDir = FileSystem::joinPaths(__PLEX_HOME__, 'Pornhub', 'Premium', basename($currentDir));
                $movedDir = FileSystem::joinPaths(__CURRENT_DIRECTORY__, '..', 'MovedDir', basename($currentDir));
                $newFilename = FileSystem::joinPaths($newDir, basename($filename));
                $filesizeFormatted = $this->formatBytes($filesize);

                $filename_text = $formatter->truncate(basename($filename), 60);
                $filename_text = str_pad($filename_text, 65, ' ', \STR_PAD_RIGHT);

                // if (file_exists($newFilename)) {
                //     $existingFilesize = filesize($newFilename);
                //     if ($existingFilesize < $filesize) {
                //         unlink($newFilename);
                //     }
                // }
                if (! file_exists($newFilename)) {
                    // utmdump(['Copying' => [$filename, $newFilename]]);
                    $MetaBlockSection->overwrite('<id>' . $id . '</> <info>Copying</info> <file>' . $filename_text . '</file> <comment>' . $filesizeFormatted . '</comment>');
                    $this->copyWithProgress($filename, $newFilename);
                    $moveFile = FileSystem::joinPaths($movedDir, basename($filename));
                    // utmdump(['Moving' => [$filename, $moveFile]]);
                    $MetaBlockSection->writeln('<id>' . $id . '</> <info>Moving</info>');
                    FileSystem::rename($filename, $moveFile);
                } else {
                    $MetaBlockSection->overwrite('<id>' . $id . '</> <comment>Skipped</comment> <file>' . $filename_text . '</file>');
                }
                // utmdd($newDir, $newFilename);
            }


            if ($this->is_dir_empty($currentDir)) {
                $fileInfoSection->writeln('<error> DELETING ' . $currentDir . ' </error>');
                // utmdump(['Moving Directory' => [$currentDir]]);
                // FileSystem::delete($currentDir);
            }

        }



    }



    // $fileInfoSection->writeln("<info> Current Directory:    $dirPath</info>");


    // $MetaBlockSection->setMaxHeight(9);
    // if ($total_files == 0) {
    //     $total_files = $files->count();
    // }

    // utmdump([$files->count(), $range]);

    // foreach ($files as $file) {

    //     $id = str_pad($total_files, 3, ' ', \STR_PAD_LEFT);
    //     $total_files--;

    //     $filesize = $file->getSize();
    //     $filesizeFormatted = $this->formatBytes($filesize);

    //     $newFilePath = FileSystem::joinPaths($newDir, $file->getFilename());
    //     $filename = $formatter->truncate(basename($file->getPathname()), 60);
    //     $filename = str_pad($filename, 65, ' ', \STR_PAD_RIGHT);

    //     if (file_exists($newFilePath)) {
    //         $existingFilesize = filesize($newFilePath);
    //         if ($existingFilesize < $filesize) {
    //             unlink($newFilePath);
    //         }
    //     }
    //     if (! file_exists($newFilePath)) {

    //         $MetaBlockSection->overwrite('<id>' . $id . '</> <info>Copying</info> <file>' . $filename . '</file> <comment>' . $filesizeFormatted . '</comment>');
    //         $this->copyWithProgress($file->getPathname(), $newFilePath);
    //         $moveFile = FileSystem::joinPaths($movedDir, $file->getFilename());
    //         // $MetaBlockSection->writeln('<id>' . $n . '</> <info>Moving</info>');
    //         FileSystem::rename($file->getPathname(), $moveFile);
    //     } else {
    //         $MetaBlockSection->overwrite('<id>' . $id . '</> <comment>Skipped</comment> <file>' . $filename . '</file>');
    //     }
    //
    //     $n++;

    // }
    // if ($this->is_dir_empty($dirPath)) {

    //     $BarBottom->writeln('<info>' . $dirPath . ' => ' . $movedDir . '</info>');
    //     FileSystem::rename($dirPath, $movedDir);
    // }

    private function arraySearch($array, $search)
    {
        foreach ($array as $key => $value) {
            if (str_contains($value, $search)) {
                return $key;
            }
        }

        return false;
    }

    public function listStudioFiles()
    {


        $lines  =  FileSystem::readLines($this->existingFiles, true);
        foreach ($lines as $lineNum => $line) {
            $tline =  trim(preg_replace('/[\x00-\x1F\x7F]/', '', $line));
            if ($tline !== '') {
                $existingFiles[] = $tline;
                //                $existingFiles[] = preg_replace('/(_[0-9]{1,4}.*\.mp4)/', '', $tline);
            }
        }
        unset($existingFiles[0]);
        //    utmdd($existingFiles);

        $fileArray = [];
        $dups = [];
        $totalSize = 0;
        $finder      = new Finder();
        $files        = $finder->files()->in(\__CURRENT_DIRECTORY__)->name('*.mp4')->sortBySize();
        // Mediatag::$Console->writeln($dirs->count() . ' files found');
        foreach ($files as $file) {
            // $key = basename( ".info.json");
            $search  = preg_replace('/(_[0-9]{1,4}.*\.mp4)/', '', $file->getFilename());

            if ($existingFile = $this->arraySearch($existingFiles, $search)) {

                utmdump([$existingFile, $file->getFilename(), $existingFiles[$existingFile]]);
                $currentFile = $existingFiles[$existingFile];


                $winPath = str_replace('/media/Videos/Plex/XXX/Studios/', 'D:\\Plex\\Studios\\', $file->getRealPath());
                $winPath = str_replace('/', '\\', $winPath);
                $mvFile[] = 'RenameStudioFile -Old "D:\\Plex\\Videos\\' . $currentFile . '" -New "' . $winPath . '"';


                //                $file->getRealPath();
                // utmdd(['filename' => $file->getFilename()]);
                continue;
            }
            $totalSize += $file->getSize();
            if ($totalSize > (1643704144 * 1024)) {
                // break;
            }
            $fileArray[] = $file->getRealPath();


        }
        $string = implode(\PHP_EOL, $mvFile);
        file_put_contents('/home/bjorn/RenameStudioFile.ps1', $string);

        //  utmdd($string);
    }


    // $dirIndex++;

    public function sortFiles()
    {

        $pc_dir = '/media/bjorns-pc';
        $fileArray = [];
        $dups = [];
        $finder      = new Finder();
        $files        = $finder->files()->in(__PLEX_HOME__ . '/Pornhub')->name('*.mp4')->sortByName(true);
        // Mediatag::$Console->writeln($dirs->count() . ' files found');
        foreach ($files as $file) {
            // $key = basename( ".info.json");
            $fileArray[] = ['filename' => $file->getFilename(), 'path' => $file->getRealPath()];
        }

        $count = \count($fileArray);

        $bkFinder      = new Finder();
        $bkFinder->files()->in($pc_dir . '/Pornhub');
        foreach ($fileArray as $n => $file) {

            $filename = $file['filename'];
            $path = $file['path'];
            Mediatag::$Console->write('<info>' . $n + 1 . '</> Looking for <file>' . $filename . '</file>');
            $found = false;
            $serverFile = str_replace(__PLEX_HOME__, '', $path);
            foreach ((clone $bkFinder)->name($filename) as $ffile) {
                $backupFile = '/Pornhub/' . $ffile->getRelativePathname();
                $found = true;
            }
            if ($found) {
                Mediatag::$Console->writeln('<comment> Found</comment> ');
                if ($backupFile != $serverFile) {
                    //     echo "MATCHED" . PHP_EOL;
                    // } else {
                    Mediatag::$Console->writeln('Moving <file>' . $backupFile . '</file> to');
                    Mediatag::$Console->writeln(' <file>' . $serverFile . '</file>');
                    FileSystem::createDir(\dirname($pc_dir . $serverFile));
                    FileSystem::rename($pc_dir . $backupFile, $pc_dir . $serverFile);
                }

                // exit;
            }
            if (! $found) {
                Mediatag::$Console->writeln('<error> not found </>');
                FileSystem::createDir(\dirname($pc_dir . $serverFile));
                $this->copyWithProgress($path, $pc_dir . $serverFile);
            }
            $renamedFile = str_replace('XXX/Pornhub', 'XXX/Old/Pornhub', $path);
            FileSystem::createDir(\dirname($renamedFile));
            FileSystem::rename($path, $renamedFile);

            // if($bkFinder->hasResults()) {
            //     foreach ($bkFinder as $bkfile) {
            //         $pcFile = str_replace( $pc_dir,'', $bkfile->getRealPath());
            //         $serverFile = str_replace( __PLEX_HOME__,'', $path);
            //         if( $pcFile != $serverFile) {
            //             $dups[] = ['server' => $serverFile, 'pc' => $pcFile];
            //              utmdd([ $serverFile, $pcFile]);
            //         }

            //     }
            // }
        }


    }

    public function copyvideoid()
    {
        $db  = MysqliDb::getInstance();
        $q = 'SELECT f.id, f.video_key FROM `mediatag_video_file` f left join mediatag_video_metadata m on m.video_key = f.video_key where m.video_id is null limit 2500';
        $artistRes = $db->rawQuery($q);
        //   utmdd($artistRes);
        foreach ($artistRes as $v => $row) {
            $q2 = "UPDATE `mediatag_video_metadata` SET `video_id` = '" . $row['id'] . "' WHERE video_key like '" . $row['video_key'] . "'";
            Mediatag::$Console->writeln($q2);
            $db->rawQuery($q2);
            // utmdump($q2);

        }
    }

    private function artistOut($msg, $label = 'info')
    {
        if (\is_array($msg)) {
            foreach ($msg as $key => $str) {
                $this->artistOut($key . ' => ' . $str, $label);
            }
        } else {
            $string = '<' . $label . '>' . $msg . '</' . $label . '>';
            Mediatag::$Console->writeln($string);
        }
    }

    private function updateMetafield($video_key, $artist, $correntName)
    {

        $db  = MysqliDb::getInstance();
        $mquery = "SELECT artist FROM `mediatag_video_metadata` WHERE `video_key` LIKE '" . $video_key . "'";
        $artistRes = $db->rawQuery($mquery);
        $artist_array = explode(',', $artistRes[0]['artist']);
        $key = array_search($artist, $artist_array, true);
        $artist_array[$key] = $correntName;

        $artist_str = implode(',', $artist_array);

        $mquery = "UPDATE mediatag_video_metadata SET artist = '" . $artist_str . "' WHERE video_key LIKE '" . $video_key . "'";
        $this->artistOut($mquery, 'error');
        $db->rawQuery($mquery);
        // utmdump($mquery);


    }

    private function findArtist($name, $video_id)
    {
        $name = trim($name);
        $nameKey = strtolower(str_replace([' ', "'"], ['', ''], $name));
        $db  = MysqliDb::getInstance();

        $sql = "SELECT * FROM `mediatag_artist_ph` WHERE `nameKey` LIKE '" . $nameKey . "' ORDER BY `star_thumb` ASC";
        $res = $db->rawQuery($sql);

        if (\count($res) == 1) {
            $artist_id = $res[0]['id'];
            $equery = 'SELECT * FROM `mediatag_artist_map` where video_id = ' . $video_id . ' and artist_id = ' . $artist_id;
            $exists = $db->rawQuery($equery);
            // utmdump([$equery,$exists,count($exists)]);
            if (\count($exists) == 0) {
                $insertQ = 'INSERT INTO mediatag_artist_map (id,video_id, artist_id) VALUES (NULL, ' . $video_id . ',' . $artist_id . ')';
                $db->rawQuery($insertQ);
                $this->artistOut($insertQ . ' Artist => ' . $res[0]['star_name'], 'comment');
            }
            if ($name != $res[0]['star_name']) {
                utmdd($name, $res);
                $this->updateMetafield($this->video_key, $name, $res[0]['star_name']);
            }

            return $res[0]['star_name'];
        }
        // utmdump($res);

        return false;

    }

    public function getArtistList()
    {

        $db  = MysqliDb::getInstance();


        // $db->where("m.artist")


        // done dont run now.
        // $sql = 'SELECT f.id,m.video_key,map.artist_id, p.star_name FROM mediatag_video_metadata m  LEFT JOIN mediatag_video_file f on f.video_key = m.video_key LEFT join mediatag_artist_map map on map.video_id = f.id left join mediatag_artist_ph p on map.artist_id = p.id   WHERE m.artist IS NULL and map.artist_id is not NULL LIMIT 500;';
        // utmdd($sql);
        // $res = $db->rawQuery($sql);
        // foreach ($res as $i => $videoInfo) {
        //     $artistArray[$videoInfo['video_key']][] = $videoInfo['star_name'];

        // }
        // $z = 0;
        // foreach ($artistArray as $video_key => $artist_array) {
        //     $z++;
        //     $artists = implode(',', $artist_array);
        //     $q2 = "UPDATE mediatag_video_metadata SET artist = '" . $artists . "' WHERE video_key = '" . $video_key . "'";
        //     $resres2 = $db->query($q2);
        //     utmdump([$z => $q2]);
        // }



        $q     = 'SELECT f.id,m.video_key,m.artist FROM `mediatag_video_metadata` m left join mediatag_video_file f on f.video_key = m.video_key left join mediatag_artist_map map on map.video_id = f.id where m.artist is not NULL ORDER BY f.id ASC';
        $q     .= ' limit 100';
        $this->artistOut($q, 'question');
        // utmdd($q);
        $result = $db->query($q);
        foreach ($result as $i => $row) {
            $video_id = $row['id'];
            $this->video_key = $row['video_key'];
            $artist_key = $row['artist'];
            if (str_contains($artist_key, ',')) {
                $artists = explode(',', $artist_key);
                utmdump($artists);
                foreach ($artists as $n => $name) {
                    $sucess = $this->findArtist($name, $video_id);
                    if ($sucess === false) {
                        $this->artistOut([$name, $video_id, $this->video_key], 'question');
                        Mediatag::$Console->writeln('');

                        continue;
                    }
                    $this->artistOut($sucess, 'info');
                    // $this->updateMetafield($video_key, $name);
                }

                continue;
            }

            $sucess =  $this->findArtist($artist_key, $video_id);
            if ($sucess === false) {
                $this->artistOut([$artist_key, $video_id, $this->video_key], 'error');
                Mediatag::$Console->writeln('');

                continue;
            }
            // $this->updateMetafield($video_key, $artist_key);
        }

        // $q = 'SELECT  DISTINCT(video_id) FROM `mediatag_artist_map`';
        // $users = $db->rawQuery($q);
        // foreach ($users as $i => $info) {
        //     $video_id = $info['video_id'];
        //     $query = 'SELECT * FROM `mediatag_video_file` WHERE `id` = ' . $video_id;
        //     $res = $db->rawQueryOne($query);
        //     if ($res === null) {
        //         Mediatag::$Console->text(["removing map for video ID $video_id"]);
        //         $del_q = 'DELETE FROM mediatag_artist_map WHERE `mediatag_artist_map`.`video_id` = ' . $video_id;
        //         $dres = $db->rawQuery($del_q);
        //     }




        // }



        // utmdump($users);

    }

    public function regextest()
    {

        // $pat = '<ALL>? SEP_D SCENE SEP_U SEASON SEP_U <ALL> FILE_RES_LONG';
        $pat = '[glamkore|pretty_and_raw|rammed|trickery]? SEP_D? <ALL> SEP_D SCENE SEP_DOT FILE_RES_LONG ';

        // 'pattern'             => '/(glamkore|pretty_and_raw|rammed|trickery)\_([a-zA-Z_]{1,})[0-9]?\_scene.*[0-9]{1,4}.*\.mp4/i',

        $str =          'DirtyLittleCheerleaderStories-Scene1_s01_ChadWhite_LilyLarimar_1080p_h264.mp4';
        $str2 =          'DirtyLittleCheerleaderStories-Scene1_s01_ChadWhite_LilyLarimar_1080p.mp4';
        $str = 'hooked-up-scene-3.1080p.mp4';

        $patt =  VideoPattern::pattern($pat);
        Mediatag::$Console->note($patt);


        preg_match($patt, $str, $out);
        Mediatag::$Console->text($out);

        preg_match($patt, $str2, $out);
        Mediatag::$Console->text($out);

    }

    public function guiTest()
    {
        $filelist_array = $this->VideoList['file'];

        $common = new \Mediatag\Bundle\Dialog\Options\Common(
            ['backtitle', 'Testing Dialog...'],
        );

        foreach ($filelist_array as $key => $fileInfo) {
            $items[] = new \Mediatag\Bundle\Dialog\Options\Item($key, $fileInfo['video_name']);
        }

        $box = new \Mediatag\Bundle\Dialog\Widgets\Buildlist('Change items:', 0, ...$items);
        $dialog = new \Mediatag\Bundle\Dialog\Dialog($common, $box);
        $dialog->run();


        echo \PHP_EOL, 'Output is: ', $dialog->output(), \PHP_EOL, 'Exit code: ', $dialog->exit_code(), \PHP_EOL;



    }

    public function moveJsonCache()
    {
        $file_string = '';

        $finder      = new Finder();
        $dirs        = $finder->files()->in(\__PLEX_DOWNLOAD__)->name('*.json'); // ->depth(0);
        foreach ($dirs as $dir) {
            // $key = basename( ".info.json");
            $video_key = MediaFile::getVideoKey($dir->getRealPath());
            $newFile   = MediaFile::getjsonFilename(__JSON_CACHE_DIR__, $video_key);
            //  $file_string .= 'https://www.pornhub.com/view_video.php?viewkey=' . $key . PHP_EOL;


            if (file_exists($newFile)) {
                Mediatag::$Console->writeln('<info> deleting ' . $dir->getRealPath() . ' </>');
                unlink($dir->getRealPath());

                continue;
            }
            FileSystem::rename($dir->getRealPath(), $newFile, false);
            Mediatag::$Console->writeln('<info>' . $newFile . ' </>');
            // exit;
        }

        // MediaFilesystem::writeFile(Process::JSONPLAYLIST, $file_string);

    }

    public function fixPhVideos()
    {
        $finder = new Finder();
        $dirs   = $finder->directories()->in('/media/Videos/Plex/XXX/Pornhub/Studios/Adult Mobile');
        foreach ($dirs as $dir) {
            Mediatag::$Console->writeln('<info>' . $dir->getRealPath() . '</>');


        }
    }

    public function RenamePrivate()
    {
        $filelist_array = $this->VideoList['file'];
        foreach ($filelist_array as $key => $fileInfo) {
            $existing_json_file = null;
            if (preg_match('/\-([a-zA-Z0-9]{0,6}_[a-zA-Z0-9]{3}_[0-9]{0,4}\.mp4)/', $fileInfo['video_name'], $output_array)) {
                // find old jsonFile
                // rename old file to new file

                $video_file  = $fileInfo['video_file'];
                $new_file    = $fileInfo['video_path'] . \DIRECTORY_SEPARATOR . $output_array[1];

                Mediatag::$Console->writeln('<info>renaming</>');
                Mediatag::$Console->writeln('<comment>' . $fileInfo['video_name'] . ' to </>');
                Mediatag::$Console->writeln('<comment>' . $new_file . ' </>');

                FileSystem::rename($video_file, $new_file, false);
                $videoFile   = new MediaFile($new_file);
                $newvideokey = $videoFile->videokey();

                $json_file   = __STUDIO_JSON_CACHE_DIR__ . '/' . $fileInfo['video_key'] . '.info.json';
                $newJsonFile = __STUDIO_JSON_CACHE_DIR__ . '/' . $newvideokey . '.info.json';
                if (file_exists($json_file)) {
                    FileSystem::rename($json_file, $newJsonFile);
                }

                // utmdump([$json_file, $newJsonFile, $video_file, $new_file]);
            }
            Mediatag::$Console->writeln('<info>' . $fileInfo['video_name'] . '</>');
        }

        // preg_match('/\-([a-zA-Z0-9]{0,6}_[a-zA-Z0-9]{3}_[0-9]{0,4}\.mp4)/', $input_line, $output_array);
    }

    public function getJsonFilelist()
    {
        $conn         = new StorageDB();

        $file_array   = $conn->getDbFileList();

        $filearray    = [];
        $jsonFileList = [];

        // utmdump($this->file_array);
        foreach ($file_array as $json_key => $file) {
            $backupFile = '';
            if (str_starts_with($json_key, 'x')) {
                $json_file = __STUDIO_JSON_CACHE_DIR__ . '/' . $json_key . '.info.json';
            } else {
                $json_file = __JSON_CACHE_DIR__ . '/' . $json_key . '.info.json';
            }

            if (file_exists($json_file)) {
                $json_file            = Reader::checkJsonForUpdate($json_file, $json_key);

                $filearray[$json_key] = ['file' => $file, 'json' => $json_file];
                $jsonFileList[]       = $file;
            }
        }

        $this->NewFilesCommandScript(
            $jsonFileList,
            [
                'filename' => 'UpdateNewFiles.sh',
                'command'  => 'update',
                'options'  => ['update', '-f'],
            ],
        );
    }

    public function subtitlepath($file)
    {
        $fileInfo     = pathinfo($file);
        $directory    = $fileInfo['dirname'];
        $filename     = $fileInfo['filename'];
        $extension    = $fileInfo['extension'];
        // 2 "/media/Videos/Plex/XXX/Studios/Adult Time/Watch You Cheat/MFF/Subtitles"
        $subtitlePath = str_replace('Subtitles/', '', $directory) . \DIRECTORY_SEPARATOR . 'Subtitles' . \DIRECTORY_SEPARATOR;
        FileSystem::createDir($subtitlePath);

        return $subtitlePath . $filename . '.' . $extension;
    }

    public function moveSubtitles()
    {
        $file_array = Mediatag::$finder->Search(\__PLEX_HOME__ . \DIRECTORY_SEPARATOR . 'Subtitles', '*.srt*', exit: false);
        foreach ($file_array as $file) {
            $newFile = $this->subtitlepath($file);

            FileSystem::rename($file, $newFile);
            // utmdd($file, $newFile);
        }
    }

    public function listMarkers()
    {
        $db  = MysqliDb::getInstance();

        $map = [
            // 'plexweb_video_markers' => 'video_id',
            'plexweb_playlist_videos' => 'playlist_video_id',
            'plexweb_favorite_videos' => 'video_id',
            'mediatag_artist_map'     => 'video_id',
        ];

        foreach ($map as $table => $column) {
            $q     = 'SELECT DISTINCT ' . $column . ' FROM ' . $table . ' order by ' . $column . ' ';
            $users = $db->rawQuery($q);
            // utmdd($users, $db->getLastQuery());
            foreach ($users as $user) {
                $db->where('id', $user[$column]);
                $res = $db->getOne('mediatag_video_file');

                if ($res === null) {
                    $db->where($column, $user[$column]);
                    $db->delete($table);

                    // } else {
                    // utmdump($db->getLastQuery());
                }
            }
        }
    }

    public $videoFile;

    private function getMarkerThumbPath($file)
    {
        $img_web_path = (new MediaFilesystem())->makePathRelative($file, __PLEX_HOME__);
        // utmdump($img_web_path);
    }

    public function hello()
    {
        Mediatag::$Console->writeln('<info>Hellow people</>');
    }

    public function testMove()
    {
        $keys = [
            '68f80a6b8693f',
            'ph598a38f3ec724',
            'ph57224bb888c7b',
            'ph62c72845145ab',
            '66b6763928848',
            '667b0676eca47',
            '66422cd3897da',
            '65de3833278d6',
            '6678c1418b11f',
            '6781418a09c7c',
            '685b203d51d96',
            '67546761d5896',
            '68752bd20599a',
            '68bb42fdace1f',
        ];

        foreach ($keys as $key) {
            Mediatag::$Console->writeln('searching for key ' . $key);
            $file_array = Mediatag::$finder->Search(\__PLEX_DOWNLOAD__, '*' . $key . '*', exit: false);
            if (\count($file_array) > 0) {
                foreach ($file_array as $file) {
                    if (str_ends_with($file, '.mp4')) {
                        $currentPath  = \dirname($file);
                        $filename     = \DIRECTORY_SEPARATOR . basename($file, '.mp4');

                        $jsonFile     = $filename . '.info.json';
                        $videoFile    = $filename . '.mp4';

                        $newPath      = str_replace(\__PLEX_DOWNLOAD__, \__PLEX_DOWNLOADED__, $currentPath);
                        FileSystem::createDir($newPath);

                        $newVideoFile = $newPath . $videoFile;
                        $newJsonFile  = $newPath . $jsonFile;

                        FileSystem::rename($currentPath . $videoFile, $newVideoFile);
                        FileSystem::rename($currentPath . $jsonFile, $newJsonFile);
                        Mediatag::$Console->writeln('Moved Completed file <file>' . $videoFile . ' to downloaded </file>');
                    }
                }
            }
        }
    }

    public function importThumb()
    {
        $db        = MysqliDb::getInstance();

        $this->max = 2000;
        $db->where('gender', 'female');
        $db->where('star_thumb', '%media%', 'Not like');
        $res       = $db->map('star_name')->get('mediatag_artist_ph', $this->max);

        foreach ($res as $i => $row) {
            $nameKey    = strtolower(str_replace(' ', '_', $row['star_name']));
            $db->where('star_name', $nameKey);
            //  $db->where('star_thumb', '%media%', 'like');
            $res2       = $db->getone('mediatag_artist_ph1');
            $thumbnail  = $res2['star_thumb'];
            // utmdd($res2, $db->getLastQuery());

            $newnameKey = strtolower(str_replace('_', '', $res2['star_name']));
            if (str_contains($thumbnail, 'media')) {
                $query = "UPDATE ignore `mediatag_artist_ph` SET `star_thumb` = '" . $thumbnail . "' WHERE `mediatag_artist_ph`.`nameKey` = '" . $newnameKey . "'  and `mediatag_artist_ph`.`star_thumb`  not like '%media%'";
                // utmdd($query);
                $db->rawQuery($query);
                Mediatag::$Console->writeln('<info>' . $this->max . '</> Added ' . $row['star_name']);
                // utmdump($query);
            } else {
                $thumbnail = $this->saveArtistThumbnail($newnameKey, $thumbnail);
            }
            $this->max--;
            // utmdd($query);
        }
    }

    public function splitMethod()
    {
        $filename = __DIR__ . '/output.csv';

        $split    = 3000;
        // utmdump($filename);
        MediaFile::splitFile($filename, __DIR__, $split, 'batch_', '.csv');
    }

    public function searchPh()
    {
        // $client = Factory::create(['base_uri' => 'https://www.pornhub.com/webmasters/']);
        // $client->disableHttpErrorExceptions();
        // // $client->disableResponseWrapper();
        // $response = $client->stars()->getDetailed();
        // $search   = $response->toArray();

        include __DIR__ . '/output.php';
        $filename = __DIR__ . '/output/%N/output_%D.php';
        $chunks   = array_chunk($search['stars'], 500);
        $data     = [];
        $phpFiles = '';
        foreach ($chunks as $i => $pcs) {
            $data    = [];
            foreach ($pcs as $x => $star) {
                // $starAr = $star['star'];
                if ($star['star']['videos_count_all'] == '0') {
                    $data['NV'][] = $star['star'];

                    continue;
                }

                if ($star['star']['gender'] == 'male' || $star['star']['gender'] == 'female') {
                    $data['Stars'][] = $star['star'];
                } elseif ($star['star']['gender'] == 'unknown') {
                    $data['Unknown'][] = $star['star'];
                } else {
                    $data['NG'][] = $star['star'];
                }
            }
            $phpFile = str_replace('%D', $i, $filename);
            foreach ($data as $key => $array) {
                // $count[$key] = count($array);
                $arrayCode = "<?php\nreturn " . var_export($array, true) . ";\n";
                $phpFiles  = str_replace('%N', $key, $phpFile);
                file_put_contents($phpFiles, $arrayCode);
            }
            // $arrayCode = "<?php\nreturn " . var_export($data, true) . ";\n";
            // $phpFile = str_replace('%D', $i, $filename);
            // file_put_contents($phpFile, $arrayCode );
        }
    }

    public function importActors()
    {
        $db       = MysqliDb::getInstance();

        $actorDir = __DIR__ . '/output/Stars';
        foreach (NetteFinder::findFiles('*.php')->in($actorDir) as $name => $file) {
            Mediatag::$Console->writeln('Including ' . $file);
            $array        = require_once $file;
            $arrayChunk   = array_chunk($array, 50);
            foreach ($arrayChunk as $i => $starChunks) {
                $insertData = [];
                foreach ($starChunks as $x => $star) {
                    // $star['star_name'] = \strtolower($star['star_name']);
                    $star['star_name'] = trim($star['star_name']);
                    $star['nameKey']   = strtolower(str_replace(' ', '', $star['star_name']));
                    // $star['star_name'] = \str_replace(' ', '_', $star['star_name']);
                    // $star['nameKey'] = \str_replace(' ', '', $star['star_name']);
                    $insertData[]      = $star;
                }

                $id         = $db->setQueryOption('IGNORE')->insertMulti('mediatag_artist_ph', $insertData);
                // utmdd($id,$db->getLastQuery());
                // Mediatag::$Console->writeln($id . ' Added ' . $star['star_name']);

                // $exists = $db->where('star_name', $star['star_name'])->getOne('mediatag_artist_ph');
                // if (is_null($exists)) {
                //
                //
                // } else {
                //     Mediatag::$Console->writeln('<info>Skipping ' . $star['star_name'] . '</>');
                // }
            }

            $finishedFile = str_replace('/output/', '/output/finished/', $file);

            FileSystem::rename($file, $finishedFile, overwrite: true);
            // unset($array);
            // utmdd($finishedFile);
        }

        return true;
    }

    public function Actor()
    {
        $filelist_array = $this->VideoList['file'];
        foreach ($filelist_array as $key => $row) {
            $videoId = VideoInfo::GetVideoIdByKey($key);
            // utmdump($videoId);
        }
        MetaTagInfo::getTagIDbyValue('artist', 'Mick Blue');
    }
    // $arrayCodeNG = "<?php\nreturn " . var_export($NonGenderdata, true) . ";\n";
    // $arrayCodeNG = "<?php\nreturn " . var_export($NonGenderdata, true) . ";\n";

    // $phpFile   = str_replace('%D', 'G', $filename);
    // $phpFileNG = str_replace('%D', 'NG', $filename);

    // file_put_contents($phpFile, $arrayCode);

    // file_put_contents($phpFileNG, $arrayCodeNG);
    //  $file     = fopen($filename, 'w');

    // foreach ($search as $v => $stars) {

    // fclose($file);

    // utmdd($id, $exists);

    // Mediatag::$Console->writeln($video);

    public function getVideoInfo()
    {
        new Artist(__MYSQL_ARTIST_PH__, __MYSQL_ARTIST_MAP__);
        $vInfo          = new LibVinfo(__MYSQL_VIDEO_FILE__);
        $vInfo->setLibrary(\__LIBRARY__);
        // LibVinfo
        $filelist_array = $this->VideoList['file'];
        // Mediatag::$Display->LineBreaks = true;
        // Mediatag::$Display->DisplayTable($filelist_array);
        // Mediatag::$Console->writeln('');
        $tag            = 'artist';
        foreach ($filelist_array as $key => $row) {
            $info     = new TagReader();
            // $info->taglist = [$tag];
            $info->loadVideo($row);
            $data     = $info->getMetaValues();
            $tagValue = $data[$tag];

            $videoId  = $vInfo->getvideoId($key);

            if ($tag == 'artist') {
                $r = Artist::updateArtistMap($videoId, $tagValue);
                // MetaTagInfo::updateArtistMap($videoId, $tag, $tagValue);
            }
        }
        // utmdump($this->VideoList);
        // foreach ($this->VideoList['file'] as $videoInfo) {
        //     $this->displayTable->displayTable($videoInfo);
        // }
    }

    private function saveArtistThumbnail($artist, $thumbnail)
    {
        $db = MysqliDb::getInstance();

        //         $imageUrl = "https://example.com/sample.jpg";
        // $saveDir  = __DIR__ . "/images"; // Ensure this folder exists and is writable

        if (str_contains($thumbnail, 'phncdn')) {
            Mediatag::$Console->writeln('<info>' . $this->max . '</> Changin PH Thumbnail for ' . $artist);
            $img_file_path = '/home/bjorn/www/plex_web/html/images/thumbnails';

            $NewThumbnail  = $this->saveImageFromUrl($thumbnail, $img_file_path);
            // utmdd($NewThumbnail);
            if ($NewThumbnail !== false) {
                $data      = ['star_thumb' => $NewThumbnail];
                $db->where('nameKey', $artist);
                $db->update('mediatag_artist_ph', $data);
                $thumbnail = $NewThumbnail;
            }
        }

        return $thumbnail;
    }

    /**
     * Save an image from a given URL to a local folder.
     *
     * @param  string  $imageUrl  The full URL of the image
     * @param  string  $saveDir  The local folder path (must be writable)
     * @param  string|null  $fileName  Optional custom file name (with extension)
     * @return string|false Path to saved file on success, false on failure
     */
    public function saveImageFromUrl($imageUrl, $saveDir, $fileName = null)
    {
        // Validate URL
        if (! filter_var($imageUrl, \FILTER_VALIDATE_URL)) {
            echo "Invalid URL.\n";

            return false;
        }

        // Ensure save directory exists and is writable
        if (! is_dir($saveDir) || ! is_writable($saveDir)) {
            echo "Save directory does not exist or is not writable.\n";

            return false;
        }

        // Get image content
        $imageData    = @file_get_contents($imageUrl);
        if ($imageData === false) {
            echo "Failed to fetch image from URL.\n";

            return false;
        }

        // Determine file name
        if ($fileName === null) {
            $urlPath   = parse_url($imageUrl, \PHP_URL_PATH);

            $fileName  = basename($urlPath);
            $fileName  = Strings::after($fileName, ')', 2);

            $dir       = [];
            $fileId    = Strings::after(basename($fileName, '.jpg'), '_');
            if ($fileId !== null) {
                $dir = str_split($fileId, 2);
                array_pop($dir);
            }
            $imagePath = \DIRECTORY_SEPARATOR . implode(\DIRECTORY_SEPARATOR, $dir);
            // for ($i = 0; $i < $len; $i++) {
            //     $dir[] = $fileId[$i] . $fileId[$i++];
            // }

            // utmdump([$imageUrl, $urlPath, $fileName, $fileId[0]]);
            if (empty($fileName)) {
                $fileName = uniqid('img_', true) . '.jpg'; // fallback
            }
        }

        // Full save path
        $imagePath    = rtrim($imagePath, \DIRECTORY_SEPARATOR);
        $savePath     = rtrim($saveDir, \DIRECTORY_SEPARATOR) . $imagePath;

        FileSystem::createDir($savePath);
        $saveFile     = $savePath . \DIRECTORY_SEPARATOR . $fileName;
        $img_web_path = 'http://media.lan/plex/images/thumbnails' . $imagePath . \DIRECTORY_SEPARATOR . $fileName;

        // utmdd($saveFile, $img_web_path);
        // Save file
        if (! file_exists($saveFile)) {
            if (file_put_contents($saveFile, $imageData) === false) {
                echo "Failed to save image to folder.\n";

                return false;
            }
        }

        return $img_web_path;
    }

    public function findCorrupt()
    {
        $finder = new Finder();
        $dirs   = $finder->files()->in(__CURRENT_DIRECTORY__)->name('/\.mp4$/i');
        foreach ($dirs as $dir) {
            // Mediatag::$Console->writeln('<info>' . $dir->getRealPath() . '</>');

            $this->checkCorrupt($dir->getRealPath());

        }
    }

    private function checkCorrupt($file)
    {
        $command = ['ffprobe', '-loglevel', 'error', '-i', $file];
        $process = new Process($command);

        // utmdd($process->getCommandLine());

        $process->setTimeout(60);
        $process->run();

        if (! $process->isSuccessful()) {
            Mediatag::$Console->writeln('<error>Corrupt file detected: ' . $file . '</>');

            $dmg_dir      = str_replace('/XXX', '/XXX/dmg', \dirname($file));

            FileSystem::createDir($dmg_dir);
            // FileSystem::rename($file, $dmg_dir . '/' . basename($file));
            $dmgFile = str_replace(__PLEX_HOME__ . '/' . \__LIBRARY__ . '/', '', $file);
            $depth = 1;
            if (\__LIBRARY__ == 'Pornhub') {
                $depth = 2;
            }
            $network = str_replace(' ', '', Strings::before($dmgFile, '/', $depth));
            $dmgTextFile = __DATA_LISTS__ . '/' . \__LIBRARY__ . '-' . $network . '.txt';
            file_put_contents($dmgTextFile, $dmgFile . \PHP_EOL, \FILE_APPEND);
            // Mediatag::$Console->writeln('<error>' . $process->getErrorOutput() . '</>');
        } else {
            Mediatag::$Console->writeln('<info>File is valid: ' . $file . '</>');
        }

    }
}
