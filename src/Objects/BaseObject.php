<?php

namespace Telegram\Bot\Objects;

use Closure;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Class BaseObject.
 */
abstract class BaseObject extends Collection
{
    /**
     * Builds collection entity.
     *
     * @param  array|mixed  $data
     */
    public function __construct(mixed $data)
    {
        parent::__construct($this->getRawResult($data));

        $this->mapRelatives();
    }

    /**
     * Create a new instance from array data.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    /**
     * Property relations.
     *
     * @return array<string, class-string<BaseObject>|Closure(array): mixed>
     */
    abstract public function relations(): array;

    /**
     * Declare a list relation so empty lists remain collections and existing objects are preserved.
     *
     * @template T of BaseObject
     *
     * @param  Closure(array<string, mixed>): T  $factory  Factory for an individual payload.
     * @return Closure(list<array<string, mixed>|T>): Collection<int, T> Factory for the list.
     */
    protected static function objectList(Closure $factory): Closure
    {
        return static function (array $items) use ($factory): Collection {
            $objects = [];
            foreach ($items as $key => $item) {
                $objects[$key] = $item instanceof BaseObject ? $item : $factory($item);
            }

            return new Collection($objects);
        };
    }

    /**
     * Convert nested objects without constructing another instance through Collection::map().
     *
     * @return array<array-key, mixed> The original fields with their relations converted to arrays.
     */
    public function toArray(): array
    {
        return array_map(self::arrayValue(...), $this->items);
    }

    private static function arrayValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::arrayValue(...), $value);
        }

        return $value instanceof Arrayable ? $value->toArray() : $value;
    }

    /**
     * Older queued objects can contain raw arrays for relations added after serialization.
     *
     * @param  string  $field  Name of a single-object relation.
     * @return BaseObject|null The hydrated object, if present.
     */
    protected function objectField(string $field): ?BaseObject
    {
        if (is_array($this->items[$field] ?? null)) {
            $this->items[$field] = $this->mapRelation($this->relations()[$field], $this->items[$field]);
        }

        return $this->items[$field] ?? null;
    }

    /**
     * Map property relatives to appropriate objects.
     */
    public function mapRelatives(): array|false
    {
        $relations = $this->relations();

        if (empty($relations)) {
            return false;
        }

        $results = $this->all();
        foreach ($results as $key => $data) {
            if (is_array($data) && array_key_exists($key, $relations)) {
                $results[$key] = $this->mapRelation($relations[$key], $data);
            }
        }

        return $this->items = $results;
    }

    /**
     * @param  class-string<BaseObject>|Closure(array): mixed  $relation  Class or factory for this field.
     * @param  array<array-key, mixed>  $data  Raw Telegram payload.
     */
    private function mapRelation(string|Closure $relation, array $data): mixed
    {
        return $relation instanceof Closure
            ? $relation($data)
            : $this->recursiveMapRelatives($relation, $data);
    }

    protected function recursiveMapRelatives(string $class, mixed $data): Collection|BaseObject
    {
        if (is_array($data) && array_keys($data) === range(0, count($data) - 1)) {
            $array = [];
            foreach ($data as $item) {
                $array[] = $this->recursiveMapRelatives($class, $item);
            }

            return new Collection($array);
        } else {
            return is_array($data) ? $class::fromArray($data) : new $class($data);
        }
    }

    /**
     * Returns raw response.
     */
    public function getRawResponse(): array
    {
        return $this->items;
    }

    /**
     * Returns raw result.
     */
    public function getRawResult(mixed $data): mixed
    {
        return Arr::get($data, 'result', $data);
    }

    /**
     * Get Status of request.
     */
    public function getStatus(): mixed
    {
        return Arr::get($this->items, 'ok', false);
    }

    /**
     * Magic method to get properties dynamically.
     */
    public function __call($method, $parameters)
    {
        $action = substr($method, 0, 3);

        if ($action === 'get') {
            $property = Str::snake(substr($method, 3));
            $response = $this->get($property);

            return $response;
        }

        return false;
    }
}
