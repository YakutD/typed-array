<?php

use MultihandED\Tests\TypedArrays\{StringArray, BoolArray, IntArray, NestedIntArray, NestedOfNestedIntArray};

test('changeKeyCase', function () {
    $etalonValues = ['a' => 1, 'b' => 2, 'c' => 3];
    $typedArray = (new IntArray($etalonValues))->changeKeyCase(CASE_UPPER);

    expect($typedArray->plain())->toBe(array_change_key_case($etalonValues, CASE_UPPER));
    expect($typedArray->changeKeyCase(CASE_LOWER)->plain())->toBe($etalonValues);
});

test('zip', function () {
    $etalonValues = [
        ['id' => 1, 'age' => 30],
        ['id' => 2, 'age' => 40],
        ['id' => 3, 'age' => 50],
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    expect($typedArray->zip()->plainRecursive())->toBe(array_map(null, ...$etalonValues));

    $etalonValues = [
        ['id' => 1, 'age' => 30],
        ['id' => 2, 'age' => 40],
        ['id' => 3, 'age' => 50],
        'test' => [4],
        ['height' => 100],
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    expect($typedArray->zip()->plainRecursive())->toBe([array_values(
        array_map(fn($etalon) => current($etalon), $etalonValues)
    )]);

    expect((new NestedIntArray([
        new IntArray,
        new IntArray([1, 2, 3])
    ]))->zip()->plainRecursive())
        ->toBe((new NestedIntArray)->zip()->plainRecursive())
        ->toBe([]);

    expect(fn() => (new IntArray)->zip())->toThrow(TypeError::class);
});

test('column', function () {

    $etalonValues = [
        ['id' => 1, 'age' => 30],
        ['id' => 2, 'age' => 40],
        ['id' => 3, 'age' => 50],
        ['id' => 4],
        ['height' => 100],
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    expect($column = $typedArray->column('id'))->toBeInstanceOf(IntArray::class)->and($column->plainRecursive())->toBe(array_column($etalonValues, 'id'));
    expect($column = $typedArray->column('id', 'age'))->toBeInstanceOf(IntArray::class)->and($column->plainRecursive())->toBe(array_column($etalonValues, 'id', 'age'));

    expect($column = $typedArray->column(null, 'age'))->toBeInstanceOf(NestedIntArray::class)->and($column->plainRecursive())->toBe(array_column($etalonValues, null, 'age'));
    expect($column = $typedArray->column(null))->toBeInstanceOf(NestedIntArray::class)->and($column->plainRecursive())->toBe(array_column($etalonValues, null));

    expect($column = $typedArray->column('wrong'))->toBeInstanceOf(IntArray::class)->and($column->plain())->toBe([]);
    expect($column = (new NestedIntArray)->column('id'))->toBeInstanceOf(IntArray::class)->and($column->plain())->toBe([]);
    expect($column = (new NestedIntArray)->column(null))->toBeInstanceOf(NestedIntArray::class)->and($column->plain())->toBe([]);

    expect(fn() => (new IntArray(['id' => 1, 'age' => 2, 'height' => 3]))->column('id'))->toThrow(TypeError::class);
    expect(fn() => (new NestedOfNestedIntArray([
        'id' => new NestedIntArray(['id' => new IntArray, 'age' => new IntArray]),
        'age' => new NestedIntArray(['id' => new IntArray, 'age' => new IntArray]),
    ]))->column('id', 'age'))->toThrow(TypeError::class);
});

test('merge', function () {
    $etalonValues = ['a' => 1, 'b' => 2, 'c' => 3];
    $etalonAdditionalValues1 = [4,  5,  6];
    $etalonAdditionalValues2 = [7,  8,  9];

    $typedArray1 = new IntArray($etalonValues);
    $typedArray2 = new IntArray($etalonAdditionalValues1);
    $typedArray3 = new IntArray($etalonAdditionalValues2);

    $typedArray = new IntArray($etalonValues);

    expect($typedArray1->merge($typedArray2, $typedArray3)->plain())->toBe(array_merge($etalonValues, $etalonAdditionalValues1, $etalonAdditionalValues2));
    expect(fn() => $typedArray->merge(new StringArray(['wrong'])))->toThrow(TypeError::class);
});

test('mergeRecursive', function () {
    $etalonValues1 = [
        'test' => [1, 2],
        ['test1' => 3, 'test2' => 4],
        [5, 6]
    ];

    $etalonValues2 = [
        [4,  5,  6],
        [],
        'test' => [7,  'test1' => 8,  'test2' => 9],
        ['test3' => 10],
        ['test3' => 11]
    ];
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->mergeRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        'test' => array_merge($etalonValues1['test'], $etalonValues2[0]),
        array_merge($etalonValues1[0], $etalonValues2[1]),
        array_merge($etalonValues1[1], $etalonValues2['test']),
        $etalonValues2[2],
        $etalonValues2[3],
    ]); //? short length + long length
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->mergeRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        array_merge($etalonValues2[0], $etalonValues1['test']),
        array_merge($etalonValues2[1], $etalonValues1[0]),
        'test' => array_merge($etalonValues2['test'], $etalonValues1[1]),
        $etalonValues2[2],
        $etalonValues2[3],
    ]); //? long length + short length
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->mergeRecursive((new NestedIntArray()))->plainRecursive())->toBe($etalonValues1); //? non-empty + empty
    ////////////////////
    $typedArray = new NestedIntArray;
    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->mergeRecursive(...$typedArraysForMerging)->plainRecursive())->toBe($etalonValues2); //? empty + non-empty
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect((new NestedOfNestedIntArray([$typedArray]))->mergeRecursive(
            new NestedOfNestedIntArray($typedArraysForMerging),
            new NestedOfNestedIntArray([$typedArray])
        )->plainRecursive()
    )->toBe([
        $typedArray->mergeRecursive(...$typedArraysForMerging)->plainRecursive(),
        $typedArray->plainRecursive()
    ]); //? nested of nesteds case
    ////////////////////
    unset($etalonValues2[1], $etalonValues2[3]);

    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->mergeRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        'test' => array_merge($etalonValues1['test'], $etalonValues2[0]),
        array_merge($etalonValues1[0], $etalonValues2['test']),
        array_merge($etalonValues1[1], $etalonValues2[2]),
    ]); //? same length case
    ////////////////////
    expect((new NestedIntArray)->mergeRecursive(
        new NestedIntArray,
        new NestedIntArray
    )->plain())->toBe([]); //? empty array case
    ////////////////////
    expect(fn() => (new NestedIntArray)->mergeRecursive(
        new StringArray,
        new StringArray
    ))->toThrow(TypeError::class);
});

