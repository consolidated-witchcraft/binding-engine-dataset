<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum;

final readonly class DatasetResolution
{
    public function __construct(
        public string $conflictId,
        public ConflictResolutionDecisionEnum $decision,
        public ?string $selectedCandidateValue,
        public ?string $note,
    ) {
        Portable::json([$note]);
    }
}
