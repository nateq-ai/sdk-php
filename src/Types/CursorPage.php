<?php

declare(strict_types=1);

namespace Nateq\Sdk\Types;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * A page of results reached by cursor. Iterable, and `count()` is the size of this page.
 *
 * Paging keeps its direction: pass {@see nextCursor()} as `before`, or as `after` if that
 * is how you asked for this page.
 *
 * @template T of object
 *
 * @implements IteratorAggregate<int, T>
 */
final class CursorPage implements Countable, IteratorAggregate
{
    /**
     * @param list<T>     $items
     * @param string|null $newestCursor Cursor of the newest item here. Pass it as `after`
     *   later to fetch what has arrived since.
     */
    public function __construct(
        public readonly array $items,
        public readonly ?string $newestCursor,
        private readonly ?string $next,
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
    public static function fromResponse(array $response, callable $decode, bool $towardsNewer): self
    {
        $meta = is_array($response['meta'] ?? null) ? $response['meta'] : [];
        $start = Decode::nullableString($meta['startCursor'] ?? null);
        // The API sets endCursor at the far end of the direction it was reading in.
        $end = Decode::nullableString($meta['endCursor'] ?? null);
        $more = Decode::bool($meta[$towardsNewer ? 'hasNext' : 'hasPrevious'] ?? null);

        return new self(
            Decode::objects($response['data'] ?? null, $decode),
            $towardsNewer ? $end : $start,
            $more ? $end : null,
        );
    }

    public function hasMore(): bool
    {
        return $this->next !== null;
    }

    /** Cursor for the next page in the same direction, or null on the last page. */
    public function nextCursor(): ?string
    {
        return $this->next;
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
