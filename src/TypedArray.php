<?php

declare(strict_types=1);

namespace MultihandED\TypedArray;

abstract class TypedArray implements \Countable, \ArrayAccess, \Iterator
{
    protected array $collection;
    protected bool $fixedLength;

    /**
     * Gets the expected data type
     *
     * @return string The type name
     */
    public static abstract function getType(): string;

    /**
     * Constructor
     *
     * @param array $initialArray Initial array
     * @param bool $fixedLength Whether the array length is fixed and cannot be changed
     * @throws \TypeError If any value in $initialArray does not match the expected type
     */
    public function __construct(array $initialArray = [], bool $fixedLength = false)
    {
        static::validateArray($initialArray);

        $this->collection = $initialArray;
        $this->fixedLength = $fixedLength;
    }

    /**
     * Create a new instance and validate the value type
     *
     * @param mixed $value The value to construct and validate the instance with
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the value type does not match the expected type
     */
    protected static function makeByValue(mixed $value)
    {
        $newInst = new static;
        $newInst->validateType($value);

        return $newInst;
    }

    /**
     * Creates a new instance with pre-validated values to skip the constructor's validation logic in cases where the value types are already verified
     *
     * @param array $validatedValues An array of values that have already passed type checks
     * @return static A new instance of the TypedArray
     */
    protected static function makeAndFill(array $validatedValues): static
    {
        $newInst = new static;
        $newInst->collection = $validatedValues;

        return $newInst;
    }

    /**
     * Validates that a value matches the expected type
     *
     * @param mixed $value The value to validate
     * @throws \TypeError If the value type does not match the expected type
     */
    protected static function validateType(mixed $value): void
    {
        $expectedType = static::getType();
        $actualType = get_debug_type($value);

        if ($actualType != $expectedType) {
            throw new \TypeError("Wrong type: '{$actualType}', expected: '{$expectedType}'");
        }
    }

    /**
     * Validates that the given TypedArray instance is of the same class as the calling object (static)
     *
     * @param TypedArray $array The instance to validate
     * @throws \TypeError If the instance of $array is not of the same class as static
     */
    protected static function validateInstance(TypedArray $array): void
    {
        if (!($array instanceof static)) {
            throw new \TypeError(sprintf("Wrong type: '%s', expected: '%s'", $array::class, static::class));
        }
    }

    /**
     * Validates that all values in an array match the expected type
     *
     * @param array $values The array to validate
     * @throws \TypeError If any value in the array does not match the expected type
     */
    protected static function validateArray(array $values): void
    {
        foreach ($values as $value) {
            static::validateType($value);
        }
    }

    /**
     * Validates that the current type represents a nested array structure
     *
     * @throws \TypeError If the static type is not a valid nested array structure
     */
    protected static function validateNestedArray(): void
    {
        if (!static::isNestedArray()) {
            throw new \TypeError("The provided type must be a subclass of a typed nested array");
        }
    }

    /**
     * Validates that the array length can be modified
     * @throws \Exception If the array has fixed length and modification is attempted
     */
    protected function validateLength(): void
    {
        if ($this->fixedLength) {
            throw new \Exception("Length of array cannot be changed");
        }
    }

    /**
     * Indicates whether the length is fixed
     *
     * @return bool True if the length is fixed, false otherwise
     */
    public function isFixedLength(): bool
    {
        return $this->fixedLength;
    }

    /**
     * Determines whether the collection can be traversed into a deeper nesting level
     *
     * @return bool True if a next level of depth is available, false otherwise
     */
    public function canDeepen(): bool
    {
        return $this->collection && static::isNestedArray();
    }

    /**
     * Checks if the current type represents a nested array structure
     * 
     * @return bool True if the type is a nested array, false otherwise
     */
    public static function isNestedArray(): bool
    {
        return is_subclass_of(static::getType(), self::class);
    }

    /**
     * Locks the array to prevent length changes
     *
     * @return $this
     */
    public function fixLength(): static
    {
        $this->fixedLength = true;
        return $this;
    }

