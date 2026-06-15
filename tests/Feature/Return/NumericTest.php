<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray, FloatArray, NestedIntArray, NestedOfNestedIntArray};

test('push', function () {
    $etalonValues = ['a', 'b', 'c'];
    $typedArray = new StringArray($etalonValues);

    $newValues = ['d', 'e', 'f'];

    array_push($etalonValues, ...$newValues);
    $typedArray->push(...$newValues);

    expect($typedArray->plain())->toBe($etalonValues);
    expect(fn() => $typedArray->push(1, 2, 3))->toThrow(TypeError::class);

    $typedArray->fixLength();
    expect(fn() => $typedArray->push('g', 'h', 'i'))->toThrow(Exception::class);
});

test('unshift', function () {
    $etalonValues = ['j', 'k', 'l'];
    $typedArray = new StringArray($etalonValues);

    $newValues = ['m', 'n', 'o'];

    array_unshift($etalonValues, ...$newValues);
    $typedArray->unshift(...$newValues);

    expect($typedArray->plain())->toBe($etalonValues);
    expect(fn() => $typedArray->unshift(4, 5, 6))->toThrow(TypeError::class);

    $typedArray->fixLength();
    expect(fn() => $typedArray->unshift('p', 'q', 'r'))->toThrow(Exception::class);
});

test('product', function () {
    foreach (
        [
            IntArray::class => [1, 2, 3],
            FloatArray::class => ['a' => 1.2, 'b' => 2.3, 'c' => 3.4],
        ] as $class => $etalonValues
    ) {
        $typedArray = new $class($etalonValues);

        expect($typedArray->product())->toBe(array_product($etalonValues));
    }
});

test('sum', function () {
    foreach (
        [
            IntArray::class => [4, 5, 6],
            FloatArray::class => ['d' => 4.5, 'e' => 5.6, 'f' => 6.7],
        ] as $class => $etalonValues
    ) {
        $typedArray = new $class($etalonValues);
        expect($typedArray->sum())->toBe(array_sum($etalonValues));
    }
});

test('depth', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->depth())
        ->toBe((new IntArray)->depth())
        ->toBe((new NestedIntArray)->depth())
        ->toBe((new NestedOfNestedIntArray)->depth())
        ->toBe(1);

    $typedArray = new NestedIntArray([$typedArray]);
    expect($typedArray->depth())->toBe(2);

    $typedArray = new NestedOfNestedIntArray([$typedArray]);
    expect($typedArray->depth())->toBe(3);
});
