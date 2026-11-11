<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

final class DatasetArraySerializer
{
    /** @return array<string, mixed> */
    public function serialize(SemanticDataset $dataset): array
    {
        $claims = [];
        foreach ($dataset->claims as $id => $claim) {
            $claims[] = ['id' => $id, 'key' => $claim->getKey(), 'value' => $claim->getValue(),
                'projection' => $claim->evidence()];
        }
        $groups = [];
        foreach ($dataset->claimGroups as $group) {
            $groups[] = ['key' => $group->key, 'claimIds' => array_keys($group->claims)];
        }
        $conflicts = [];
        foreach ($dataset->conflicts as $conflict) {
            $conflicts[] = ['id' => $conflict->id, 'type' => $conflict->type, 'severity' => $conflict->severity,
                'subjectKey' => $conflict->subjectKey, 'field' => $conflict->field,
                'groupKey' => $conflict->groupKey, 'candidates' => $conflict->candidates];
        }
        $resolutions = [];
        foreach ($dataset->resolutions as $resolution) {
            $resolutions[] = [
                'conflictId' => $resolution->conflictId,
                'decision' => $resolution->decision->value,
                'selectedCandidateValue' => $resolution->selectedCandidateValue,
                'note' => $resolution->note,
            ];
        }
        return ['schemaVersion' => SemanticDataset::SCHEMA_VERSION, 'claims' => $claims,
            'claimGroups' => $groups, 'conflicts' => $conflicts, 'resolutions' => $resolutions];
    }

    public function toJson(SemanticDataset $dataset): string
    {
        return Portable::json($this->serialize($dataset));
    }
}
