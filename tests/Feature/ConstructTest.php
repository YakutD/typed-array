<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray};

test('__construct', function () {
    $typedArray = new IntArray();
    expect($typedArray->plain())->toBe([]);
    expect($typedArray->isFixedLength())->toBe(false);

    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues, true);
    expect($typedArray->plain())->toBe($etalonValues);
    expect($typedArray->isFixedLength())->toBe(true);

    expect(fn() => new IntArray(['w','r','o','n','g']))->toThrow(TypeError::class);
});







