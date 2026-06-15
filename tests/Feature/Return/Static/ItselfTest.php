<?php

use MultihandED\Tests\TypedArrays\{NestedIntArray, StringArray, IntArray, BoolArray};

test('set', function () {
    $etalonValue = 1;
    $typedArray = new IntArray();

    $typedArray->set($etalonValue);
    expect($typedArray[0])->toBe($etalonValue);

    $typedArray->set(++$etalonValue, 0);
    expect($typedArray[0])->toBe($etalonValue);

    expect(fn() => $typedArray->set('wrong type'))->toThrow(TypeError::class);
    expect(fn() => $typedArray->fixLength()->set(100))->toThrow(Exception::class);
});

test('fixLength', function () {
    $typedArray = new IntArray();
    expect($typedArray->isFixedLength())->toBe(false);

    $typedArray->fixLength();
    expect($typedArray->isFixedLength())->toBe(true);
});

test('walk', function () {
    $etalonValues = ['a' => 'orange', 'b' => 'banana', 'c' => 'apple', 'd' => 'lemon'];
    $typedArray = new StringArray($etalonValues);

    $callback = function (&$value, $key) {
        $value = "$key => $value";
    };

    array_walk($etalonValues, $callback);
    expect($typedArray->walk($callback)->plain())->toBe($etalonValues);

    $callback = function (&$value, $key, $prefix) {
        $value = "$prefix: $value";
    };

    array_walk($etalonValues, $callback, 'fruit');
    expect($typedArray->walk($callback, 'fruit')->plain())->toBe($etalonValues);

    $callback = function (&$value) {
        $value = 1;
    };

    expect(fn() => $typedArray->walk($callback)->plain())->toThrow(TypeError::class);
    expect(fn() => $typedArray->walk(fn(&$value, $key, $prefix, $wrong) => false)->plain())->toThrow(ArgumentCountError::class);
});

test('walkRecursive', function () {
    $etalonValues = [
        [1, 2],
        [3, 4],
        [5, 6]
    ];

    $typedArray = new NestedIntArray;

    foreach ($etalonValues as $etalon) {
        $typedArray->set(new IntArray($etalon));
    }

    $callback = function (&$value, $key, $multiplier = 2) {
        $value *= ($multiplier + $key);
    };

    array_walk_recursive($etalonValues, $callback);;
    expect($typedArray->walkRecursive($callback)->plainRecursive())->toBe($etalonValues);

    array_walk_recursive($etalonValues, $callback, 3);
    expect($typedArray->walkRecursive($callback, 3)->plainRecursive())->toBe($etalonValues);

    $callback = function (&$value) {
        $value = 'wrong';
    };

    expect(fn() => $typedArray->walkRecursive($callback))->toThrow(TypeError::class);
    expect(fn() => $typedArray->walkRecursive(fn(&$value, $key, $prefix, $wrong) => false)->plain())->toThrow(ArgumentCountError::class);
});

test('shuffle', function () {
    $etalonValues = range(1, 100);
    $typedArray = new IntArray($etalonValues);

    expect($typedArray->shuffle()->plain())->not->toBe($etalonValues)->each(fn($expectation) => in_array($expectation->value, $etalonValues));
});

