<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Assertions\Assertion;
use ConsolidatedWitchcraft\BindingEngine\Assertions\SourceContext;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictDetector;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolution;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum as Decision;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\RelationshipCardinalityDirectionEnum as Direction;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Rules\RelationshipCardinalityConflictRule;
use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;
use ConsolidatedWitchcraft\BindingEngine\Dataset\ClaimGroup;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetArraySerializer;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetException;
use ConsolidatedWitchcraft\BindingEngine\Parser\Ast\SourceSpan;
use ConsolidatedWitchcraft\BindingEngine\Projection\EntityProjection;
use ConsolidatedWitchcraft\BindingEngine\Projection\Interfaces\ProjectionInterface;
use ConsolidatedWitchcraft\BindingEngine\Projection\ProjectionSet;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;
use ConsolidatedWitchcraft\BindingEngine\Vocabulary\Enums\BindingPayloadShapeEnum as Shape;

function birthplace(string $place, string $document = 'letter', string $revision = 'r1', int $offset = 0, bool $reverse = false): RelationshipProjection
{
    $attributes = ['type' => ['born_in'], 'subject' => ['jane'], 'object' => [$place]];
    $raw = "@relationship[type: born_in, subject: jane, object: $place](birthplace)";
    return new RelationshipProjection('born_in', 'jane', $place, 'birthplace', new Assertion(
        'relationship',
        Shape::AttributeList,
        null,
        $reverse ? array_reverse($attributes, true) : $attributes,
        'birthplace',
        $raw,
        new SourceSpan($offset, $offset + strlen($raw)),
        new SourceContext('archive', $document, $revision, 'history', '1.0.0'),
    ));
}

function detectBirthplaces(ProjectionSet $set): ConflictSet
{
    return (new ConflictDetector([new RelationshipCardinalityConflictRule(
        'born_in',
        Direction::UniqueObjectPerSubject,
    )]))->detect($set);
}

it('exports empty collections as portable JSON lists', function () {
    $dataset = (new DatasetBuilder())->build(new ProjectionSet([]));
    expect((new DatasetArraySerializer())->toJson($dataset))
        ->toBe('{"schemaVersion":"1.0","claims":[],"claimGroups":[],"conflicts":[],"resolutions":[]}');
});

it('keeps entity labels, shorthand and complete source evidence', function () {
    $raw = '@person[jane](Jane)';
    $source = new Assertion(
        'person',
        Shape::Shorthand,
        'jane',
        [],
        'Jane',
        $raw,
        new SourceSpan(0, strlen($raw)),
        new SourceContext('archive', 'letter', 'r1', 'history', '1.0.0')
    );
    $dataset = (new DatasetBuilder())->build(new ProjectionSet([new EntityProjection('person', 'jane', 'Jane', $source)]));
    $row = (new DatasetArraySerializer())->serialize($dataset)['claims'][0];
    expect($row['value'])->toBe('jane')->and($row['projection']['label'])->toBe('Jane');
    expect($row['projection']['originatingAssertion'])->toEqual([
        'raw' => $raw, 'label' => 'Jane', 'bindingType' => 'person', 'shorthandValue' => 'jane',
        'attributes' => [], 'payloadShape' => 'shorthand', 'sourceSpan' => ['start' => 0, 'end' => strlen($raw)],
        'sourceContext' => ['sourceId' => 'archive', 'documentId' => 'letter', 'revisionId' => 'r1',
            'vocabularyIdentifier' => 'history', 'vocabularyVersion' => '1.0.0'],
    ]);
    expect(fn () => $dataset->claims = [])->toThrow(Error::class);
});

it('preserves every occurrence for each upstream decision', function (Decision $decision) {
    $rows = [birthplace('bath'), birthplace('bath', 'register'), birthplace('bath', revision: 'r2'),
        birthplace('bath', offset: 90), birthplace('london'), birthplace('steventon')];
    $set = new ProjectionSet($rows);
    $conflicts = detectBirthplaces($set);
    $selected = $decision === Decision::AcceptedCandidate ? 'bath' : null;
    $resolutions = new ConflictResolutionSet([new ConflictResolution($conflicts->first(), $decision, $selected, 'editor')]);
    $builder = new DatasetBuilder();
    $dataset = $builder->build($set, $conflicts, $resolutions);
    $serializer = new DatasetArraySerializer();
    $data = $serializer->serialize($dataset);
    expect(json_decode($serializer->toJson($dataset), true, flags: JSON_THROW_ON_ERROR))->toBe($data);
    expect($data['claims'])->toHaveCount(6)->and($data['claimGroups'])->toHaveCount(1);
    $ids = array_column($data['claims'], 'id');
    expect($data['claimGroups'][0]['claimIds'])->toBe($ids);
    $conflict = $data['conflicts'][0];
    expect(array_column($conflict['candidates'], 'claimId'))->toBe($ids);
    expect($data['resolutions'])->toBe([['conflictId' => $conflict['id'], 'decision' => $decision->value,
        'selectedCandidateValue' => $selected, 'note' => 'editor']]);
    $rows[0] = birthplace('bath', reverse: true);
    $reversed = new ProjectionSet(array_reverse($rows));
    expect($serializer->toJson($builder->build($reversed, detectBirthplaces($reversed), $resolutions)))
        ->toBe($serializer->toJson($dataset));
})->with(Decision::cases());

it('groups only explicit conflicts and supports unresolved disagreement', function () {
    $set = new ProjectionSet([birthplace('bath'), birthplace('london')]);
    $builder = new DatasetBuilder();
    expect($builder->build($set)->claimGroups)->toHaveCount(2);
    $dataset = $builder->build($set, detectBirthplaces($set));
    expect($dataset->conflicts)->toHaveCount(1)->and($dataset->resolutions)->toBeEmpty();
});

