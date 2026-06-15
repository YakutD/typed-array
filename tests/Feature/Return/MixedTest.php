<?php

use MultihandED\Tests\TypedArrays\{StringArray, IntArray};

test('find', function () {

    $etalonValues = [
        'a' => 'dog',
        'b' => 'cat',
        'c' => 'cow',
        ($etalonKey = 'd') => 'duck',
        ($etalonKey2 = 'e') => 'goose',
        'f' => 'elephant'
    ];

    $typedArray = new StringArray($etalonValues);

    $callback =  function (string $value) {
        return strlen($value) > 3;
    };

    expect($typedArray->find($callback))->toBe($etalonValues[$etalonKey]);
    expect($typedArray->find($callback, true))->toBe($etalonKey);


    $callback =  function (string $value, mixed $key) use ($etalonKey) {
        return strlen($value) > 3 && $key != $etalonKey;
    };

    expect($typedArray->find($callback))->toBe($etalonValues[$etalonKey2]);
    expect($typedArray->find($callback, true))->toBe($etalonKey2);

    expect(fn() => $typedArray->find(fn($value, $key, $wrong) => true))->toThrow(\ArgumentCountError::class);
});

test('first', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->first())->toBe(1);
});

test('last', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->last())->toBe(3);
});

test('keyFirst', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->keyFirst())->toBe(0);

    $etalonKey = 'zero';
    $typedArray = new IntArray([$etalonKey => 0, ...$etalonValues]);
    expect($typedArray->keyFirst())->toBe($etalonKey);

    expect((new IntArray)->keyFirst())->toBe(null);
});

test('keyLast', function () {
    $etalonValues = [1, 2, 3];


    $typedArray = new IntArray($etalonValues);
    expect($typedArray->keyLast())->toBe(2);

    $etalonKey = 'four';
    $typedArray[$etalonKey] = 4;
    expect($typedArray->keyLast())->toBe($etalonKey);

    expect((new IntArray)->keyLast())->toBe(null);
});

test('rand', function () {
    $etalonValues = [1, 2, 'three' => 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->keyExists($typedArray->rand()))->toBe(true);

    expect($typedArray->rand(2))->toBeArray()->toHaveCount(2)->each(fn($expectation) => $typedArray->keyExists($expectation->value));
    expect(fn() => $typedArray->rand(-1))->toThrow(ValueError::class);
    expect(fn() => (new IntArray())->rand(100))->toThrow(ValueError::class);
});

test('search', function () {
    $etalonValues = [1, 2, 'three' => 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->search(1))->toBe(0);
    expect($typedArray->search(3))->toBe('three');
    expect($typedArray->search(100500))->toBe(false);

    expect(fn() => $typedArray->search('wrong type'))->toThrow(TypeError::class);
});

test('pop', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->pop())->toBe(array_pop($etalonValues));
    expect($typedArray->plain())->toBe($etalonValues);

    $typedArray->fixLength();
    expect(fn() => $typedArray->pop())->toThrow(Exception::class);
});

test('shift', function () {
    $etalonValues = [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->shift())->toBe(array_shift($etalonValues));
    expect($typedArray->plain())->toBe($etalonValues);

    $typedArray->fixLength();
    expect(fn() => $typedArray->shift())->toThrow(Exception::class);
});

test('reduce', function () {
    $etalonValues = [1, 2, 3, 4, 5];
    $typedArray = new IntArray($etalonValues);

    $callback = function ($carry, $item) {
        $carry += $item;
        return $carry;
    };

    expect($typedArray->reduce($callback))->toBe(array_reduce($etalonValues, $callback));
    expect($typedArray->reduce($callback, 10))->toBe(array_reduce($etalonValues, $callback, 10));

    expect(fn() => $typedArray->reduce(fn($carry, $item, $wrong) => false, 10))->toThrow(\ArgumentCountError::class);
});
