# AGENTS.md

## Purpose

Binding Engine Dataset provides portable semantic dataset construction for the BindingEngine ecosystem.

The package transforms semantic structures produced by upstream BindingEngine components into machine-readable datasets suitable for consumption by downstream applications.

This package is intentionally application-neutral.

It does not implement:

* domain models
* business logic
* truth resolution
* editorial workflows
* graph databases
* application-specific storage

Its purpose is to represent semantic information in a deterministic, provenance-aware dataset form.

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
Application
```

The package should be capable of representing:

* projections
* conflicts
* conflict resolutions
* provenance information

without making application-specific decisions.

---

# Design Principles

## Application Neutrality

This package must remain application-neutral.

Avoid introducing:

* CMS assumptions
* Worldbook assumptions
* game-specific concepts
* wiki-specific concepts
* database-specific concepts

The package should be reusable across many domains.

---

## Deterministic Behaviour

Given identical inputs:

* projections
* conflicts
* resolutions
* library versions

the same dataset should always be produced.

Deterministic output is considered a core requirement.

---

## Provenance Preservation

Datasets should preserve provenance whenever possible.

Applications should be able to determine:

* where information originated
* which assertion produced it
* which document supplied it
* which vocabulary version was used

Provenance should not be discarded merely for convenience.

---

## Explicit Modelling

Prefer explicit semantic structures over associative arrays.

Prefer:

```php
final readonly class DatasetNode
{
}
```

over:

```php
[
    'node' => ...
]
```

where practical.

The public API should be self-documenting through types.

---

## Immutability

Public model objects should be immutable.

Prefer:

```php
final readonly class DatasetNode
{
}
```

over mutable state.

Mutation should be represented through construction of new objects.

---

# Semantic Philosophy

BindingEngine treats authored content as semantic claims rather than objective truth.

Datasets should therefore preserve competing claims where appropriate.

For example:

```text
Source A:
sky_colour = blue

Source B:
sky_colour = grey
```

may legitimately coexist within the same dataset.

Conflict detection and resolution metadata may indicate disagreement, but datasets should not silently discard information.

---

# Scope

This package is responsible for:

* dataset construction
* dataset representation
* graph-like semantic structures
* provenance-aware semantic transport

This package is NOT responsible for:

* conflict detection
* conflict resolution policy
* inference
* reification
* canonical truth selection
* persistence
* querying
* indexing

Those concerns belong elsewhere.

---

# Quality Standards

Commits should not be made without running:

```bash
composer test
composer stan
```

PHPStan violations must be resolved before commit.

The repository prioritises:

* strict typing
* deterministic behaviour
* provenance preservation
* explicit modelling
* immutable structures

over implementation convenience.

---

# Development Guidance

When adding new functionality:

1. Prefer explicit model objects.
2. Preserve provenance whenever practical.
3. Avoid introducing application-specific assumptions.
4. Avoid hidden mutation.
5. Maintain deterministic output.
6. Keep the public API small and obvious.

When unsure:

> preserve information rather than discard it.

The BindingEngine ecosystem is designed around retaining semantic information and allowing downstream applications to make decisions later.
