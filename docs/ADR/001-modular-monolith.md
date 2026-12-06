# ADR-001: Почему архитектура модульный монолит со слоями

## Status
Accepted

## Context
The project demonstrates many technologies (queues, event streaming, analytics storage).
It is developed by one person in short iterations and must be easy to run locally.

## Decision
Build a single Symfony application split into modules (Order, Catalog, Payment, ...).
Each module has layers: Domain, Application, Infrastructure, UI.
Modules communicate through interfaces and domain events, not through each other's internals.
Queue and Kafka consumers run as separate processes from the same codebase.

## Consequences
+ One repository, one deploy, simple local setup, easy refactoring.
+ Clear boundaries make it possible to extract a module into a service later.
- Boundaries are enforced by discipline, not by the network (can be checked later with Deptrac).
- All modules share one codebase and release cycle.

## Alternatives considered
Microservices from the start: rejected, too much operational overhead for the goals of the project.
