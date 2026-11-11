# Binding Engine Dataset

Build a portable record of what sources assert, where they disagree, and which decisions have been recorded about those disagreements. Supply already constructed projections and, optionally, the conflicts and resolutions produced upstream. Parsing, validation, detection, truth selection, persistence and querying belong to other layers.

## Installation and verification

In this repository, use PHP 8.4+ and run:

```sh
composer install
composer test
composer stan
composer php-cs:check
```

Dataset 0.1 requires Conflicts `^0.2.0`. The lock file tests Conflicts 0.2.0, Projection 0.1.1 and Assertions 0.1.1.

The BindingEngine packages are distributed through GitHub VCS repositories. Composer reads repository definitions from the consuming project's root configuration. Run these commands in that project to register the suite and install the stable Dataset release:

```sh
for package in parser vocabulary vocabulary-loader assertions projection conflicts dataset; do
    composer config "repositories.binding-engine-$package" vcs "https://github.com/consolidated-witchcraft/binding-engine-$package.git"
done
composer require 'consolidated-witchcraft/binding-engine-dataset:^0.1.0'
```

## Build and export

```php
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetBuilder;
use ConsolidatedWitchcraft\BindingEngine\Dataset\DatasetArraySerializer;

$dataset = (new DatasetBuilder())->build(
    projections: $projectionSet,
    conflicts: $conflictSet,
    resolutions: $resolutionSet,
);
$serializer = new DatasetArraySerializer();
$array = $serializer->serialize($dataset);
$json = $serializer->toJson($dataset);
```

Only the projection set is required. The readonly aggregate exposes `claims`, `claimGroups`, `conflicts` and `resolutions` as ordered maps. Each group's members reference the same Claim instances as the flat collection. Count a group with `count($group)`. The original Claim constructor and getters remain available. Supported claims additionally expose their occurrence ID and snapshotted evidence.

## Schema 1.0

An empty dataset exports as:

```json
{"schemaVersion":"1.0","claims":[],"claimGroups":[],"conflicts":[],"resolutions":[]}
```

[Full example JSON](examples/dataset.json) records two documents naming different birthplaces and a deferred decision. Reproduce it and trace each claim to its source using the standalone reader:

```sh
php examples/build.php > /tmp/birthplaces.json
php examples/read.php < /tmp/birthplaces.json
```

* **Claims.** Each entity asserts its identifier. Each relationship asserts its object. The builder's semantic key is the JSON encoding of the tuple `[entity, entityType, identifier]` or `[relationship, relationshipType, subject, object]`, with string elements. The upstream projection key and optional label are retained separately. Unsupported projection kinds raise DatasetException.
* **Evidence.** Each claim embeds the upstream projection serializer's fields, including the complete originating assertion, raw source, attributes or shorthand, label, source span, and source, document, revision and vocabulary context. The occurrence ID is the hexadecimal SHA-256 digest of the compact JSON tuple [claim key, value, canonical projection]. Sources, revisions and offsets distinguish repeated evidence. Identical snapshots cannot distinguish two occurrences with exactly the same provenance. Duplicate IDs, including hash collisions, fail construction.
* **Groups.** A supplied conflict identifies a slot through its subject key and field. Its group key is `slot:` followed by their JSON tuple. Only supplied candidates enter this group. Overlapping conflicts may reference a claim from several groups. Remaining occurrences group by `projection:` followed by the semantic claim key. Two different relationship objects therefore remain separate absent an explicit conflict. Labels never determine group membership.
* **Conflicts.** Each record includes type, severity, subject key, field, group key and all candidate value/claim-ID pairs. The conflict ID hashes the JSON tuple [type, severity, subjectKey, field, sorted candidates]. Equivalent separately constructed conflict instances resolve to the same ID. Duplicate conflicts, duplicate candidate pairs and references to absent claims are errors.
* **Resolutions.** Each record links to a conflict ID and carries the upstream decision, optional note and optional selected candidate value. An accepted value may match several occurrences. All those occurrences remain available. Deferred and manual-review decisions carry no selected value. Unknown conflicts, absent selected values in the candidate list, and multiple decisions for the same conflict fail construction.
* **Ordering and compatibility.** Maps within evidence are recursively sorted by string key, while lists retain their original order. Claims and conflict records sort by ID, groups by key, members by claim ID, candidates by their encoded [claimId, value] tuple and decisions by conflict ID. Compact JSON uses UTF-8 and unescaped Unicode and slashes. With the same serializer and library versions, permutations of unordered inputs yield identical bytes. New optional fields may appear within a schema major version. Changes to identity, required fields or their meaning require a new major version.