    /**
     * Sets an value at the specified key
     *
     * @param mixed $value The value to set
     * @param string|int|null $key The key at which to store the value (auto-generated if null)
     * @return $this
     * @throws \TypeError If the $value type does not match the expected type
     * @throws \Exception If the $key does not exist and the array has fixed length
     */
    public function set(mixed $value, string|int|null $key = null): static
    {
        static::validateType($value);

        if (isset($key)) {
            if (!array_key_exists($key, $this->collection)) {
                $this->validateLength();
            }

            $this->collection[$key] = $value;
        } else {
            $this->validateLength();
            $this->collection[] = $value;
        }

        return $this;
    }

    /**
     * Converts the internal collection to a plain PHP array
     * 
     * @return array The array of values
     */
    public function plain(): array
    {
        return $this->collection;
    }

    /**
     * Recursively converts the internal collection to a plain PHP array
     * 
     * @param int|null $depth The maximum depth of nesting to convert, or null for unlimited depth
     * @return array The array of values
     */
    public function plainRecursive(?int $depth = null): array
    {
        if ($this->canDeepen() && (is_null($depth) || $depth > 1)) {
            $result = [];

            if (isset($depth)) {
                $depth--;
            }

            foreach ($this->collection as $key => $value) {
                $result[$key] = $value->plainRecursive($depth);
            }

            return $result;
        }

        return $this->plain();
    }

    /**
     * Calculates the actual nesting depth based on the current collection content
     *
     * @return int The current maximum depth level of the populated collection
     */
    public function depth(): int
    {
        $depth = 1;

        if ($this->canDeepen()) {
            $depth += $this->first()->depth();
        }

        return $depth;
    }

    /**
     * This method implements the Countable interface
     *
     * @return int The total count of values
     */
    public function count(): int
    {
        return count($this->collection);
    }

    /**
     * This method implements the Iterator interface
     */
    public function rewind(): void
    {
        reset($this->collection);
    }

    /**
     * This method implements the Iterator interface
     */
    public function current(): mixed
    {
        return current($this->collection);
    }

    /**
     * This method implements the Iterator interface
     */
    public function key(): mixed
    {
        return key($this->collection);
    }

    /**
     * This method implements the Iterator interface
     */
    public function next(): void
    {
        next($this->collection);
    }

    /**
     * This method implements the Iterator interface
     */
    public function valid(): bool
    {
        return key($this->collection) !== null;
    }

    /**
     * Moves the internal pointer backward to the previous element.
     */
    public function prev(): void
    {
        prev($this->collection);
    }

    /**
     * Moves the internal pointer to the last element of the collection and returns it.
     */
    public function end(): void
    {
        end($this->collection);
    }

    /**
     * This method implements the ArrayAccess interface
     *
     * @param mixed $offset The offset to check
     * @return bool True if the offset exists, false otherwise
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->collection[$offset]);
    }

    /**
     * This method implements the ArrayAccess interface
     *
     * @param mixed $offset The offset to retrieve
     * @return mixed The value at the specified offset
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->collection[$offset];
    }

    /**
     * This method implements the ArrayAccess interface
     *
     * @param mixed $offset The offset to set (null for appending)
     * @param mixed $value The value to set
     * @throws \TypeError If the $value type does not match the expected type
     * @throws \Exception If the $offset does not exist and the array has fixed length
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->set($value, $offset);
    }

    /**
     * This method implements the ArrayAccess interface
     *
     * @param mixed $offset The offset to remove
     * @throws \Exception If the array has fixed length
     */
    public function offsetUnset(mixed $offset): void
    {
        $this->validateLength();
        unset($this->collection[$offset]);
    }

    /**
     * Checks whether every value of the array satisfies the callback function
     *
     * @param callable $callback The callback function to call to check each element, which must be of the following signature: function (mixed $value, mixed $key): bool
     * @return bool Returns true if all values pass the test and the array is not empty, false otherwise
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function all(callable $callback): bool
    {
        foreach ($this->collection as $key => $value) {
            if (!$callback($value, $key)) {
                return false;
            }
        }

        return !empty($this->collection);
    }

    /**
     * Checks whether the array contains at least one value that satisfies the callback function
     *
     * @param callable $callback The callback function to call to check each element, which must be of the following signature: function (mixed $value, mixed $key): bool
     * @return bool Returns true if any value passes the test and the array is not empty, false otherwise
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function any(callable $callback): bool
    {
        foreach ($this->collection as $key => $value) {
            if ($callback($value, $key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Changes the case of all keys in the array
     *
     * @param int $case case mode (https://www.php.net/manual/en/function.array-change-key-case.php)
     * @return static A new instance of the TypedArray
     */
    public function changeKeyCase(int $case = CASE_LOWER): static
    {
        return static::makeAndFill(array_change_key_case($this->collection, $case));
    }

