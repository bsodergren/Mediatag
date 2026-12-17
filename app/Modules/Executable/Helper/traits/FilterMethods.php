<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Executable\Helper\traits;

use Mediatag\Commands\Playlist\Process as PlaylistProcess;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Executable\Helper\VideoDownloader;
use Mediatag\Modules\Executable\MediatagExec;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem as Filesystem;
use Mediatag\Utilities\MediaArray;
use Mediatag\Utilities\Strings;
use Nette\Utils\FileSystem as nFileSystem;
use UTM\Utilities\Option;

use function array_key_exists;
use function count;
use function dirname;

use const __PLEX_DOWNLOADED__;
use const DIRECTORY_SEPARATOR;
use const FILE_APPEND;
use const PHP_EOL;

trait FilterMethods
{
    public $line_id;

    public $command;

    public function getShortName($filename)
    {
        $file      = str_replace(__PLEX_DOWNLOAD__, '', $filename);
        $file_name = basename($file);
        $file_path = ''; // str_replace($file_name, '', $file);
        $file_name = Strings::truncateString($file_name, 60, true, true);

        // $file_name = Strings::truncateString($file_name, 30, true);
        return $file_path . $file_name;
    }

    public function ytlpDownloadBuffer($command, $buffer, $line_id = null, $newLine = false): string
    {
        if ($command != 'Progress') {
            $buffer = MediatagExec::cleanBuffer($buffer);
        }

        $this->line_id = $line_id . ' ';
        $this->command = $command;
        $method        = 'download' . $command;

        $output        = $this->$method($buffer);
        // $output        = str_replace("\n", "", $output);
        if ($newLine === true) {
            $output = \PHP_EOL . $output;
        }

        return $output;
    }

    public function downloadDestination($buffer)
    {
        $text       = 'No text';
        $file       = 'No File';
        $buffer = str_replace("\n", ' ', $buffer);

        preg_match('/(\[[a-z]+\] [a-zA-Z0-9 :]+)(\[[a-z]+\] )?(Destination: )?(.*)/m', $buffer, $match);
        //         utmdump($buffer, $match);


        // preg_match('/(\[[a-z]+\] [a-zA-Z0-9 :]+)(\[[a-z]+\]) (Destination:) (.*)/m', $buffer, $match);

        if (\array_key_exists(4, $match) === true && $match[4] != '') {

            $file = $this->getShortName($match[4]);
        }
        if (\array_key_exists(3, $match) === true && $match[3] != '') {
            $text = $match[3];
        } else {
            $text = 'file downlaoding';
        }
        $outputText = PHP_TAB . '<text>' . $text . '<text> <file>' . $file . '</file>' . \PHP_EOL;

        // utmdump(["In Method " . __METHOD__ => $outputText,[$buffer, $match],]);
        return $outputText;
    }

    public function downloadProgress($buffer)
    {
        $output = trim($buffer);
        $output = '<download>' . $buffer . '</>';

        if (str_contains($buffer, '100%')) {
            $output .= \PHP_EOL;
        }

        return $output;
    }

    public function downloadExists($buffer, $line_id)
    {
        // VideoDownloader::LogBuffer('downloadExists = ' . $this->key . '', $buffer, 'download_error.log');
        // $this->num_of_lines--;

        $outputText =  $line_id . ' <error>' . $this->key . ' Already been  downloaded </error>';

        //   --$this->num_of_lines;
        // utmdump(["In Method " . __METHOD__ => $outputText ]);
        return $outputText;
    }

    public function downloadError($buffer)
    {
        // VideoDownloader::LogBuffer('downloadError = ' . $this->key . '', $buffer, 'download_error.log');
        // $this->num_of_lines--;
        //   --$this->num_of_lines;
        return ' <error> yyy ' . $buffer . '</error>';
    }

    public function downloadFixupM3u8($buffer)
    {
        preg_match('/(\[[a-zA-Z0-9]+\])(.*)"(.*)"/m', $buffer, $match);
        $text       = $match[1];
        $file       = $this->getShortName($match[3]);
        // $this->num_of_lines--;

        $outputText =  PHP_TAB . '<text>' . $text . '<text> <file>' . $file . '</file>';

        // utmdump(["In Method " . __METHOD__ => $outputText ]);
        return $outputText;
    }

