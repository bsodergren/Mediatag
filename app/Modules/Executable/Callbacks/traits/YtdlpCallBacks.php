<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Modules\Executable\Callbacks\traits;

use Mediatag\Core\Mediatag;
use Mediatag\Modules\Executable\Helper\VideoDownloader;
use Mediatag\Modules\Executable\MediatagExec;
use Mediatag\Modules\Filesystem\MediaFile;

use function array_key_exists;

use const PHP_EOL;

trait YtdlpCallBacks
{
    use CallbackCommon;
    use DownloadStrings;

    public function watchlistCallback($type, $buffer)
    {
        $buffer = MediatagExec::cleanBuffer($buffer);
        // VideoDownloader::LogBuffer('' . $type . '', $buffer, 'playlist.log');
        // MediaFile::file_append_file(__LOGFILE_DIR__ . '/playlist_download.log', $buffer . PHP_EOL);

        // return $buffer . PHP_EOL;
        if (!str_contains($buffer, '[')) {
            $output = trim($buffer);
            $this->Console->writeln('Savng Video ' . $output . ' To Playlist ');
            // // if (preg_match('/(ERROR|\[.*\]):?\s+([a-z0-9]+):?\s?+(.*)?/', $buffer, $matches)) {
            // //     if (\array_key_exists(2, $matches)) {
            // //         if ('' != $matches[2]) {
            // //             $outputText                   = '  <id> '.$matches[2].' cancelled </id>';
            // //             $this->Console->writeln($outputText);

            // //         }
            // //     }
            // // }
        } else {
            // $this->key = $buffer;
            //     $this->updatePlaylist($this->pltype);
        }
        // $this->Console->writeln($this->key);
    }

    public function downloadJsonCallback($type, $buffer)
    {
        // $buffer = MediatagExec::cleanBuffer($buffer);
        // MediaFile::file_append_file(__LOGFILE_DIR__ . '/metadata/' . $this->video_key . '.log', $buffer . PHP_EOL);
        // $outputText = '';
        // $line_id    = \PHP_EOL . '<id>' . $this->num_of_lines . '</id>';
        if (preg_match('/(ERROR|\[.*\]):?\s+([a-z0-9]+):\s+(.*)/', $buffer, $matches)) {
            if (array_key_exists(2, $matches)) {
                if ('' != $matches[2]) {
                    $this->key = $matches[2];
                }
            }
        }
        // MediaFile::file_append_file(__LOGFILE_DIR__ . '/buffer/json_' . $this->key . '.log', $buffer . PHP_EOL);
        // utmdump($buffer);
        switch ($buffer) {
            case str_contains($buffer, 'ERROR:'):
                $this->yt_json_string  = null;
                $this->yt_error_string = $buffer;

                // return $this->error($buffer,$this->num_of_lines,$matches[3]);
                return null;
                break;

            case str_contains($buffer, '[info]'):
                if (str_contains($buffer, 'as JSON')) {
                    if (preg_match('/.*metadata as JSON to:(.*\.json)/', $buffer, $output_array)) {
                        $this->yt_json_string = $output_array[1];
                    }
                    // Mediatag::$Console->writeln($buffer);
                }
                break;
            case str_contains($buffer, 'Upgrade now'):
                $this->yt_error_string = $buffer;

                break;
        }
    }
}
