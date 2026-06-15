<?php

namespace MultihandED\Tests\TypedArrays;

use MultihandED\TypedArray\TypedArray;

class StringArray extends TypedArray
{
    public static function getType(): string
    {
        return 'string';
    }
}

class IntArray extends TypedArray
{
    public static function getType(): string
    {
        return 'int';
    }
}

class NestedIntArray extends TypedArray
{
    public static function getType(): string
    {
        return IntArray::class;
    }
}

class NestedOfNestedIntArray extends TypedArray
{
    public static function getType(): string
    {
        return NestedIntArray::class;
    }
}

class FloatArray extends TypedArray
{
    public static function getType(): string
    {
        return 'float';
    }
}

class BoolArray extends TypedArray
{
    public static function getType(): string
    {
        return 'bool';
    }
}
