<?php

declare(strict_types=1);

namespace Mediatag\Bundle\Inotify;

use Generator;
use InvalidArgumentException;
use Mediatag\Bundle\Inotify\InotifyProxyInterface;
use Mediatag\Bundle\Inotify\WatchedResource;

class InotifyProxy implements InotifyProxyInterface {
  private $inotify;
  /**
   * @var WatchedResource[]
   */
  private array $watchedResources;

  public function __construct() {
    $this->inotify = inotify_init();
  }

  /**
   * @return Generator|InotifyEvent[]
   */
  public function read(): Generator {
    $events = inotify_read($this->inotify);
    if (false !== $events) {
      foreach ($events as $event) {
        $eventObj = new InotifyEvent(
          $event['wd'],
          InotifyEventCodeEnum::createFromMask($event['mask']),
          $event['cookie'],
          $event['name'],
          $this->watchedResources[$event['wd']],
          time()
        );
    utmdump($event);

        // if file is removed we need clean watchedResources
        if ($eventObj->getInotifyEventCode() === InotifyEventCodeEnum::ON_IGNORED()->getValue()) {
          unset($this->watchedResources[$eventObj->getId()]);
        }

        yield $eventObj;
      }
    }
    unset($events);
  }

  public function addWatch(WatchedResource $watchedResource): void {
    if (!is_readable($watchedResource->getPathname())) {
      throw new InvalidArgumentException('Resource not exists: "' . $watchedResource->getPathname() . '""');
    }

    $id = inotify_add_watch(
      $this->inotify,
      $watchedResource->getPathname(),
      $watchedResource->getWatchOnChangeFlags()
    );

    $this->watchedResources[$id] = $watchedResource;
  }

  public function closeWatchers(): void {
    foreach ($this->watchedResources as $id => $resource) {
      inotify_rm_watch($this->inotify, $id);
    }
  }

  public function havePendingEvents(): bool {
    return inotify_queue_len($this->inotify) > 1;
  }

  public function __destruct() {
    if (is_resource($this->inotify)) {
      fclose($this->inotify);
    }
  }
}
