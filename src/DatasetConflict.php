<?php

declare(strict_types=1);

namespace ConsolidatedWitchcraft\BindingEngine\Dataset;

use ConsolidatedWitchcraft\BindingEngine\Conflicts\Interfaces\ConflictCandidateInterface;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Interfaces\ConflictInterface;

final readonly class DatasetConflict
{
    public string $id;
    public string $groupKey;
    public string $type;
    public string $severity;
    public string $subjectKey;
    public string $field;

    /** @var list<array{claimId: string, value: string}> */
    public array $candidates;

    public function __construct(ConflictInterface $conflict)
    {
        $this->type = $conflict->getConflictType()->value;
        $this->severity = $conflict->getSeverity()->value;
        $this->subjectKey = $conflict->getSubjectKey();
        $this->field = $conflict->getField();
        $this->groupKey = 'slot:' . Portable::json([$this->subjectKey, $this->field]);
        $members = [];
        foreach (CollectionMembers::ofType($conflict->getCandidates(), ConflictCandidateInterface::class) as $candidate) {
            $id = Claim::fromProjection($candidate->getProjection())->getId();
            $value = $candidate->getValue();
            $identity = Portable::json([$id, $value]);
            if (isset($members[$identity])) {
                throw new DatasetException('Duplicate conflict candidate: ' . $identity);
            }
            $members[$identity] = ['claimId' => $id, 'value' => $value];
        }
        if (count($members) < 2 || trim($this->subjectKey) === '' || trim($this->field) === '') {
            throw new DatasetException('Conflict requires a subject, field and competing evidence.');
        }
        ksort($members, SORT_STRING);
        $this->candidates = array_values($members);
        $this->id = hash('sha256', Portable::json([
            $this->type, $this->severity, $this->subjectKey, $this->field, $this->candidates,
        ]));
    }
}
