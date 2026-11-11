<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Projection\EntityProjection;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;
use ConsolidatedWitchcraft\BindingEngine\Projection\Serialization\ProjectionArraySerializer;

final readonly class Claim
{
    /** @var array<array-key, mixed>|null */
    private ?array $snapshot;
    private ?string $id;

    public function __construct(
        private string $key,
        private string $value,
        private ProjectionInterface $projection,
    ) {
        if (trim($key) === '' || trim($value) === '') {
            throw new DatasetException('Claim key and value must contain text.');
        }
        $this->snapshot = $projection instanceof EntityProjection || $projection instanceof RelationshipProjection
            ? Portable::canonical((new ProjectionArraySerializer())->serialize($projection))
            : null;
        $this->id = $this->snapshot === null ? null : hash('sha256', Portable::json([$key, $value, $this->snapshot]));
    }

    public static function fromProjection(ProjectionInterface $projection): self
    {
        if ($projection instanceof EntityProjection) {
            $key = Portable::json(['entity', $projection->getEntityType(), $projection->getIdentifier()]);
            return new self($key, $projection->getIdentifier(), $projection);
        }
        if ($projection instanceof RelationshipProjection) {
            $key = Portable::json(['relationship', $projection->getRelationshipType(),
                $projection->getSubject(), $projection->getObject()]);
            return new self($key, $projection->getObject(), $projection);
        }
        throw new DatasetException('Unsupported projection: ' . $projection->getProjectionType());
    }

    /** @return array<array-key, mixed> */
    public function evidence(): array
    {
        return $this->snapshot ?? throw new DatasetException('Unsupported projection evidence.');
    }

    public function getId(): string
    {
        return $this->id ?? throw new DatasetException('Unsupported projection identity.');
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