test('flat', function () {
    $etalonValues = [
        ['id' => 1, 'age' => 30],
        ['id' => 2, 'age' => 40],
        ['id' => 3, 'age' => 50],
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    $etalonResult = [];
    foreach ($etalonValues as $etalon) {
        array_push($etalonResult, ...array_values($etalon));
    }

    expect($flat = $typedArray->flat())->toBeInstanceOf(IntArray::class)->and($flat->plain())->toBe($etalonResult);

    expect($flat = (new NestedIntArray)->flat())->toBeInstanceOf(IntArray::class)->and($flat->plain())->toBe([]);
    expect(fn() => (new IntArray)->flat())->toThrow(TypeError::class);
});

test('chunk', function () {
    $etalonValues = [
        [1, 2, 3, 4, 5],
        [6, 7, 8, 9, 10]
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    foreach ([2, 3, 5] as $length) {
        expect($typedArray->chunk($length)->plainRecursive())->toBe(array_chunk($typedArray->flat()->plain(), $length));
    }

    expect((new NestedIntArray)->chunk(1)->plain())->toBe([]);
    expect(fn() => (new NestedIntArray)->chunk(0))->toThrow(ValueError::class);
    expect(fn() => (new IntArray)->chunk(0))->toThrow(TypeError::class);

});

test('map', function () {
    $etalonValues =  [1, 2, 3, 4, 5];
    $typedArray = new IntArray($etalonValues);

    $callback = function ($n) {
        return ($n * $n * $n);
    };

    expect($typedArray->map($callback)->plain())->toBe(array_map($callback, $etalonValues));
    expect(fn() => $typedArray->map(fn() => 'wrong'))->toThrow(TypeError::class);
    expect(fn() => $typedArray->map(fn($value, $wrong) => false))->toThrow(ArgumentCountError::class);
});

test('reverse', function () {
    $etalonValues =  [1, 2, 3, 4, 5];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->reverse()->plain())->toBe(array_reverse($etalonValues));
});

test('pad', function () {
    $etalonValues =  [1, 2, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->pad(4, 4)->plain())->toBe(array_pad($etalonValues, 4, 4));
    expect(fn() => $typedArray->pad(4, 'wrong'))->toThrow(TypeError::class);
});

test('filter', function () {
    $etalonValues = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5];
    $typedArray = new IntArray($etalonValues);

    $callback = function ($var) {
        return $var & 1;
    };

    expect($typedArray->filter($callback)->plain())->toBe(array_filter($etalonValues, $callback));

    $callback = function ($k) {
        return $k == 'b';
    };

    expect($typedArray->filter($callback, ARRAY_FILTER_USE_KEY)->plain())->toBe(array_filter($etalonValues, $callback, ARRAY_FILTER_USE_KEY));

    $callback = function ($v, $k) {
        return $k == 'b' || $v == 4;
    };

    expect($typedArray->filter($callback, ARRAY_FILTER_USE_BOTH)->plain())->toBe(array_filter($etalonValues, $callback, ARRAY_FILTER_USE_BOTH));

    $etalonValues = [false, true, true, false, false, true];
    $typedArray = new BoolArray($etalonValues);

    expect($typedArray->filter()->plain())->toBe(array_filter($etalonValues));
    expect(fn() => $typedArray->filter(fn($a, $b, $wrong) => false))->toThrow(ArgumentCountError::class);
});

