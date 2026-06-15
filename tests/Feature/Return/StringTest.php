<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray, FloatArray, BoolArray, NestedIntArray};

test('getType', function () {
    foreach([
        StringArray::class => 'a',
        IntArray::class => 1,
        FloatArray::class => 0.5,
        BoolArray::class => true,
        NestedIntArray::class => new IntArray,
    ] as $class => $value){
        expect($class::getType())->toBe(get_debug_type($value));
    }
});