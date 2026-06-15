<?php

use MultihandED\Tests\TypedArrays\IntArray;

test('prev/end', function () {
    $etalonValues = ['one' => 1, 2, 'three' => 3, 4, 'five' => 5];
    $typedArray = new IntArray($etalonValues);

    $typedArray->end();
    expect($typedArray->current())->toBe(end($etalonValues));

    $typedArray->prev();
    expect($typedArray->current())->toBe(prev($etalonValues));

    $typedArray = new IntArray([1]);
    $typedArray->prev();
    expect($typedArray->current())->toBe(false);

    $typedArray->end();
    expect($typedArray->current())->toBe($typedArray->first());

    $typedArray = new IntArray;
    $typedArray->prev();
    expect($typedArray->current())->toBe(false);
    $typedArray->end();
    expect($typedArray->current())->toBe(false);
});