it('rejects missing evidence, duplicate identities and invalid decisions', function () {
    $a = birthplace('bath');
    $set = new ProjectionSet([$a, birthplace('london')]);
    $conflicts = detectBirthplaces($set);
    $conflict = $conflicts->first();
    $decision = new ConflictResolution($conflict, Decision::Deferred);
    $builder = new DatasetBuilder();
    expect(fn () => $builder->build(new ProjectionSet([$a, $a])))->toThrow(DatasetException::class, 'Duplicate claim');
    expect(fn () => $builder->build(new ProjectionSet([$a]), $conflicts))->toThrow(DatasetException::class, 'missing claim');
    expect(fn () => $builder->build($set, new ConflictSet([$conflict, $conflict])))->toThrow(DatasetException::class, 'Duplicate conflict');
    expect(fn () => $builder->build($set, null, new ConflictResolutionSet([$decision])))->toThrow(DatasetException::class, 'absent conflict');
    expect(fn () => $builder->build($set, $conflicts, new ConflictResolutionSet([
        new ConflictResolution($conflict, Decision::AcceptedCandidate, 'oxford'),
    ])))->toThrow(DatasetException::class, 'Unknown selected');
    expect(fn () => $builder->build($set, $conflicts, new ConflictResolutionSet([
        $decision, new ConflictResolution($conflict, Decision::ManualReviewRequired),
    ])))->toThrow(DatasetException::class, 'Multiple resolutions');
});

it('validates claims, group membership and supported projections', function () {
    $p = birthplace('bath');
    $claim = Claim::fromProjection($p);
    expect(fn () => new Claim(' ', 'v', $p))->toThrow(DatasetException::class);
    expect(fn () => new Claim('key', '', $p))->toThrow(DatasetException::class);
    expect(fn () => $claim->key = 'other')->toThrow(Error::class);
    expect(fn () => new ClaimGroup('key'))->toThrow(DatasetException::class);
    expect(fn () => new ClaimGroup('', $claim))->toThrow(DatasetException::class);
    expect(fn () => new ClaimGroup('key', $claim, $claim))->toThrow(DatasetException::class);
    expect(fn () => new ClaimGroup('key', $p))->toThrow(TypeError::class);
    expect(new ClaimGroup('key', $claim))->toHaveCount(1);
    $custom = Mockery::mock(ProjectionInterface::class);
    $custom->shouldReceive('getProjectionType')->andReturn('custom');
    expect(fn () => (new DatasetBuilder())->build(new ProjectionSet([$custom])))->toThrow(DatasetException::class, 'Unsupported projection');
});

it('rejects evidence that cannot be encoded as portable JSON', function () {
    expect(fn () => Claim::fromProjection(birthplace("\xff")))->toThrow(DatasetException::class, 'Invalid portable dataset');
});

it('diagnoses invalid upstream collection members', function () {
    $builder = new DatasetBuilder();
    $empty = new ProjectionSet([]);
    expect(fn () => $builder->build(new ProjectionSet([null])))->toThrow(DatasetException::class);
    expect(fn () => $builder->build($empty, new ConflictSet(['invalid'])))->toThrow(DatasetException::class);
    expect(fn () => $builder->build($empty, null, new ConflictResolutionSet([false])))->toThrow(DatasetException::class);
});

it('preserves both slot memberships when cardinality rules overlap', function () {
    $jane = birthplace('bath');
    $other = new RelationshipProjection('born_in', 'alex', 'bath', null, $jane->getOriginatingAssertion());
    $set = new ProjectionSet([$jane, birthplace('london'), $other]);
    $rules = [
        new RelationshipCardinalityConflictRule('born_in', Direction::UniqueObjectPerSubject),
        new RelationshipCardinalityConflictRule('born_in', Direction::UniqueSubjectPerObject),
    ];
    $builder = new DatasetBuilder();
    $dataset = $builder->build($set, (new ConflictDetector($rules))->detect($set));
    expect($dataset->claims)->toHaveCount(3)->and($dataset->claimGroups)->toHaveCount(2);
    $id = Claim::fromProjection($jane)->getId();
    foreach ($dataset->claimGroups as $group) {
        expect($group->claims[$id])->toBe($dataset->claims[$id]);
    }
    $reversed = $builder->build($set, (new ConflictDetector(array_reverse($rules)))->detect($set));
    $serializer = new DatasetArraySerializer();
    expect($serializer->toJson($reversed))->toBe($serializer->toJson($dataset));
});

it('distinguishes semantic identity from evidence occurrence identity', function (): void {
    $first = birthplace('bath');
    $equivalent = birthplace('bath', reverse: true);
    $otherSource = birthplace('bath', document: 'register');

    $firstClaim = Claim::fromProjection($first);
    $otherClaim = Claim::fromProjection($otherSource);
    expect($first->getProjectionKey()->getValue())->toBe($otherSource->getProjectionKey()->getValue());
    expect($firstClaim->getKey())->toBe($otherClaim->getKey());
    expect($firstClaim->getId())->not->toBe($otherClaim->getId());
    expect($firstClaim->getId())->toBe(Claim::fromProjection($equivalent)->getId());

    $builder = new DatasetBuilder();
    $dataset = $builder->build(new ProjectionSet([$first, $otherSource]));
    expect($dataset->claims)->toHaveCount(2);
    expect($dataset->claimGroups)->toHaveCount(1);
    expect(fn () => $builder->build(new ProjectionSet([$first, $equivalent])))
        ->toThrow(DatasetException::class, 'Duplicate claim occurrence');
});
