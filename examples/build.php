<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Assertions\Assertion;
use ConsolidatedWitchcraft\BindingEngine\Assertions\SourceContext;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictDetector;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolution;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\ConflictResolutionSet;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\ConflictResolutionDecisionEnum;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Enums\RelationshipCardinalityDirectionEnum;
use ConsolidatedWitchcraft\BindingEngine\Conflicts\Rules\RelationshipCardinalityConflictRule;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetArraySerializer;
use ConsolidatedWitchcraft\BindingEngine\Parser\Ast\SourceSpan;
use ConsolidatedWitchcraft\BindingEngine\Projection\ProjectionSet;
use ConsolidatedWitchcraft\BindingEngine\Projection\RelationshipProjection;
use ConsolidatedWitchcraft\BindingEngine\Vocabulary\Enums\BindingPayloadShapeEnum;

require dirname(__DIR__) . '/vendor/autoload.php';

$claims = [];
foreach (['letter' => 'steventon', 'register' => 'london'] as $document => $place) {
    $raw = "@relationship[type: born_in, subject: jane, object: $place](birthplace)";
    $assertion = new Assertion(
        bindingType: 'relationship',
        payloadShape: BindingPayloadShapeEnum::AttributeList,
        shorthandValue: null,
        attributes: ['type' => ['born_in'], 'subject' => ['jane'], 'object' => [$place]],
        label: 'birthplace',
        raw: $raw,
        sourceSpan: new SourceSpan(0, strlen($raw)),
        sourceContext: new SourceContext('archive', $document, 'r1', 'history', '1.0.0'),
    );
    $claims[] = new RelationshipProjection('born_in', 'jane', $place, 'birthplace', $assertion);
}
$projections = new ProjectionSet($claims);
$rule = new RelationshipCardinalityConflictRule('born_in', RelationshipCardinalityDirectionEnum::UniqueObjectPerSubject);
$conflicts = (new ConflictDetector([$rule]))->detect($projections);
$resolutions = new ConflictResolutionSet([
    new ConflictResolution($conflicts->first(), ConflictResolutionDecisionEnum::Deferred, note: 'Awaiting evidence'),
]);
$dataset = (new DatasetBuilder())->build($projections, $conflicts, $resolutions);
echo (new DatasetArraySerializer())->toJson($dataset), PHP_EOL;
