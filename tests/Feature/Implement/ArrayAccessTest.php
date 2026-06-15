<?php

use MultihandED\Tests\TypedArrays\IntArray;

(function () {
    $typedArray = new IntArray([1, 2, 3]);

    $etalonKey = 3;
    $etalonValue = 4;

    test('get/set', function () use ($typedArray, $etalonKey, $etalonValue) {
        $typedArray[$etalonKey] = $etalonValue;
        expect($typedArray[$etalonKey])->toBe($etalonValue);

        $typedArray[] = ++$etalonValue;
        expect($typedArray[++$etalonKey])->toBe($etalonValue);
    });

    test('exists/unset', function () use ($typedArray, $etalonKey) {
        expect(isset($typedArray[$etalonKey]))->toBe(true);
        unset($typedArray[$etalonKey]);
        expect(isset($typedArray[$etalonKey]))->toBe($typedArray->keyExists($etalonKey))->toBe(false);
    });
})();
