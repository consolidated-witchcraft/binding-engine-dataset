# Binding Engine Dataset

Portable semantic dataset construction for the BindingEngine ecosystem.

Binding Engine Dataset transforms semantic structures produced by upstream BindingEngine components into machine-readable datasets suitable for consumption by downstream applications.

The package is intentionally application-neutral.

It does not implement:

* domain models
* business logic
* canonical truth selection
* editorial workflows
* graph databases
* persistence layers

Its purpose is to provide a deterministic, provenance-aware semantic dataset representation.

---

# Purpose

The BindingEngine ecosystem answers a sequence of increasingly semantic questions.

The parser answers:

> "What bindings exist in this document?"

The vocabulary layer answers:

> "Are those bindings semantically valid?"

The assertions layer answers:

> "What semantic claims does this document make?"

The projection layer answers:

> "What semantic structures do those claims describe?"

The conflicts layer answers:

> "Which semantic structures disagree?"

The dataset layer answers:

> "What machine-readable semantic dataset should downstream systems consume?"

---

# Architectural Position

Binding Engine Dataset sits downstream of:

```text
Parser
↓
Vocabulary
↓
Assertions
↓
Projection
↓
Conflicts
↓
Dataset
```

and upstream of:

```text
Applications
```

Applications remain responsible for:

* presentation
* querying
* storage
* domain modelling
* business logic
* truth policies

---

# Design Goals

## Application Neutrality

This package must remain reusable across many domains.

Avoid introducing assumptions about:

* worldbuilding tools
* wikis
* CMS systems
* RPG campaign managers
* graph databases
* knowledge bases

The package should represent semantic information rather than dictate how it is used.

---

## Deterministic Behaviour

Given identical:

* projections
* conflicts
* resolutions
* library versions

the same dataset should always be produced.

Deterministic output is a core requirement.

---

## Provenance Preservation

Datasets should preserve provenance whenever practical.

Downstream applications should be able to determine:

* where information originated
* which assertion produced it
* which document supplied it
* which vocabulary version was used

Information should not be discarded merely for convenience.

---

## Explicit Modelling

Prefer explicit immutable model objects over loosely typed arrays.

Prefer:

```php
final readonly class Claim
{
}
```

over:

```php
[
    'claim' => ...
]
```

where practical.

---

# Semantic Philosophy

BindingEngine treats authored content as semantic claims rather than objective truth.

For example:

```text
Document A:
sky_colour = blue

Document B:
sky_colour = grey
```

Both claims may legitimately exist within the same semantic dataset.

Conflict metadata may indicate disagreement.

Resolution metadata may indicate a preferred interpretation.

Neither requires information to be discarded.

---

# Current Scope

Current development is focused on modelling semantic datasets.

Initial concepts include:

* claims
* claim groups
* semantic datasets

The package does not currently attempt to provide:

* inference
* querying
* graph traversal
* graph storage
* canonical truth selection
* automatic conflict resolution

---

# Installation

```bash
composer require consolidated-witchcraft/binding-engine-dataset
```

---

# Planned Example Usage

```php
<?php

declare(strict_types=1);

use ConsolidatedWitchcraft\BindingEngine\Dataset\Claim;

$claim = new Claim(
    key: 'relationship:born_in:subject:jane-austen:object',
    value: 'steventon-hampshire',
    projection: $projection,
);
```

---

# Related Packages

| Package                                                  | Responsibility                                 |
| -------------------------------------------------------- | ---------------------------------------------- |
| consolidated-witchcraft/binding-engine-parser            | Parses binding syntax into AST structures      |
| consolidated-witchcraft/binding-engine-vocabulary        | Defines semantic vocabulary rules              |
| consolidated-witchcraft/binding-engine-vocabulary-loader | Loads vocabularies from JSON definitions       |
| consolidated-witchcraft/binding-engine-assertions        | Extracts provenance-aware semantic assertions  |
| consolidated-witchcraft/binding-engine-projection        | Projects assertions into semantic structures   |
| consolidated-witchcraft/binding-engine-conflicts         | Detects semantic conflicts between projections |
| consolidated-witchcraft/binding-engine-dataset           | Constructs portable semantic datasets          |

---

# Development

## Quality Standards

Commits should not be made without running:

```bash
composer test
composer stan
```

PHPStan violations should be resolved before commit.

The repository prioritises:

* strict typing
* deterministic behaviour
* provenance preservation
* immutable structures
* explicit semantic modelling

over implementation convenience.

---

# License

Licensed under the GNU Affero General Public License v3.0 or later (`AGPL-3.0-or-later`).