test('values', function () {
    $etalonValues = ['a' => 1, 'b' => 2, 'c' => 3, 'd' => 4, 'e' => 5];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->values()->plain())->toBe(array_values($etalonValues));
});

test('unique', function () {
    $etalonValues = [1, 2, 2, 3, 3, 3];
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->unique()->plain())->toBe(array_unique($etalonValues));
});

test('replace', function () {
    $etalonValues = ['orange', 'banana', 'apple', 'raspberry'];
    $etalonReplacements = [0 => 'pineapple', 4 => 'cherry'];
    $etalonReplacements2 = [0 => 'grape'];

    $typedArray1 = new StringArray($etalonValues);
    $typedArray2 = new StringArray($etalonReplacements);
    $typedArray3 = new StringArray($etalonReplacements2);

    expect($typedArray1->replace($typedArray2, $typedArray3)->plain())->toBe(array_replace($etalonValues, $etalonReplacements, $etalonReplacements2));
    expect(fn() => $typedArray1->replace(new IntArray([1, 2, 3])))->toThrow(TypeError::class);
});

test('replaceRecursive', function () {
    $etalonValues1 = [
        'test' => [1, 2],
        ['test1' => 3, 'test2' => 4],
        [5, 6]
    ];

    $etalonValues2 = [
        [4,  5,  6],
        [],
        'test' => [7,  'test1' => 8,  'test2' => 9],
        ['test3' => 10],
        ['test3' => 11]
    ];
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->replaceRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        'test' => array_replace($etalonValues1['test'], $etalonValues2[0]),
        array_replace($etalonValues1[0], $etalonValues2[1]),
        array_replace($etalonValues1[1], $etalonValues2['test']),
        $etalonValues2[2],
        $etalonValues2[3],
    ]); //? short length + long length
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->replaceRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        array_replace($etalonValues2[0], $etalonValues1['test']),
        array_replace($etalonValues2[1], $etalonValues1[0]),
        'test' => array_replace($etalonValues2['test'], $etalonValues1[1]),
        $etalonValues2[2],
        $etalonValues2[3],
    ]); //? long length + short length
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->replaceRecursive((new NestedIntArray()))->plainRecursive())->toBe($etalonValues1); //? non-empty + empty
    ////////////////////
    $typedArray = new NestedIntArray;
    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->replaceRecursive(...$typedArraysForMerging)->plainRecursive())->toBe($etalonValues2); //? empty + non-empty
    ////////////////////
    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect((new NestedOfNestedIntArray([$typedArray]))->replaceRecursive(
            new NestedOfNestedIntArray($typedArraysForMerging),
            new NestedOfNestedIntArray([$typedArray])
        )->plainRecursive()
    )->toBe([
        $typedArray->replaceRecursive(...$typedArraysForMerging)->plainRecursive(),
        $typedArray->plainRecursive()
    ]); //? nested of nesteds case
    ////////////////////
    unset($etalonValues2[1], $etalonValues2[3]);

    $typedArray = new NestedIntArray;
    foreach ($etalonValues1 as $key => $etalonValues) {
        $typedArray->set(new IntArray($etalonValues), $key);
    }

    $typedArraysForMerging = [];
    foreach ($etalonValues2 as $key => $etalonValues) {
        $typedArraysForMerging[] = (new NestedIntArray())->set(new IntArray($etalonValues), $key);
    }

    expect($typedArray->replaceRecursive(...$typedArraysForMerging)->plainRecursive())->toBe([
        'test' => array_replace($etalonValues1['test'], $etalonValues2[0]),
        array_replace($etalonValues1[0], $etalonValues2['test']),
        array_replace($etalonValues1[1], $etalonValues2[2]),
    ]); //? same length case
    ////////////////////
    expect((new NestedIntArray)->replaceRecursive(
        new NestedIntArray,
        new NestedIntArray
    )->plain())->toBe([]); //? empty array case
    ////////////////////
    expect(fn() => (new NestedIntArray)->replaceRecursive(
        new StringArray,
        new StringArray
    ))->toThrow(TypeError::class);
});

