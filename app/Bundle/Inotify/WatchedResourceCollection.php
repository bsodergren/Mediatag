<?php

declare(strict_types=1);

namespace Mediatag\Bundle\Inotify;

use Mediatag\Bundle\TypedCollection\Collections\TypedCollection;

class WatchedResourceCollection extends TypedCollection {
  protected $type = WatchedResource::class;

  public static function createSingle(
    string $pathname,
    int $watchOnChangeFlags,
    string $customName
  ): self {
    return (new self())->push(new WatchedResource($pathname, $watchOnChangeFlags, $customName));
  }

  public static function createMultiple(
    array $paths,
    int $watchOnChangeFlags,
    string $customName
  ): self {
    $collection = new self();

    foreach ($paths as $pathname) {
      $collection->push(new WatchedResource($pathname, $watchOnChangeFlags, $customName));
    }

    return $collection;
  }
}
