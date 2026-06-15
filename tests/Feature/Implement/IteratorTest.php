<?php

use MultihandED\Tests\TypedArrays\IntArray;

test('rewind/current/key/next/valid', function () {
    $etalonValues = ['one' => 1, 2, 'three' => 3, 4, 'five' => 5];
    $typedArray = new IntArray($etalonValues);

    $counter = 0;

    foreach ($typedArray as $key => $value) {
        expect($key)->toBe(key($etalonValues));
        expect($value)->toBe(current($etalonValues));

        next($etalonValues);

        $counter++;
    }

    expect($counter)->toBe($typedArray->count());
    expect($typedArray->valid())->toBe(false);

    $typedArray->rewind();
    reset($etalonValues);
    expect($typedArray->current())->toBe(current($etalonValues));
});