test('slice', function () {
    $etalonValues = ['a' => 'apple', 'b' => 'banana', '42' => 'pear', 'd' => 'orange'];
    $typedArray = new StringArray($etalonValues);

    expect($typedArray->slice(2)->plain())->toBe(array_slice($etalonValues, 2));
    expect($typedArray->slice(-2, 1)->plain())->toBe(array_slice($etalonValues, -2, 1));
    expect($typedArray->slice(0, 3, true)->plain())->toBe(array_slice($etalonValues, 0, 3, true));
});

test('fill', function () {
    $etalonValue = 'avocado';

    expect(StringArray::fill(1, 2, $etalonValue)->plain())->toBe(array_fill(1, 2, $etalonValue));
    expect(fn() => IntArray::fill(1, 2, $etalonValue))->toThrow(TypeError::class);
    expect(fn() => StringArray::fill(1, -1, $etalonValue))->toThrow(ValueError::class);
});

test('fillKeys', function () {
    $etalonKeys = ['green', 'red', 'yellow'];
    $etalonValue = 'avocado';

    expect(StringArray::fillKeys($etalonKeys, $etalonValue)->plain())->toBe(array_fill_keys($etalonKeys, $etalonValue));
    expect(fn() => IntArray::fillKeys($etalonKeys, $etalonValue))->toThrow(TypeError::class);
});

test('combine', function () {
    $etalonKeys = ['green', 'red', 'yellow'];
    $etalonValues = ['avocado', 'apple', 'banana'];

    expect(StringArray::combine($etalonKeys, $etalonValues)->plain())->toBe(array_combine($etalonKeys, $etalonValues));
    expect(fn() => IntArray::combine($etalonKeys, $etalonValues))->toThrow(TypeError::class);
});