    public function error($buffer, $line_id, $error)
    {
        $buffer                       = MediatagExec::cleanBuffer($buffer);
        if (str_contains($buffer, 'Lazy loading')) {
            return null;
        }

        // VideoDownloader::LogBuffer('PlaylistProcess::DISABLED Key = ' . $this->key . '', $buffer, 'download_error.log');

        $outputText                   = '';
        PlaylistProcess::$current_key = false;


        $outputText                   = $line_id . '  <error> xxx ' . $this->key . ' ' . $error . ' </error>';


        $this->updateIdList(PlaylistProcess::PREMIUM_PLAYLIST);
        $this->num_of_lines--;

        // Mediatag::$Console->writeln($outputText);
        // $this->updateIdList(PlaylistProcess::DISABLED);
        // utmdump(["In Method " . __METHOD__ => $outputText ]);
        return $outputText;
    }

    public function updateIdList($keyfile)
    {
        $id = $this->KeyPrefix . ' ' . $this->key;
        $this->writeidList($keyfile, $id);
    }

    private function writeidList($file, $line)
    {
        $archive_content = Filesystem::readLines($file);
        if (! $archive_content === false) {
            $archive_content[] = $line;
            $archive_content   = MediaArray::array_iunique($archive_content);
        } else {
            $archive_content = $line;
        }

        Filesystem::writeFile($file, $archive_content, false);
    }

    public function updatePlaylist($type, $file = null)
    {
        // utmdd($type, $file);
        if ($file !== null) {
            $pcs = pathinfo($file);
            if ($pcs['dirname'] == '.') {
                $file = __CURRENT_DIRECTORY__ . '/' . $file;
            }
        }

        // utminfo(func_get_args());
        if ($file === null) {
            $file = $this->playlist;
        }

        switch ($type) {
            case 'watchlaterPr':
                $url = 'https://www.pornhubpremium.com/view_video.php?viewkey=' . $this->key;
                // $this->Console->writeln($url);
                file_put_contents($file, $url . \PHP_EOL, \FILE_APPEND);
                break;
            case 'watchlater':
                $url = 'https://www.pornhub.com/view_video.php?viewkey=' . $this->key;
                // $this->Console->writeln($url);
                file_put_contents($file, $url . \PHP_EOL, \FILE_APPEND);

                break;
            case 'premium':
                $url = 'https://www.pornhubpremium.com/view_video.php?viewkey=' . $this->key;
                Mediatag::$Console->writeln('Premium File => ' . $url);

                // $this->Console->writeln($url);
                // if (! str_contains('premium', $file)) {
                $this->writeidList($file, $url);
                //                file_put_contents($file, $url . PHP_EOL, FILE_APPEND);
                // }

                break;
            case 'modelhub':
                $url = 'https://www.modelhub.com/video/' . $this->key;
                if (! str_contains('model_hub', $file)) {
                    file_put_contents($this->model_hub, $url . \PHP_EOL, \FILE_APPEND);
                }

                break;
            case 'error':
                $url = 'https://www.pornhub.com/view_video.php?viewkey=' . $this->key;
                Mediatag::$Console->writeln('Error  Not Found => ' . $url);
                // $ret = file_put_contents(PlaylistProcess::NOTFOUND, $url . PHP_EOL, FILE_APPEND);
                $this->updateIdList(PlaylistProcess::DISABLED);

                break;
            case '404':
                $url = 'https://www.pornhub.com/view_video.php?viewkey=' . $this->key;
                Mediatag::$Console->writeln('404 Not Found => ' . $url);
                // file_put_contents($file, $url . PHP_EOL, FILE_APPEND);
                $this->updateIdList(PlaylistProcess::NOTFOUND);
                break;
            default:
                $url = $type . '=>https://www.pornhub.com/view_video.php?viewkey=' . $this->key;
                // Mediatag::$Console->writeln($url);
                file_put_contents($file, $url . \PHP_EOL, \FILE_APPEND);
                break;
        }
    }

    public function downloadVideo($buffer, $line_id)
    {
        // $buffer = MediatagExec::cleanBuffer($buffer);

        PlaylistProcess::$current_key = $this->key;
        //        MediaFile::file_append_file(__LOGFILE_DIR__ . '/buffer/' . $this->key . '.log', $buffer . PHP_EOL);
        $bufferMethod                 = 'Progress';
        $newLine                      = false;
        // if (str_contains($buffer, 'Destination')) {

        // }

        if (str_contains($buffer, 'Destination')) {
            $bufferMethod = 'Destination';
            $newLine      = false;
        }

        if (str_contains($buffer, 'already been')) {
            $bufferMethod = 'Exists';
            $newLine      = true;

            // $this->num_of_lines--;
            $this->updatePlaylist('error', 'downloaded_list.txt');
        }
        if (str_contains($buffer, 'Got error')) {
            $bufferMethod = 'Error';
            $newLine      = true;
            $this->updatePlaylist('404', PlaylistProcess::NOTFOUND);
        }

        return $this->ytlpDownloadBuffer($bufferMethod, $buffer, $line_id, $newLine);
    }

