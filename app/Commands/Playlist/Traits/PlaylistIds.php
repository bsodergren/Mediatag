<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Playlist\Traits;

use Illuminate\Contracts\Container\ContextualBindingBuilder;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Executable\Youtube;
use Mediatag\Modules\Filesystem\MediaFile as File;
use Mediatag\Modules\Filesystem\MediaFile;
use Mediatag\Modules\Filesystem\MediaFilesystem as Filesystem;
use Mediatag\Modules\Filesystem\MediaFinder as Finder;
use Mediatag\Utilities\MediaArray;
use Nette\Utils\Strings;
use UTM\Utilities\Option;

use function array_key_exists;
use function array_slice;
use function count;
use function in_array;
use function is_array;

use const DIRECTORY_SEPARATOR;
use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const PHP_EOL;
use const SORT_STRING;

trait PlaylistIds
{
    public $idList = [];

    public function fixArchive($line)
    {
        if (str_contains($line, ' ')) {
            $key    = Strings::after($line, ' ');
            $double = Strings::after($key, ' ');
            if ($double !== null) {
                $first  = Strings::before($key, 'mypornhub ');
                $second = Strings::after($key, ' ');
                // utmdump([$line, $key, $double, [$first, $second]]);
                $ret[]  = 'mypornhub ' . $first;
                $ret[]  = 'mypornhub ' . $second;

                return $ret;
            }

            return $line;
        }
    }

    private function readFromArchive($file)
    {
        return Filesystem::readLines($file, [$this, 'fixArchive']);
    }

    public function removeFromArchive($id)
    {
        $content         = [];
        $archive_content = $this->readFromArchive(self::$ARCHIVE);
        if (\is_array($archive_content)) {
            foreach ($archive_content as $lineNum => $line) {
                $CurrentId = Strings::after($line, ' ');

                if (\is_array($id)) {
                    if ($pos = array_search($CurrentId, $id)) {
                        // utmdd($CurrentId, $id[$pos]);
                        continue;
                    }
                } elseif ($CurrentId == $id) {
                    // utmdd($CurrentId, $id);
                    continue;
                }

                $content[] = $line;
            }
        }
        // utmdd(count($content));
        asort($content);
        $content         = MediaArray::array_iunique($content);
        Filesystem::writeFile(self::$ARCHIVE, $content);
    }

    public function getUniqueIds($file)
    {
        $idList          = [];
        $archive_content = $this->readFromArchive($file);
        if (\is_array($archive_content)) {
            foreach ($archive_content as $lineNum => $line) {
                $idList[] = Strings::after($line, 'mypornhub ');
            }

            return MediaArray::array_iunique($idList);
        }

        return null;
    }

    public function saveUniqueIds($file, $idList)
    {
        $archive_content = $this->readFromArchive($file);
        if (\is_array($archive_content)) {
            foreach ($archive_content as $lineNum => $line) {
                $idList[] = Strings::after($line, ' ');
            }
        }

        return MediaArray::array_iunique($idList);
    }

    public function getDownloadedIds()
    {
        // utminfo(func_get_args());

        if (Option::isTrue('ignore')) {
            return [];
        }

        $this->idList = $this->getUniqueIds(self::$ARCHIVE);

        $fileidArray  = [
            0 => [self::DISABLED, 1],
            1 => [self::MODELHUB, 1],
            2 => [self::IGNORED, 0],
            3 => [self::ERRORIDS, 0],
            4 => [self::NOTFOUND, 0],
        ];

        foreach ($fileidArray as $i => $fileId) {
            $file = $fileId[0];
            if ($fileId[1] == 1) {
                $idArray = $this->getUniqueIds($file);
                if (\is_array($idArray)) {
                    $this->idList = array_merge($this->idList, $idArray);
                }
            }
        }

        $this->getpremiumIds();
        // $this->idList = array_merge($this->idList, $this->premiumIds);
        // utmdd($this->idList);
        // $this->idList = array_merge($this->idList, $this->DownloadableIds);
        // utmdd( $this->idList);

        return $this->idList;
    }

    public function getpremiumIds()
    {
        // utminfo(func_get_args());

        if (! str_contains('premium', $this->playlist)) {
            $this->premium = str_replace('.txt', '_premium.txt', $this->playlist);
            if (! file_exists($this->premium)) {
                $this->premium = self::PREMIUM_PLAYLIST;
            }

            if (file_exists($this->premium)) {
                $this->premiumIds = Filesystem::readLines($this->premium, [$this, 'getpremiumListIds']);
            }
        }
    }

    public function parseArchive($line)
    {
        $key = Strings::after($line, ' ');
        if (! \array_key_exists($key, $this->json_Array)) {
            return $line;
        }

        return false;
    }

    // public function fixArchive($line)
    // {
    //     $key    = Strings::after($line, ' ');
    //     $double = Strings::after($key, ' ');
    //     if (! is_null($double)) {
    //         $first  = Strings::before($key, 'mypornhub ');
    //         $second = Strings::after($key, ' ');
    //         //utmdump([$line, $key, $double, [$first, $second]]);
    //         $ret[] = 'mypornhub ' . $first;
    //         $ret[] = 'mypornhub ' . $second;

    //         return $ret;
    //     }

    //     return $line;
    // }
}