(function () {
    $callback = function ($a, $b) {
        return strtolower($a) <=> strtolower($b);
    };

    test('diff', function () {
        $etalonValues1 = ['a' => 'green', 'red', 'blue', 'red'];
        $etalonValues2 = ['b' => 'green', 'yellow', 'red'];
        $etalonValues3 = ['c' => 'pink', 'yellow', 'red', 'white'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->diff($typedArray2, $typedArray3)->plain())->toBe(array_diff($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->diff((new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
    });

    test('diffAssoc', function () {
        $etalonValues1 = ['a' => 'green', 'b' => 'brown', 'c' => 'blue', 'red'];
        $etalonValues2 = ['a' => 'green', 'b' => 'yellow', 'blue', 'red'];
        $etalonValues3 = ['b' => 'yellow', 'brown'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->diffAssoc($typedArray2, $typedArray3)->plain())->toBe(array_diff_assoc($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->diffAssoc((new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
    });

    test('diffKey', function () {
        $etalonValues1 = ['blue'  => 1, 'red'  => 2, 'green'  => 3, 'purple' => 4];
        $etalonValues2 = ['green' => 5, 'blue' => 6, 'yellow' => 7, 'cyan'   => 8];
        $etalonValues3 = ['yellow' => 9,  'red' => 8];

        $typedArray1 = new IntArray($etalonValues1);
        $typedArray2 = new IntArray($etalonValues2);
        $typedArray3 = new IntArray($etalonValues3);

        expect($typedArray1->diffKey($typedArray2, $typedArray3)->plain())->toBe(array_diff_key($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->diffKey((new StringArray(['a', 'b', 'c']))))->toThrow(TypeError::class);
    });

    test('diffUassoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'apple', 'd' => 'kiwi'];
        $etalonValues3 = ['e' => 'orange', 'b' => 'banana'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->diffUassoc($callback, $typedArray2, $typedArray3)->plain())->toBe(array_diff_uassoc($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->diffUassoc($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->diffUassoc(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('diffUkey', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'orange', 'd' => 'kiwi'];
        $etalonValues3 = ['b' => 'plum', 'e' => 'pear'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->diffUkey($callback, $typedArray2, $typedArray3)->plain())->toBe(array_diff_ukey($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->diffUkey($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->diffUkey(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('udiff', function () use ($callback) {
        $etalonValues1 = ['apple', 'banana', 'cherry'];
        $etalonValues2 = ['BANANA', 'orange'];
        $etalonValues3 = ['kiwi', 'CHERRY'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->udiff($callback, $typedArray2, $typedArray3)->plain())->toBe(array_udiff($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->udiff($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->udiff(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('udiffAssoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['a' => 'BANANA', 'd' => 'kiwi'];
        $etalonValues3 = ['e' => 'orange', 'b' => 'BANANA'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->udiffAssoc($callback, $typedArray2, $typedArray3)->plain())->toBe(array_udiff_assoc($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->udiffAssoc($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->udiffAssoc(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('udiffUassoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'APPLE', 'd' => 'orange'];
        $etalonValues3 = ['e' => 'kiwi', 'B' => 'BANANA'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->udiffUassoc($callback, $callback, $typedArray2, $typedArray3)->plain())->toBe(array_udiff_uassoc($etalonValues1, $etalonValues2, $etalonValues3, $callback, $callback));
        expect(fn() => $typedArray1->udiffUassoc($callback, $callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->udiffUassoc($callback, fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
        expect(fn() => $typedArray1->udiffUassoc(fn($a, $b, $wrong) => false, $callback, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('intersect', function () {
        $etalonValues1 = ['a' => 'green', 'red', 'blue'];
        $etalonValues2 = ['b' => 'green', 'yellow', 'red'];
        $etalonValues3 = ['c' => 'pink', 'yellow', 'red', 'white'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->intersect($typedArray2, $typedArray3)->plain())->toBe(array_intersect($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->intersect((new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
    });

    test('intersectAssoc', function () {
        $etalonValues1 = ['a' => 'green', 'b' => 'brown', 'c' => 'blue', 'red'];
        $etalonValues2 = ['a' => 'green', 'b' => 'yellow', 'blue', 'red'];
        $etalonValues3 = ['b' => 'yellow', 'brown'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->intersectAssoc($typedArray2, $typedArray3)->plain())->toBe(array_intersect_assoc($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->intersectAssoc((new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
    });

    test('intersectKey', function () {
        $etalonValues1 = ['blue'  => 1, 'red'  => 2, 'green'  => 3, 'purple' => 4];
        $etalonValues2 = ['green' => 5, 'blue' => 6, 'yellow' => 7, 'cyan'   => 8];
        $etalonValues3 = ['yellow' => 9,  'red' => 8];

        $typedArray1 = new IntArray($etalonValues1);
        $typedArray2 = new IntArray($etalonValues2);
        $typedArray3 = new IntArray($etalonValues3);

        expect($typedArray1->intersectKey($typedArray2, $typedArray3)->plain())->toBe(array_intersect_key($etalonValues1, $etalonValues2, $etalonValues3));
        expect(fn() => $typedArray1->intersectKey((new StringArray(['a', 'b', 'c']))))->toThrow(TypeError::class);
    });

    test('uintersect', function () use ($callback) {
        $etalonValues1 = ['apple', 'banana', 'cherry'];
        $etalonValues2 = ['BANANA', 'cherry', 'orange'];
        $etalonValues3 = ['banana', 'CHERRY', 'kiwi'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->uintersect($callback, $typedArray2, $typedArray3)->plain())->toBe(array_uintersect($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->uintersect($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->uintersect(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('uintersectAssoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['a' => 'APPLE', 'b' => 'banana', 'd' => 'cherry'];
        $etalonValues3 = ['a' => 'apple', 'b' => 'BANANA', 'e' => 'cherry'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->uintersectAssoc($callback, $typedArray2, $typedArray3)->plain())->toBe(array_uintersect_assoc($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->uintersectAssoc($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->uintersectAssoc(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('intersectUassoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'apple', 'B' => 'banana', 'D' => 'cherry'];
        $etalonValues3 = ['a' => 'apple', 'b' => 'banana', 'E' => 'cherry'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->intersectUassoc($callback, $typedArray2, $typedArray3)->plain())->toBe(array_intersect_uassoc($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->intersectUassoc($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->intersectUassoc(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('intersectUkey', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'orange', 'B' => 'kiwi', 'd' => 'melon'];
        $etalonValues3 = ['a' => 'plum', 'b' => 'grape', 'e' => 'pear'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->intersectUkey($callback, $typedArray2, $typedArray3)->plain())->toBe(array_intersect_ukey($etalonValues1, $etalonValues2, $etalonValues3, $callback));
        expect(fn() => $typedArray1->intersectUkey($callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->intersectUkey(fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });

    test('uintersectUassoc', function () use ($callback) {
        $etalonValues1 = ['a' => 'apple', 'b' => 'banana', 'c' => 'cherry'];
        $etalonValues2 = ['A' => 'APPLE', 'B' => 'banana', 'D' => 'cherry'];
        $etalonValues3 = ['a' => 'apple', 'B' => 'BANANA', 'E' => 'cherry'];

        $typedArray1 = new StringArray($etalonValues1);
        $typedArray2 = new StringArray($etalonValues2);
        $typedArray3 = new StringArray($etalonValues3);

        expect($typedArray1->uintersectUassoc($callback, $callback, $typedArray2, $typedArray3)->plain())->toBe(array_uintersect_uassoc($etalonValues1, $etalonValues2, $etalonValues3, $callback, $callback));
        expect(fn() => $typedArray1->uintersectUassoc($callback, $callback, (new IntArray([1, 2, 3]))))->toThrow(TypeError::class);
        expect(fn() => $typedArray1->uintersectUassoc($callback, fn($a, $b, $wrong) => false, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
        expect(fn() => $typedArray1->uintersectUassoc(fn($a, $b, $wrong) => false, $callback, $typedArray2, $typedArray3))->toThrow(ArgumentCountError::class);
    });
})();
