<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray, NestedIntArray, NestedOfNestedIntArray};

test('isFixedLength', function () {
    $typedArray = new IntArray;

    expect($typedArray->isFixedLength())->toBe(false);
    expect($typedArray->fixLength()->isFixedLength())->toBe(true);
});

test('all', function () {
    $etalonValues = [
        'a' => 'dog',
        'b' => 'cat',
        'c' => 'chiken',
    ];
    $typedArray = new StringArray($etalonValues);

    expect($typedArray->all(fn(string $value) => strlen($value) < 10))->toBe(true);
    expect($typedArray->all(fn(string $value) => strlen($value) < 3))->toBe(false);
    expect($typedArray->all(fn(string $value, $key) => is_string($key)))->toBe(true);

    expect(fn() => $typedArray->all(fn($value, $key, $wrong) => false))->toThrow(\ArgumentCountError::class);
});

test('any', function () {
    $etalonValues = [
        'd' => 'duck',
        'e' => 'goose',
        'f' => 'elephant'
    ];
    $typedArray = new StringArray($etalonValues);

    expect($typedArray->any(fn(string $value) => strlen($value) > 5))->toBe(true);
    expect($typedArray->any(fn(string $value) => strlen($value) < 3))->toBe(false);
    expect($typedArray->any(fn(string $value, $key) => !is_string($key)))->toBe(false);

    expect(fn() => $typedArray->all(fn($value, $key, $wrong) => false))->toThrow(\ArgumentCountError::class);
});

test('isList', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->isList())->toBe(true);

    $typedArray->set(4, 'four');
    expect($typedArray->isList())->toBe(false);

    expect((new StringArray)->isList())->toBe(true);
});

test('inArray', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->inArray(1))->toBe(true);
    expect($typedArray->inArray(100500))->toBe(false);
});

test('keyExists', function () {
    $etalonValues = [1, 2, 'three' => 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->keyExists(1))->toBe(true);
    expect($typedArray->keyExists('three'))->toBe(true);
    expect($typedArray->keyExists('wrong'))->toBe(false);
});

test('isNestedArray', function () {
    expect(IntArray::isNestedArray())->toBe(false);
    expect(NestedIntArray::isNestedArray())->toBe(true);
    expect(NestedOfNestedIntArray::isNestedArray())->toBe(true);
});

test('canDeepen', function () {
    expect((new IntArray([1, 2, 3]))->canDeepen())
        ->toBe((new IntArray)->canDeepen())
        ->toBe((new NestedIntArray)->canDeepen())
        ->toBe((new NestedOfNestedIntArray)->canDeepen())->toBe(false);

    expect((new NestedOfNestedIntArray([new NestedIntArray]))->canDeepen())
        ->toBe((new NestedIntArray([new IntArray]))->canDeepen())
        ->toBe(true);
});
