# Ticket 002 — Domain + first use case: GetClusterTopology

## Goal

Introduce the initial Domain and Application structure for the Redis Sentinel demo, and expose a first use case to retrieve the current cluster topology.

This ticket focuses on:
- Basic Domain modelling (RedisNode, SentinelNode, ClusterTopology).
- A `GetClusterTopology` use case in the Application layer.
- A simple HTTP endpoint that returns the topology as JSON.

No real Redis/Sentinel integration yet: infrastructure can be stubbed.

---

## Scope

1. Domain model (Sentinel demo)

Create a first domain context under `src/Domain/SentinelDemo/` with:

- `RedisNode` value object:
    - Fields (strictly typed), e.g.:
        - `id` (string or dedicated `RedisNodeId`).
        - `role` (enum or value object: `primary` / `replica`).
        - `host` (string).
        - `port` (int).
        - `status` (enum/value object: `up`, `down`, `promoted`, etc.).
    - Behavior:
        - Simple accessor methods.
        - Optionally static factories to create primary/replica nodes.

- `SentinelNode` value object:
    - Fields:
        - `id` (string or dedicated `SentinelNodeId`).
        - `host` (string).
        - `port` (int).
        - `status` (enum: `up`, `down`).
    - Simple accessor methods.

- `ClusterTopology` aggregate (or entity):
    - Fields:
        - `primary` (RedisNode|null).
        - `replicas` (list of RedisNode).
        - `sentinels` (list of SentinelNode).
        - Optionally: `lastFailoverAt` (DateTimeImmutable|null).
    - Behavior:
        - Helper methods such as `hasPrimary()`, `getReplicaIds()`, etc.
    - No framework or infrastructure dependencies.

Types and names must be consistent with `docs/glossary.md`.

2. Application use case: GetClusterTopology

Under `src/Application/SentinelDemo/GetClusterTopology/` create:

- `GetClusterTopologyQuery` (input DTO, can be empty for now).
- `GetClusterTopologyResponse` (output DTO) containing:
    - A representation of the primary (id, role, host, port, status).
    - A list of replicas.
    - A list of sentinels.
- `GetClusterTopologyHandler` (or `GetClusterTopologyUseCase`):
    - Public method `__invoke(GetClusterTopologyQuery $query): GetClusterTopologyResponse`.
    - For now, it should rely on a **port** (interface) to fetch the current topology.

Define an Application‑level port:

- `ClusterTopologyProvider` interface (location: Application or Domain, as per `AGENT.md` and `docs/architecture.md`), with method:
    - `getCurrentTopology(): ClusterTopology`.

3. Infrastructure stub implementation

Create a temporary, in‑memory implementation of `ClusterTopologyProvider` in `src/Infrastructure/SentinelDemo/`:

- For now, it can return a **hard‑coded** `ClusterTopology` instance with:
    - 1 primary node.
    - 2 replica nodes.
    - 3 sentinel nodes.
- This implementation will later be replaced by a real Redis/Sentinel adapter in another ticket.

Wire this implementation as the default service for `ClusterTopologyProvider` in the Symfony service container (service configuration according to project conventions).

4. HTTP endpoint

Under `src/UI/Http/Controller/SentinelDemo/` create a controller, e.g. `ClusterTopologyController`:

- Route (example, adapt to `docs/conventions.md`):
    - `GET /api/cluster/topology`
- Controller:
    - Injects the `GetClusterTopologyHandler` (or use case service).
    - Creates a `GetClusterTopologyQuery`.
    - Calls the handler and maps the `GetClusterTopologyResponse` to JSON according to `docs/conventions.md`:
        - Enveloppe (flat or `data`/`meta`) as defined there.
        - Field names consistent with the glossary (`primary`, `replicas`, `sentinels`).

No authentication/authorization for now unless required by the project.

---

## Out of scope

- Real integration with live Redis / Sentinels (no actual Redis commands).
- Failure simulation and failover events.
- UI (HTML/JS) layer beyond the raw JSON endpoint.

These will be handled in later tickets.

---

## Acceptance criteria

- Domain classes exist under `src/Domain/SentinelDemo/` and are:
    - Strictly typed.
    - Free from Symfony/Doctrine dependencies.
    - Named consistently with `docs/glossary.md`.

- The Application use case exists under `src/Application/SentinelDemo/GetClusterTopology/` with:
    - `GetClusterTopologyQuery`, `GetClusterTopologyResponse`, `GetClusterTopologyHandler` (or `UseCase`).
    - A `ClusterTopologyProvider` port defined and used.

- A stub implementation of `ClusterTopologyProvider` exists in `src/Infrastructure/SentinelDemo/` and returns a hard‑coded topology (1 primary, 2 replicas, 3 sentinels).

- A `GET /api/cluster/topology` endpoint exists in `src/UI/Http/Controller/SentinelDemo/ClusterTopologyController.php` that:
    - Uses the use case.
    - Returns JSON that respects `docs/conventions.md`.

- Code follows the architectural rules from `AGENT.md` and `docs/architecture.md` (Clean/Hexagonal).
- Code style and typing are consistent with `docs/tools.md` (PSR‑12, strict typing).
