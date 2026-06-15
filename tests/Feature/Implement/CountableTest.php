<?php

use MultihandED\Tests\TypedArrays\IntArray;

test('count', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);
    
    $etalonCount = count($etalonValues);
    expect(count($typedArray))->toBe($etalonCount);

    $typedArray->set(4);

    expect(count($typedArray))->toBe(++$etalonCount);
});