    /**
     * Splits the array into chunks.
     *
     * @param int $length The length of each chunk
     * @return static A new instance of the TypedArray
     * @throws \ValueError If $length is less than 1
     * @throws \TypeError If the type returned by the getType method is not a designation of a class inherited from TypedArray
     */
    public function chunk(int $length): static
    {
        $newInst = new static;
        $chunkClass = static::getType();

        foreach (array_chunk($this->flat()->plain(), $length) as $chunk) {
            $newInst->set(new $chunkClass($chunk));
        }

        return $newInst;
    }

    /**
     * Flattens the nested collections into a single typed array by merging their values sequentially. This method resets any associative or numeric keys from the inner collections. The method works only with a typed array of typed arrays
     * 
     * @return TypedArray A new instance of the class returned by the getType method
     * @throws \TypeError If the type returned by the getType method is not a designation of a class inherited from TypedArray
     */
    public function flat(): TypedArray
    {
        static::validateNestedArray();

        $result = [];

        foreach ($this->collection as $typedArray) {
            array_push($result, ...array_values($typedArray->collection));
        }

        return static::getType()::makeAndFill($result);
    }

    /**
     * Counts the occurrences of each distinct value in the array
     *
     * @return array An associative array of value => frequency
     */
    public function countValues(): array
    {
        return array_count_values($this->collection);
    }

    /**
     * Filters array values using a callback function
     *
     * @param callable|null $callback If not passed, all empty elements will be removed from the array (https://www.php.net/manual/en/function.empty.php), otherwise it must be of the following signature: function(mixed $value, int|string $key): bool
     * @param int $mode Flag indicating which arguments to pass to the callback (https://www.php.net/manual/en/function.array-filter.php)
     * @return static A new instance of the TypedArray
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function filter(?callable $callback = null, int $mode = 0): static
    {
        return static::makeAndFill(array_filter($this->collection, $callback, $mode));
    }

    /**
     * Returns the first value that satisfies the callback function
     *
     * @param callable $callback The callback function to call to check each element, which must be of the following signature: function (mixed $value, mixed $key): bool
     * @param bool $findKey If true, returns the key instead of the value
     * @return mixed The found value (or key if $findKey is true)
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function find(callable $callback, bool $findKey = false): mixed
    {
        foreach ($this->collection as $key => $value) {
            if ($callback($value, $key)) {
                return $findKey ? $key : $value;
            }
        }

        return null;
    }

    /**
     * Checks whether the array is a list (sequentially indexed array starting from 0)
     *
     * @return bool True if the array has sequential numeric keys starting from 0, false otherwise
     */
    public function isList(): bool
    {
        $counter = 0;

        foreach ($this->collection as $key => $value) {
            if ($counter != $key) {
                return false;
            }

            $counter++;
        }

        return true;
    }

    /**
     * Checks whether the array contains the given key or index
     *
     * @param string|int $key The key to check for
     * @return bool True if the key exists, false otherwise
     */
    public function keyExists(string|int $key): bool
    {
        return array_key_exists($key, $this->collection);
    }

    /**
     * Returns the first key of the array
     *
     * @return int|string|null The first key, or null if the array is empty
     */
    public function keyFirst(): int|string|null
    {
        return array_key_first($this->collection);
    }

    /**
     * Returns the last key of the array
     *
     * @return int|string|null The last key, or null if the array is empty
     */
    public function keyLast(): int|string|null
    {
        return array_key_last($this->collection);
    }

    /**
     * Returns all or a subset of the array keys
     *
     * @param mixed $filterValue If specified, only keys containing this value are returned
     * @return array
     * @throws \TypeError If the $filterValue type does not match the expected type
     */
    public function keys(mixed $filterValue): array
    {
        static::validateType($filterValue);
        return array_keys($this->collection, $filterValue, true);
    }

    /**
     * Returns the first value of the array
     *
     * @return mixed The first value of array
     */
    public function first(): mixed
    {
        return $this->collection[$this->keyFirst()];
    }