    public function fixVideo($buffer, $line_id, $key = 'FixupM3u8')
    {
        if ($key != 'FixupM3u8') {
            Mediatag::error('There was an error ' . $key);
        }
        // --$this->num_of_lines;

        return $this->ytlpDownloadBuffer($key, $buffer, $line_id, false);
    }

    public function downloadJson($buffer, $line_id)
    {
        $buffer                       = MediatagExec::cleanBuffer($buffer);

        $outputText                   = '';
        PlaylistProcess::$current_key = false;


        $outputText                   = $line_id . '  <comment> loading json  ' . $this->key . '</comment>';


        // $this->updateIdList(PlaylistProcess::DISABLED);

        // Mediatag::$Console->writeln($outputText);
        // $this->updateIdList(PlaylistProcess::DISABLED);
        // utmdump(["In Method " . __METHOD__ => $outputText ]);
        return $outputText;
    }

    // public function moveNewJson($json_file)
    // {
    //     $json_file = trim($json_file);
    //      $success = preg_match('/-(p?h?[a-z0-9]+).info.json/', basename($json_file), $matches);

    //      $json_key =$matches[1];

    //       if (Mediatag::$filesystem->exists($json_file)) {

    //     $newJson_file = MediaFile::getjsonFilename(__JSON_CACHE_DIR__, $json_key,'Update' );

    //         if (Option::istrue('test')) {
    //             $out = "<question>jSon</question>\n\t<comment>Old:" . basename($json_file) . "</comment>\n\t<info>New:" . basename($newJson_file) . '</info>';
    //             Mediatag::$output->writeln($out);
    //         } else {
    //              utmdump([$json_file, $newJson_file]);
    //            Filesystem::renameFile($json_file, $newJson_file, true);
    //             if (Option::istrue('print')) {
    //                 echo 'finisihed';
    //             }
    //         }
    //         // }

    //         return true;
    //     }

    // }



    // public function moveDownloadedVideos($key)
    // {
    //     // Mediatag::$Console->writeln('searching for key ' . $key);
    //     $file_array = Mediatag::$finder->Search(\__PLEX_DOWNLOAD__, '*' . $key . '*', exit: false);

    //     if (count($file_array) > 0) {
    //         foreach ($file_array as $file) {
    //             if (!file_exists($file)) {
    //                 continue;
    //             }

    //             $currentPath  = dirname($file);
    //             if (str_ends_with($file, 'mp4')) {
    //                 $filename = DIRECTORY_SEPARATOR . basename($file, '.mp4');
    //             } elseif (str_ends_with($file, 'json')) {
    //                 $filename = DIRECTORY_SEPARATOR . basename($file, '.info.json');
    //             } else {
    //                 continue;
    //             }

    //             $jsonFile     = $filename . '.info.json';
    //             $videoFile    = $filename . '.mp4';

    //             $newPath      = str_replace(\__PLEX_DOWNLOAD__, __PLEX_DOWNLOADED__, $currentPath);
    //             nFileSystem::createDir($newPath);

    //             $newVideoFile = $newPath . $videoFile;
    //             $newJsonFile  = $newPath . $jsonFile;

    //             nFileSystem::rename($currentPath . $videoFile, $newVideoFile);
    //             nFileSystem::rename($currentPath . $jsonFile, $newJsonFile);

    //             Mediatag::$Console->writeln('Moved Completed file <file>' . $videoFile . ' to downloaded </file>');

    //             if (!Option::istrue('test')) {
    //                 Filesystem::prunedirs(__PLEX_DOWNLOAD__);
    //             }
    //         }
    //     }
    // }

    public function downloadableIds($buffer, $line_id)
    {
        $buffer     = MediatagExec::cleanBuffer($buffer);

        $outputText = '';

        if (str_contains($buffer, 'Downloading')) {
            if (str_contains($buffer, $this->key)) {
                $outputText              = "\t" . ' <file>file ' . $this->key . ' is downloadable </file>';
                $this->updatePlaylist('watchlater', 'trimmed_list.txt');
                $this->DownloadableIds[] = $this->key;
            }
        }

        return $outputText . \PHP_EOL;
    }
}
