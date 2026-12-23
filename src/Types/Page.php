<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * A numbered page of results. Iterable, and `count()` is the size of this page.
 *
 * @template T of object
 *
 * @implements IteratorAggregate<int, T>
 */
final class Page implements Countable, IteratorAggregate
{
    /**
     * @param list<T> $items
     * @param int     $total Results across all pages.
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $totalPages,
    ) {
    }

    /**
     * @internal
     *
     * @template U of object
     *
     * @param array<string, mixed>              $response
     * @param callable(array<string, mixed>): U $decode
     *
     * @return self<U>
     */
    public static function fromResponse(array $response, callable $decode): self
    {
        $meta = is_array($response['meta'] ?? null) ? $response['meta'] : [];

        return new self(
            Decode::objects($response['data'] ?? null, $decode),
            Decode::int($meta['total'] ?? null),
            Decode::int($meta['page'] ?? null, 1),
            Decode::int($meta['totalPages'] ?? null),
        );
    }

    public function hasMore(): bool
    {
        return $this->page < $this->totalPages;
    }

    /** Page number to ask for next, or null on the last page. */
    public function nextPage(): ?int
    {
        return $this->hasMore() ? $this->page + 1 : null;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