    /**
     * Returns the last value of the array
     *
     * @return mixed The last value of array
     */
    public function last(): mixed
    {
        return $this->collection[$this->keyLast()];
    }

    /**
     * Applies a callback function to each value of the array
     *
     * @param callable $callback The callback function to run for each element in collection, which must be of the following signature: function (mixed $value): mixed
     * @return static A new instance of the TypedArray
     * @throws \TypeError If any mapped value does not match the expected type
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function map(callable $callback): static
    {
        return new static(array_map($callback, $this->collection));
    }

    /**
     * Pads the array to the specified length with a value
     *
     * @param int $length The new length of the array
     * @param mixed $value The value to pad with
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the $value type does not match the expected type
     */
    public function pad(int $length, mixed $value): static
    {
        static::validateType($value);
        return static::makeAndFill(array_pad($this->collection, $length, $value));
    }

    /**
     * Removes and returns the last value of the array
     *
     * @return mixed The popped value of array
     * @throws \Exception If the array has fixed length and popping would decrease its size
     */
    public function pop(): mixed
    {
        $this->validateLength();
        return array_pop($this->collection);
    }

    /**
     * Calculates the product of all values in the array
     *
     * @return int|float
     */
    public function product(): int|float
    {
        return array_product($this->collection);
    }

    /**
     * Pushes one or more values onto the end of the array
     *
     * @param mixed ...$values The values to push
     * @return int The new number of values in the array
     * @throws \TypeError If any value type in $values does not match the expected type
     * @throws \Exception If the array has fixed length
     */
    public function push(mixed ...$values): int
    {
        $this->validateLength();

        static::validateArray($values);

        array_push($this->collection, ...$values);

        return $this->count();
    }

    /**
     * Merge one or more arrays with the current instance values
     *
     * @param TypedArray $array The first array to merge
     * @param TypedArray ...$arrays Additional arrays to merge
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function merge(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return static::makeAndFill(array_merge($this->collection, ...$args));
    }

    /**
     * Recursively merge one or more arrays with the current instance values
     *
     * @param TypedArray $array The first array to merge
     * @param TypedArray ...$arrays Additional arrays to merge
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function mergeRecursive(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        if ($this->canDeepen()) {
            $newInst = new static;
            $index = 0;

            foreach ($this->collection as $key => $typedArray) {
                if (isset($args[$index]) && $args[$index]->collection) {
                    static::validateInstance($args[$index]);

                    $newInst->collection[$key] = $typedArray->mergeRecursive(...$args[$index]->values()->collection);
                    $index++;
                } else {
                    $newInst->collection[$key] = static::getType()::makeAndFill($typedArray->collection);
                }
            }

            $argsCount = func_num_args();

            while ($index < $argsCount) {
                foreach ($args[$index]->collection as $typedArray) {
                    $newInst->collection[] = static::getType()::makeAndFill($typedArray->collection);
                }

                $index++;
            }

            return $newInst;
        }

        return $this->merge(...$args);
    }

    /**
     * Picks one or more random keys from the array
     *
     * @param int $num The number of keys to return
     * @return int|string|array A random key or an array of random keys
     * @throws \ValueError If array is empty
     * @throws \ValueError If $num is out of range
     */
    public function rand(int $num = 1): int|string|array
    {
        return array_rand($this->collection, $num);
    }

    /**
     * Iteratively reduces the array to a single value using a callback function
     *
     * @param callable $callback The callback function to run for each element in collection, which must be of the following signature: function (mixed $carry, mixed $item): mixed
     * @param mixed $initial The initial carry value
     * @return mixed The reduced value
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function reduce(callable $callback, mixed $initial = null): mixed
    {
        return array_reduce($this->collection, $callback, $initial);
    }

    /**
     * Replaces values of the first array with values from additional arrays
     *
     * @param TypedArray $array The first array to merge
     * @param TypedArray ...$arrays Additional arrays to merge
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function replace(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return static::makeAndFill(array_replace($this->collection, ...$args));
    }

    /**
     * Recursively replaces values of the first array with values from additional arrays
     *
     * @param TypedArray $array The first array to replace
     * @param TypedArray ...$arrays Additional arrays to replace
     * @return static A new instance of the TypedArray
     * @throws \TypeError If any replaced value does not match the expected type
     */
    public function replaceRecursive(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        if ($this->canDeepen()) {
            $newInst = new static;
            $index = 0;

            foreach ($this->collection as $key => $typedArray) {
                if (isset($args[$index]) && $args[$index]->collection) {
                    static::validateInstance($args[$index]);

                    $newInst->collection[$key] = $typedArray->replaceRecursive(...$args[$index]->values()->collection);
                    $index++;
                } else {
                    $newInst->collection[$key] = static::getType()::makeAndFill($typedArray->collection);
                }
            }

            $argsCount = func_num_args();

            while ($index < $argsCount) {
                foreach ($args[$index]->collection as $typedArray) {
                    $newInst->collection[] = static::getType()::makeAndFill($typedArray->collection);
                }

                $index++;
            }

            return $newInst;
        }

        return $this->replace(...$args);
    }

