<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray, NestedIntArray, NestedOfNestedIntArray};

test('plain', function () {
    $etalonValues = ['a', 'b', 'c'];
    $typedArray = new StringArray($etalonValues);
    expect($typedArray->plain())->toBe($etalonValues);

    $typedArray = new StringArray($etalonValues);
    $typedArray->set('A', 0);
    expect($typedArray->plain())->not->toBe($etalonValues);

    $typedArray = new StringArray($etalonValues);
    $typedArray->set('d');
    expect($typedArray->plain())->not->toBe($etalonValues);

    $typedArray = new StringArray($etalonValues);
    unset($typedArray[0]);
    expect($typedArray->plain())->not->toBe($etalonValues);

    $etalonValues = [
        [1, 2, 3],
        [4, 5, 6],
        [7, 8, 9]
    ];

    $typedArray1 = new IntArray($etalonValues[0]);
    $typedArray2 = new IntArray($etalonValues[1]);
    $typedArray3 = new IntArray($etalonValues[2]);

    $etalonArgs = ['test' => $typedArray1, $typedArray2, $typedArray3];

    $nestedTypedArray = new NestedIntArray($etalonArgs);
    expect($nestedTypedArray->plain())->toBe($etalonArgs);
});

test('plainRecursive', function () {
    $etalonValues = [
        'test' => [1, 2, 3],
        [4, 5, 6],
        [7, 8, 9]
    ];

    $intTypedArrays = [];
    foreach ($etalonValues as $key => $etalon) {
        $intTypedArrays[$key] = new IntArray($etalon);
    }
    $typedArray = new NestedIntArray($intTypedArrays);
    $nestedOfNestedTypedArray = new NestedOfNestedIntArray([$typedArray]);
    
    expect($typedArray->plainRecursive())
        ->toBe($typedArray->plainRecursive(2))
        ->toBe($typedArray->plainRecursive(100))
        ->toBe($etalonValues);

    expect($typedArray->plainRecursive(-100))
        ->toBe($typedArray->plainRecursive(1))
        ->toBe($intTypedArrays);

    expect($nestedOfNestedTypedArray->plainRecursive(1))->toBe([$typedArray]);
    expect($nestedOfNestedTypedArray->plainRecursive(2))->toBe([$typedArray->plainRecursive(1)]);

    expect($nestedOfNestedTypedArray->plainRecursive())
        ->toBe($nestedOfNestedTypedArray->plainRecursive(3))
        ->toBe([$typedArray->plainRecursive()]);

    $typedArray = new NestedIntArray;
    $nestedOfNestedTypedArray = new NestedOfNestedIntArray([$typedArray]);
    expect($nestedOfNestedTypedArray->plainRecursive())->toBe($nestedOfNestedTypedArray->plainRecursive(2))->toBe([$typedArray->plainRecursive()]);

    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);
    expect($typedArray->plainRecursive())
        ->toBe($typedArray->plainRecursive(1))
        ->toBe($typedArray->plainRecursive(100))
        ->toBe($typedArray->plainRecursive(-100))
        ->toBe($etalonValues);

    expect((new IntArray)->plainRecursive())
        ->toBe((new NestedIntArray)->plainRecursive())
        ->toBe((new NestedOfNestedIntArray)->plainRecursive())
        ->toBe([]);
});

test('countValues', function () {
    $etalonValues = [1, 2, 2, 3, 3, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->countValues())->toBe(array_count_values($etalonValues));
});

test('flip', function () {
    $etalonValues = ['a' => 1, 'b' => 2, 'c' => 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->flip())->toBe(array_flip($etalonValues));
});

test('keys', function () {
    $etalonValues = ['needle', 'wrong', 'needle'];
    $typedArray = new StringArray($etalonValues);

    expect($typedArray->keys('needle'))->toBe([$typedArray->keyFirst(), $typedArray->keyLast()]);
});
