<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionInterface;

final readonly class Claim
{
    public function __construct(
        private string $key,
        private string $value,
        private ProjectionInterface $projection,
    ) {
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getProjection(): ProjectionInterface
    {
        return $this->projection;
    }
}