    /**
     * Returns the array with values in reverse order
     *
     * @param bool $preserveKeys Whether to preserve the original keys
     * @return static A new instance of the TypedArray
     */
    public function reverse(bool $preserveKeys = false): static
    {
        return static::makeAndFill(array_reverse($this->collection, $preserveKeys));
    }

    /**
     * Searches the array for a given value and returns the first corresponding key
     *
     * @param mixed $needle The value to search for
     * @return int|string|false The key if found, false otherwise
     * @throws \TypeError If the $needle type does not match the expected type
     */
    public function search(mixed $needle): int|string|false
    {
        static::validateType($needle);
        return array_search($needle, $this->collection, true);
    }

    /**
     * Shifts the array left, removing and returning the first value
     *
     * @return mixed The shifted value, or null if the array is empty
     * @throws \Exception If the array has fixed length and has more than one value before shifting
     */
    public function shift(): mixed
    {
        if ($this->count() > 1) {
            $this->validateLength();
        }

        return array_shift($this->collection);
    }

    /**
     * Extracts a slice of the array
     *
     * @param int $offset The starting offset
     * @param int|null $length The length of the slice (null for all remaining values)
     * @param bool $preserveKeys Whether to preserve the original keys
     * @return static A new instance of the TypedArray
     */
    public function slice(int $offset, ?int $length = null, bool $preserveKeys = false): static
    {
        return static::makeAndFill(array_slice($this->collection, $offset, $length, $preserveKeys));
    }

    /**
     * Calculates the sum of all values in the array
     *
     * @return int|float
     */
    public function sum(): int|float
    {
        return array_sum($this->collection);
    }

    /**
     * Exchanges all keys with their associated values in an array
     *
     * @return array The flipped array
     */
    public function flip(): array
    {
        return array_flip($this->collection);
    }

    /**
     * Removes duplicate values from the array
     *
     * @return static A new instance of the TypedArray
     */
    public function unique(): static
    {
        return static::makeAndFill(array_unique($this->collection));
    }

    /**
     * Prepends one or more values to the beginning of the array
     *
     * @param mixed ...$values The values to prepend
     * @return int The new number of values in the array
     * @throws \Exception If the array has fixed length
     * @throws \TypeError If any value type in $values does not match the expected type
     */
    public function unshift(mixed ...$values): int
    {
        $this->validateLength();
        static::validateArray($values);

        return array_unshift($this->collection, ...$values);
    }

    /**
     * Returns all values of the array
     *
     * @return static A new instance of the TypedArray
     */
    public function values(): static
    {
        return static::makeAndFill(array_values($this->collection));
    }

