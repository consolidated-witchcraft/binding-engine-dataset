<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionInterface;

it('constructs correctly', function () {
    $projection = Mockery::mock(ProjectionInterface::class);

    $claim = new Claim(
        key: 'relationship:born_in:subject:jane-austen:object',
        value: 'steventon-hampshire',
        projection: $projection,
    );

    expect($claim)->toBeInstanceOf(Claim::class)
        ->and($claim->getKey())->toBe('relationship:born_in:subject:jane-austen:object')
        ->and($claim->getValue())->toBe('steventon-hampshire')
        ->and($claim->getProjection())->toBe($projection);
});
