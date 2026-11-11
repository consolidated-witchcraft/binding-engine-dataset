<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolution;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Interfaces\ConflictInterface;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Interfaces\ConflictSetInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionSetInterface;

final readonly class SemanticDataset
{
    public const string SCHEMA_VERSION = '1.0';

    /** @var array<string, Claim> */
    public array $claims;
    /** @var array<string, ClaimGroup> */
    public array $claimGroups;
    /** @var array<string, DatasetConflict> */
    public array $conflicts;
    /** @var array<string, DatasetResolution> */
    public array $resolutions;

    public function __construct(
        ProjectionSetInterface $projections,
        ?ConflictSetInterface $conflicts = null,
        ?ConflictResolutionSet $resolutions = null,
    ) {
        $claims = [];
        foreach (CollectionMembers::ofType($projections->getProjections(), ProjectionInterface::class) as $projection) {
            $claim = Claim::fromProjection($projection);
            $id = $claim->getId();
            if (isset($claims[$id])) {
                throw new DatasetException('Duplicate claim occurrence: ' . $id);
            }
            $claims[$id] = $claim;
        }
        ksort($claims, SORT_STRING);
        $this->claims = $claims;

        $records = [];
        $groups = [];
        $ungrouped = $claims;
        foreach (CollectionMembers::ofType($conflicts?->getConflicts() ?? [], ConflictInterface::class) as $conflict) {
            $record = new DatasetConflict($conflict);
            if (isset($records[$record->id])) {
                throw new DatasetException('Duplicate conflict: ' . $record->id);
            }
            $records[$record->id] = $record;
            foreach ($record->candidates as $candidate) {
                $id = $candidate['claimId'];
                $groups[$record->groupKey][$id] = $claims[$id]
                    ?? throw new DatasetException('Conflict references missing claim: ' . $id);
                unset($ungrouped[$id]);
            }
        }
        ksort($records, SORT_STRING);
        $this->conflicts = $records;
        foreach ($ungrouped as $id => $claim) {
            $groups['projection:' . $claim->getKey()][$id] = $claim;
        }
        ksort($groups, SORT_STRING);
        $claimGroups = [];
        foreach ($groups as $key => $members) {
            $claimGroups[$key] = new ClaimGroup($key, ...array_values($members));
        }
        $this->claimGroups = $claimGroups;

        $decisions = [];
        foreach (CollectionMembers::ofType($resolutions?->getResolutions() ?? [], ConflictResolution::class) as $resolution) {
            $id = (new DatasetConflict($resolution->getConflict()))->id;
            $record = $records[$id] ?? throw new DatasetException('Resolution references absent conflict: ' . $id);
            $value = $resolution->getSelectedCandidateValue();
            if ($value !== null && !in_array($value, array_column($record->candidates, 'value'), true)) {
                throw new DatasetException('Unknown selected candidate for conflict: ' . $id);
            }
            if (isset($decisions[$id])) {
                throw new DatasetException('Multiple resolutions for conflict: ' . $id);
            }
            $decisions[$id] = new DatasetResolution(
                conflictId: $id,
                decision: $resolution->getDecision(),
                selectedCandidateValue: $value,
                note: $resolution->getNote(),
            );
        }
        ksort($decisions, SORT_STRING);
        $this->resolutions = $decisions;
    }
}