    /**
     * Applies a user-supplied function to each value of the array
     *
     * @param callable $callback The callback function to run for each element in collection, which must be of the following signature: function (mixed $value, mixed $key): void | function (mixed $value, mixed $key, mixed $arg): void
     * @param mixed $arg Optional additional data to pass to the callback
     * @return @return $this
     * @throws \TypeError If any modified value does not match the expected type
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function walk(callable $callback, mixed $arg = null): static
    {
        $newValues = $this->collection;

        array_walk($newValues, function (&$value, ...$otherArgs) use ($callback) {
            $callback($value, ...$otherArgs);
            static::validateType($value);
        }, ...$this->wrapWalkArg(func_num_args(), $arg));

        $this->collection = $newValues;

        return $this;
    }

    /**
     * Recursively applies a user-supplied function to each value of the array
     *
     * @param callable $callback The callback function to run for each element in collection, which must be of the following signature: function (mixed $value, mixed $key): void | function (mixed $value, mixed $key, mixed $arg): void
     * @param mixed $arg Optional additional data to pass to the callback
     * @return $this
     * @throws \TypeError If any modified value does not match the expected type
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function walkRecursive(callable $callback, mixed $arg = null): static
    {

        $wrapWalkArg = $this->wrapWalkArg(func_num_args(), $arg);

        if ($this->canDeepen()) {
            $callback = function ($value) use ($callback, $wrapWalkArg) {
                $value->walkRecursive($callback, ...$wrapWalkArg);
            };
        }

        $this->walk($callback, ...$wrapWalkArg);

        return $this;
    }

    /**
     * Determines whether an optional argument was actually passed and wraps it
     * 
     * @param int $numArgs The actual number of arguments passed to the parent function
     * @param mixed $arg The value of the optional argument being evaluated
     * @return array An array indicating the presence and the value of the argument
     */
    protected function wrapWalkArg(int $numArgs, mixed $arg): array
    {
        return $numArgs > 1 ? [$arg] : [];
    }

    /**
     * Checks whether a value exists in the array
     *
     * @param mixed $needle The value to search for
     * @return bool True if the value is found, false otherwise
     * @throws \TypeError If the $needle type does not match the expected type
     */
    public function inArray(mixed $needle): bool
    {
        static::validateType($needle);
        return in_array($needle, $this->collection, true);
    }

    /**
     * Sorts the array in descending order while maintaining index association
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.arsort.php)
     * @return $this
     */
    public function arsort(int $flags = SORT_REGULAR): static
    {
        arsort($this->collection, $flags);
        return $this;
    }

    /**
     * Sorts the array in ascending order while maintaining index association
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.asort.php)
     * @return $this
     */
    public function asort(int $flags = SORT_REGULAR): static
    {
        asort($this->collection, $flags);
        return $this;
    }

    /**
     * Sorts the array by keys in descending order
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.krsort.php)
     * @return $this
     */
    public function krsort(int $flags = SORT_REGULAR): static
    {
        krsort($this->collection, $flags);
        return $this;
    }

    /**
     * Sorts the array by keys in ascending order
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.ksort.php)
     * @return $this
     */
    public function ksort(int $flags = SORT_REGULAR): static
    {
        ksort($this->collection, $flags);
        return $this;
    }

    /**
     * Sorts the array using a case-insensitive natural order algorithm
     *
     * @return $this
     */
    public function natcasesort(): static
    {
        natcasesort($this->collection);
        return $this;
    }

    /**
     * Sorts the array using a natural order algorithm
     *
     * @return $this
     */
    public function natsort(): static
    {
        natsort($this->collection);
        return $this;
    }

    /**
     * Sorts the array in descending order
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.rsort.php)
     * @return $this
     */
    public function rsort(int $flags = SORT_REGULAR): static
    {
        rsort($this->collection, $flags);
        return $this;
    }

    /**
     * Shuffles the array (randomizes the order of values)
     *
     * @return $this
     */
    public function shuffle(): static
    {
        shuffle($this->collection);
        return $this;
    }

    /**
     * Sorts the array in ascending order
     *
     * @param int $flags Sort flags (https://www.php.net/manual/en/function.sort.php)
     * @return $this
     */
    public function sort(int $flags = SORT_REGULAR): static
    {
        sort($this->collection, $flags);
        return $this;
    }

    /**
     * Sorts the array with a user-defined comparison function while maintaining index association
     *
     * @param callable $callback Comparison function, which must be of the following signature: function (mixed $a, mixed $b): int
     * @return $this
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function uasort(callable $callback): static
    {
        uasort($this->collection, $callback);
        return $this;
    }

    /**
     * Sorts the array by keys using a user-defined comparison function
     *
     * @param callable $callback Key comparison function, which must be of the following signature: function (mixed $a, mixed $b): int
     * @return $this
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function uksort(callable $callback): static
    {
        uksort($this->collection, $callback);
        return $this;
    }

    /**
     * Sorts the array by values using a user-defined comparison function
     *
     * @param callable $callback Comparison function, which must be of the following signature: function (mixed $a, mixed $b): int
     * @return $this
     * @throws \ArgumentCountError If the callback function requires more parameters than the recommended signature
     */
    public function usort(callable $callback): static
    {
        usort($this->collection, $callback);
        return $this;
    }

