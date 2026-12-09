<?php

use Mediatag\Bundle\TypedCollection\Collections\BoolCollection;
use Mediatag\Bundle\TypedCollection\Collections\EmailCollection;
use Mediatag\Bundle\TypedCollection\Collections\FloatCollection;
use Mediatag\Bundle\TypedCollection\Collections\IntCollection;
use Mediatag\Bundle\TypedCollection\Collections\NumberCollection;
use Mediatag\Bundle\TypedCollection\Collections\StringCollection;
use Mediatag\Bundle\TypedCollection\Collections\TypedCollection;

if (! function_exists('iCollect')) {
    function iCollect($value = null): IntCollection
    {
        return new IntCollection($value);
    }
}

if (! function_exists('sCollect')) {
    function sCollect($value = null): StringCollection
    {
        return new StringCollection($value);
    }
}

if (! function_exists('bCollect')) {
    function bCollect($value = null): BoolCollection
    {
        return new BoolCollection($value);
    }
}

if (! function_exists('fCollect')) {
    function fCollect($value = null): FloatCollection
    {
        return new FloatCollection($value);
    }
}

if (! function_exists('eCollect')) {
    function eCollect($value = null): EmailCollection
    {
        return new EmailCollection($value);
    }
}

if (! function_exists('nCollect')) {
    function nCollect($value = null): NumberCollection
    {
        return new NumberCollection($value);
    }
}