(function () {
    foreach (['arsort', 'asort', 'krsort', 'ksort', 'rsort', 'sort'] as $sortingMethod) {
        test($sortingMethod, function () use ($sortingMethod) {
            $defaultLocale = setlocale(LC_COLLATE, 0);

            $flags = [
                SORT_REGULAR => [2, 8,  5],
                SORT_NUMERIC => ['10', '2', '20'],
                SORT_STRING => [2, 12, 5],
                SORT_NATURAL => ['img1.png', 'img12.png', 'img2.png'],
                SORT_FLAG_CASE | SORT_STRING => ['apple', 'Banana', 'cherry', 'Apricot'],
                SORT_FLAG_CASE | SORT_NATURAL => ['doc10.txt', 'Doc2.txt', 'doc2.txt', 'Doc1.txt'],
                SORT_LOCALE_STRING => ['яблоко', 'ёж', 'арбуз'],
            ];

            foreach ($flags as $flag => $etalonValues) {
                $class = match ($flag) {
                    SORT_REGULAR, SORT_STRING => IntArray::class,
                    SORT_NUMERIC,
                    SORT_NATURAL,
                    SORT_FLAG_CASE | SORT_STRING,
                    SORT_FLAG_CASE | SORT_NATURAL => StringArray::class,
                    SORT_LOCALE_STRING => (function () {
                        setlocale(LC_COLLATE, 'ru_RU.UTF-8', 'rus_RUS.UTF-8', 'Russian');
                        return StringArray::class;
                    })()
                };

                $typedArray = new $class($etalonValues);

                $sortingMethod($etalonValues, $flag);
                $typedArray->$sortingMethod($flag);

                expect($typedArray->plain())->toBe($etalonValues);
            }

            setlocale(LC_COLLATE, $defaultLocale);
        });
    }
})();

test('multisort', function () {
    $etalonValuesInts = [10, 11, 100, 100, 1];
    $etalonValuesStrings = ['1',  '2', '4',  '3', '1'];
    $etalonValuesBools = [true, false, true, false, true];

    $typedArrayInt = new IntArray($etalonValuesInts);
    $typedArrayStr = new StringArray($etalonValuesStrings);
    $typedArrayBool = new BoolArray($etalonValuesBools);

    array_multisort($etalonValuesInts, SORT_ASC, SORT_STRING, $etalonValuesStrings, SORT_NUMERIC, SORT_DESC, $etalonValuesBools);
    $typedArrayInt->multisort(SORT_ASC, SORT_STRING, $typedArrayStr, SORT_NUMERIC, SORT_DESC, $typedArrayBool);

    expect($typedArrayInt->plain())->toBe($etalonValuesInts);
    expect($typedArrayStr->plain())->toBe($etalonValuesStrings);
    expect($typedArrayBool->plain())->toBe($etalonValuesBools);
});

(function () {
    foreach (['natsort', 'natcasesort'] as $sortingMethod) {
        test($sortingMethod, function () use ($sortingMethod) {
            $etalonValues = ['IMG0.png', 'img12.png', 'img10.png', 'img2.png', 'img1.png', 'IMG3.png'];
            $typedArray = new StringArray($etalonValues);

            $sortingMethod($etalonValues);
            $typedArray->$sortingMethod();

            expect($typedArray->plain())->toBe($etalonValues);
        });
    }
})();

(function () {
    foreach (['uasort', 'usort'] as $sortingMethod) {
        test($sortingMethod, function () use ($sortingMethod) {
            $callback = function ($a, $b) {
                if ($a == $b) {
                    return 0;
                }
                return ($a < $b) ? -1 : 1;
            };

            $etalonValues = ['a' => 4, 'b' => 8, 'c' => -1, 'd' => -9, 'e' => 2, 'f' => 5, 'g' => 3, 'h' => -4];
            $typedArray = new IntArray($etalonValues);

            $sortingMethod($etalonValues, $callback);
            $typedArray->$sortingMethod($callback);

            expect($typedArray->plain())->toBe($etalonValues);
            expect(fn() => $typedArray->$sortingMethod(fn($a, $b, $wrong) => false))->toThrow(ArgumentCountError::class);
        });
    }
})();

test('uksort', function () {
    $callback = function ($a, $b) {
        $a = preg_replace('@^(a|an|the) @', '', $a);
        $b = preg_replace('@^(a|an|the) @', '', $b);
        return strcasecmp($a, $b);
    };

    $etalonValues = ['John' => 1, 'the Earth' => 2, 'an apple' => 3, 'a banana' => 4];
    $typedArray = new IntArray($etalonValues);

    uksort($etalonValues, $callback);
    $typedArray->uksort($callback);

    expect($typedArray->plain())->toBe($etalonValues);
    expect(fn() => $typedArray->uksort(fn($a, $b, $wrong) => false))->toThrow(ArgumentCountError::class);
});