    /**
     * Sorts the current collection concurrently with other TypedArray objects or PHP sort flags
     *
     * Read more about the signature and available flags here: https://www.php.net/manual/en/function.array-multisort.php
     * 
     * @param TypedArray|int $param TypedArray object to sort or a sorting flag
     * @param TypedArray|int ...$params Additional TypedArray objects to sort and/or sorting flags
     * @return $this
     */
    public function multisort(TypedArray|int $param, TypedArray|int ...$params): static
    {
        $args = func_get_args();

        array_walk($args, function ($value, $index) use (&$args) {
            if ($args[$index] instanceof self) {
                $args[$index] = &$args[$index]->collection;
            }
        });

        array_multisort($this->collection, ...$args);

        return $this;
    }

    /**
     * Prepares the arguments for diff or intersect operations by validating each argument as an instance of the same TypedArray class and replacing it with its internal values array
     *
     * @param array &$args The array of arguments to prepare
     * @throws \TypeError If the instance of any element in $args is not of the same class as static
     */
    protected function prepareArgsForSameInstance(array &$args): void
    {
        array_walk($args, function ($value, $index) use (&$args) {
            static::validateInstance($args[$index]);
            $args[$index] = &$args[$index]->collection;
        });
    }

    /**
     * Computes the difference between this array and other arrays
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function diff(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_diff($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays with additional index/associative check
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function diffAssoc(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_diff_assoc($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays with additional index/associative check using a user-supplied callback for key comparison
     *
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $key_compare_func requires more parameters than the recommended signature
     */
    public function diffUassoc(callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $key_compare_func;

        return new static(array_diff_uassoc($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays using keys for comparison
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function diffKey(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_diff_key($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays using keys for comparison with a user-supplied callback for key comparison
     *
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $key_compare_func requires more parameters than the recommended signature
     */
    public function diffUkey(callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $key_compare_func;

        return new static(array_diff_ukey($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays using a user-supplied callback for value comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func requires more parameters than the recommended signature
     */
    public function udiff(callable $value_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;

        return new static(array_udiff($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays with additional index/associative check using a user-supplied callback for value comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func requires more parameters than the recommended signature
     */
    public function udiffAssoc(callable $value_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;

        return new static(array_udiff_assoc($this->collection, ...$args));
    }

    /**
     * Computes the difference between this array and other arrays with additional index/associative check using user-supplied callbacks for both value and key comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the diff result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func or $key_compare_func requires more parameters than the recommended signature
     */
    public function udiffUassoc(callable $value_compare_func, callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;
        $args[] = $key_compare_func;

        return new static(array_udiff_uassoc($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function intersect(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_intersect($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays with additional index/associative check
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function intersectAssoc(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_intersect_assoc($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays with additional index/associative check using a user-supplied callback for key comparison
     *
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $key_compare_func requires more parameters than the recommended signature
     */
    public function intersectUassoc(callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $key_compare_func;

        return new static(array_intersect_uassoc($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays using keys for comparison
     *
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     */
    public function intersectKey(TypedArray $array, TypedArray ...$arrays): static
    {
        $args = func_get_args();

        $this->prepareArgsForSameInstance($args);

        return new static(array_intersect_key($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays using keys for comparison with a user-supplied callback for key comparison
     *
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $key_compare_func requires more parameters than the recommended signature
     */
    public function intersectUkey(callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $key_compare_func;

        return new static(array_intersect_ukey($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays using a user-supplied callback for value comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func requires more parameters than the recommended signature
     */
    public function uintersect(callable $value_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;

        return new static(array_uintersect($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays with additional index/associative check using a user-supplied callback for value comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func requires more parameters than the recommended signature
     */
    public function uintersectAssoc(callable $value_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;

        return new static(array_uintersect_assoc($this->collection, ...$args));
    }

    /**
     * Computes the intersection between this array and other arrays with additional index/associative check using user-supplied callbacks for both value and key comparison
     *
     * @param callable $value_compare_func The comparison function for values, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param callable $key_compare_func The comparison function for keys, which must be of the following signature: function (mixed $a, mixed $b): int
     * @param TypedArray $array The first array to compare against
     * @param TypedArray ...$arrays Additional arrays to compare against
     * @return static A new instance of the TypedArray with the intersection result
     * @throws \TypeError If the instance of $array or any element in $arrays is not of the same class as static
     * @throws \ArgumentCountError If the $value_compare_func or $key_compare_func requires more parameters than the recommended signature
     */
    public function uintersectUassoc(callable $value_compare_func, callable $key_compare_func, TypedArray $array, TypedArray ...$arrays): static
    {
        $args = [$array, ...$arrays];

        $this->prepareArgsForSameInstance($args);

        $args[] = $value_compare_func;
        $args[] = $key_compare_func;

        return new static(array_uintersect_uassoc($this->collection, ...$args));
    }

    /**
     * Returns the values from a single column in the collection, optionally indexed by an index key. The method works only with a typed array of typed arrays
     *
     * @param int|string|null $column_key The column of values to extract
     * @param int|string|null $index_key  The column to use as the index/keys for the returned collection
     * @return TypedArray If $column_key is null, it will return a static instance; otherwise, it will return an instance of the class returned by the getType method
     * @throws \TypeError If the $index_key column contains values that cannot be used as array keys (e.g., objects without __toString)
     * @throws \TypeError If the type returned by the getType method is not a designation of a class inherited from TypedArray
     */
    public function column(int|string|null $column_key, int|string|null $index_key = null): TypedArray
    {
        static::validateNestedArray();

        if (is_null($column_key)) {
            $newInst = new static;

            $callback = function (TypedArray $typedArray) use ($newInst, $index_key) {
                $subInst = static::getType()::makeAndFill($typedArray->collection);

                if (isset($typedArray[$index_key])) {
                    $newInst->collection[$typedArray[$index_key]] = $subInst;
                } else {
                    $newInst->collection[] = $subInst;
                }
            };
        } else {
            $newInst = new (static::getType());

            $callback = function (TypedArray $typedArray) use ($newInst, $column_key, $index_key) {
                if ($typedArray->keyExists($column_key)) {
                    if (isset($typedArray[$index_key])) {
                        $newInst->collection[$typedArray[$index_key]] = $typedArray[$column_key];
                    } else {
                        $newInst->collection[] = $typedArray[$column_key];
                    }
                }
            };
        }

        foreach ($this->collection as $typedArray) {
            $callback($typedArray);
        }

        return $newInst;
    }

    /**
     * Zips nested arrays together, truncating the output to the length of the shortest array, or returning an empty array if the collection or any its sub-array is empty. The method works only with a typed array of typed arrays
     * 
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the type returned by the getType method is not a designation of a class inherited from TypedArray
     */
    public function zip(): static
    {
        static::validateNestedArray();

        $result = [];

        if ($this->collection) {
            $arrays = $this->plainRecursive(2);
            $minLength = min(array_map('count', $arrays));

            for ($i = 0; $i < $minLength; $i++) {
                $result[$i] = new (static::getType());

                foreach ($arrays as &$array) {
                    $result[$i][] = current($array);
                    next($array);
                }
            }
        }

        return static::makeAndFill($result);
    }

    /**
     * Create a new instance filled with a specific value for a range of indices
     *
     * @param int $start_index The first index of the returned array
     * @param int $count Number of elements to insert. Must be greater than or equal to zero
     * @param mixed $value Value to use for filling
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the value type does not match the expected type
     * @throws \ValueError If $num is out of range
     */
    public static function fill(int $start_index, int $count, mixed $value): static
    {
        $newInst = static::makeByValue($value);
        $newInst->collection = array_fill($start_index, $count, $value);

        return $newInst;
    }

    /**
     * Create a new instance filled with a specific value using keys from an array
     *
     * @param array $keys Array of values that will be used as keys
     * @param mixed $value Value to use for filling
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the value type does not match the expected type
     */
    public static function fillKeys(array $keys, mixed $value): static
    {
        $newInst = static::makeByValue($value);
        $newInst->collection = array_fill_keys($keys, $value);

        return $newInst;
    }

    /**
     * Create a new instance by using one array for keys and another for its values
     *
     * @param array $keys Array of keys to be used
     * @param array $values Array of values to be used
     * @return static A new instance of the TypedArray
     * @throws \TypeError If the value type does not match the expected type
     */
    public static function combine(array $keys, array $values): static
    {
        return new static(array_combine($keys, $values));
    }
}
