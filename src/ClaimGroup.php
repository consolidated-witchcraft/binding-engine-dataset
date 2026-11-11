<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

final readonly class ClaimGroup implements \Countable
{
    /** @var array<string, Claim> */
    public array $claims;

    public function __construct(public string $key, Claim ...$claims)
    {
        if (trim($key) === '' || $claims === []) {
            throw new DatasetException('A group requires a key and at least one claim.');
        }
        $members = [];
        foreach ($claims as $claim) {
            $id = $claim->getId();
            if (isset($members[$id])) {
                throw new DatasetException('Duplicate group member: ' . $id);
            }
            $members[$id] = $claim;
        }
        ksort($members, SORT_STRING);
        $this->claims = $members;
    }

    public function count(): int
    {
        return count($this->claims);
    }
}
