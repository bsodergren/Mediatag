<?php

namespace Mediatag\Bundle\TypedCollection\Collections;

use Mediatag\Bundle\TypedCollection\Example\User;

class UserCollection extends TypedCollection
{
    protected $type = User::class;
}
