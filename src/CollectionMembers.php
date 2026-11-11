<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

/** @internal Validates upstream collection members at the package boundary. */
final class CollectionMembers
{
    /**
     * @template T of object
     * @param array<array-key, mixed> $members
     * @param class-string<T> $type
     * @return \Generator<int, T>
     */
    public static function ofType(array $members, string $type): \Generator
    {
        foreach ($members as $index => $member) {
            if (!$member instanceof $type) {
                throw new DatasetException(sprintf('Expected %s at index %s, received %s.', $type, $index, get_debug_type($member)));
            }
            yield $member;
        }
    }
}
