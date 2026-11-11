<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Interfaces\ConflictSetInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionSetInterface;

final class DatasetBuilder
{
    public function build(
        ProjectionSetInterface $projections,
        ?ConflictSetInterface $conflicts = null,
        ?ConflictResolutionSet $resolutions = null,
    ): SemanticDataset {
        return new SemanticDataset($projections, $conflicts, $resolutions);
    }

}
