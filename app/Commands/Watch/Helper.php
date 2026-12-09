<?php

/**
 * Command like Metatag writer for video files.
 */

namespace Mediatag\Commands\Watch;

use Amp\File\File;
use Mediatag\Bundle\Watcher\Configuration;
use Mediatag\Bundle\Watcher\Event\Event;
use Mediatag\Bundle\Watcher\Event\EventType;
use Mediatag\Bundle\Watcher\Watcher;
use Mediatag\Core\Mediatag;
use Mediatag\Modules\Display\Display;
use Mediatag\Modules\Display\MediaIndicator;
use Nette\Utils\Callback;
use Revolt\EventLoop;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableCell;
use Symfony\Component\Console\Helper\TableCellStyle;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process as SymfonyProcess;
use Mediatag\Bundle\Inotify\InotifyConsumerFactory;
use Mediatag\Bundle\Inotify\InotifyEvent;
use Mediatag\Bundle\Inotify\InotifyEventCodeEnum;
use Mediatag\Bundle\Inotify\WatchedResourceCollection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

use function Amp\File\getSize;
use function array_map;
use function array_slice;
use function array_unique;
use function dirname;
use function memory_get_peak_usage;

use const SIGINT;

trait Helper
{
    public $changes = [];

    public function getStyleType($action)
    {
        switch (strtolower($action)) {
            case 'deleted':
                $style = '<error>';
                break;
            case 'moved':
            case 'created':
                $style = '<comment>';
                break;
            default:
                $style = '<info>';
                break;
        }

        return $style;
    }

    public function processEvent($filepath, $action)
    {
        if (! \is_array($filepath)) {
            $filepath[] = $filepath;
        }

        $style = $this->getStyleType($action);

        $message = $style . $action . ' file ' . implode(\PHP_EOL, $filepath) . '</>';
        Mediatag::$output->writeln($message);
    }

    public function addEvent($node, $type)
    {

        $this->changes[$type][$node->id] = $node->path;
        // Mediatag::$output->writeln('<comment>Added new Event changes:' . $node->id . '</>');
        // echo $node->path . \PHP_EOL;

    }

    public function watch()
    {

        (new InotifyConsumerFactory())
            ->registerSubscriber(
                new class implements EventSubscriberInterface {
                    public static function getSubscribedEvents(): array
                    {
                        return [InotifyEvent::class => 'onInotifyEvent'];
                    }

                    public function onInotifyEvent(InotifyEvent $event): void
                    {
                        $eventinfo = $event->toArray();
                        // utmdump($eventinfo);
                        $filename = $eventinfo['pathWithFile'];
                        // if (! is_dir($filename)) {
                            echo $filename . \PHP_EOL;// . '-----------' . \PHP_EOL;
                        // }
                    }
                },
            )->consume(
                WatchedResourceCollection::createSingle(
                    \__CURRENT_DIRECTORY__,
                    // sys_get_temp_dir() . '/test.log',
                    // InotifyEventCodeEnum::ON_CLOSE()->getValue(),// | InotifyEventCodeEnum::ON_DELETE()->getValue(),
                    InotifyEventCodeEnum::ON_ALL_EVENTS()->getValue(),
                    'test',
                ),
            );

    }

    public function _watch()
    {

        $this->watcher = Watcher::create($this->configuration);

        $this->watcher->register(EventType::Created, function (Event $event): void {

            $node = $event->newIndex->nodes[$event->id];
            $type = 'Created';
            $this->addEvent($node, $type);
            $this->processEvent([$node->path], $type);

            // echo "created: {$node->path} \n";
        });

        $this->watcher->register(EventType::Modified, function (Event $event): void {
            $node = $event->newIndex->nodes[$event->id];
            $type = 'Modified';
            $this->addEvent($node, $type);
            $this->processEvent([$node->path], $type);

            // echo "Modified: {$node->path} \n";
        });

        $this->watcher->register(EventType::Accessed, function (Event $event): void {
            $node = $event->newIndex->nodes[$event->id];
            $type = 'Accessed';
            $this->addEvent($node, $type);
            $this->processEvent([$node->path], $type);
            // echo "Accessed: {$node->path}\n";
        });

        $this->watcher->register(EventType::Changed, function (Event $event): void {
            $node = $event->newIndex->nodes[$event->id];
            $type = 'Changed';
            $this->addEvent($node, $type);
            $this->processEvent([$node->path], $type);
            // $size = getSize($node->path);
            // echo "Changed: {$size} {$node->path}\n";
        });

        $this->watcher->register(EventType::Moved, function (Event $event): void {
            $oldNode = $event->oldIndex->nodes[$event->id];
            $newNode = $event->newIndex->nodes[$event->id];
            $this->processEvent([$oldNode->path, $newNode->path], 'Moved');
            $this->changes['Moved'][$newNode->id] = $newNode->path;
            // echo "Moved: {$oldNode->path} -> {$newNode->path}\n";
        });

        $this->watcher->register(EventType::Deleted, function (Event $event): void {

            $node = $event->oldIndex->nodes[$event->id];
            $type = 'Deleted';
            $this->addEvent($node, $type);
            $this->processEvent([$node->path], $type);
            // echo "Deleted: {$node->path}\n";
        });

        $this->watcher->enable();
        $this->watcher->reference();

        echo "Started watching...\n";

        EventLoop::unreference(EventLoop::repeat($this->configuration->pollInterval * 4, function (): void {

            $peakMemory = \memory_get_peak_usage(true) / 1024 / 1024;
            echo "Watching... (Peak memory: {$peakMemory} MB)\n";
            if (\count($this->changes) > 0) {
                Mediatag::$output->writeln('There was changes');
                $this->displayChangesTable();
                $this->performUpdates();
                //   utmdd('end');
            }

            // $this->changes = [];
        }));

        EventLoop::onSignal(\SIGINT, function (string $callbackId): void {
            EventLoop::cancel($callbackId);

            echo "Stopping...\n";

            $this->watcher->disable();
            $this->watcher->unreference();
        });

        EventLoop::run();

        echo "Stopped watching...\n";



    }

    public function displayChangesTable()
    {
        $table = new Table(Mediatag::$output);
        $table->setStyle('box');
        $table->setRow(1, ['type', 'file']);
        $table->addrow(new TableSeparator());
        $idx         = 2;
        $rows = [];
        foreach ($this->changes as $tag => $row) {
            foreach ($row as $itemId => $videoFile) {
                $style = $this->getStyleType($tag);
                $cellStyle =  new TableCellStyle(['cellFormat' => $style . '%s</>']);
                $ColA = new TableCell($tag, ['style' => $cellStyle]);
                $ColB = new TableCell($videoFile, ['style' => $cellStyle]);
                $rows[] = [$ColA, $ColB];
            }
        }
        $table->setRows($rows);
        $table->setColumnWidth(0, 12);
        $table->setColumnWidth(1, 50);
        // $table->render();

    }

    public function performUpdates()
    {
        // utmdump($this->changes);
        foreach ($this->changes as $type => $row) {
            foreach ($row as $itemId => $videoFile) {
                if ($type == 'Deleted') {
                    unset($this->changes[$type][$itemId]);
                    if (\count($this->changes[$type]) == 0) {
                        unset($this->changes[$type]);
                    }
                }
                if ($type == 'Changed') {
                    $handle = fopen($videoFile, 'w+');
                    if (flock($handle, \LOCK_EX | \LOCK_NB)) {
                        echo "File is not in use.\n";
                    } else {
                        echo "File is currently in use.\n";
                    }
                    fclose($handle);
                }
            }
        }

        // utmdd($this->changes);

    }
}
