# docs/project.md — Redis Sentinel Demo

This project is a **demo application** used as a support for a talk/presentation about **Redis Sentinel**.

Its main goal is to provide a **visual, interactive way** to understand:

- How Redis Sentinel monitors a Redis master and replicas.
- How quorum and voting work.
- How failover is triggered and how a slave is promoted to master.

The stack for the demo is:

- 1 Redis master
- 2 Redis replicas (slaves)
- 3 Redis Sentinels

---

## 1. Business / demo goals

The application is **not** a real business app. It is a **teaching tool**.

Goals:

1. **Visualize the Redis Sentinel topology**
    - Display an overview of the cluster in the browser:
        - Master node.
        - Replica nodes.
        - Sentinel nodes.
    - Show each node’s current role and status (e.g. `master`, `slave`, `down`, `promoted`).

2. **Simulate failures and observe failover**
    - Provide UI buttons/actions to:
        - Simulate the master going down.
        - Simulate replicas or sentinels going down.
    - Show how:
        - Sentinels detect a failure.
        - Sentinels reach quorum and elect a leader for failover.
        - A replica is promoted to master.
        - Other nodes update their view of the master.

3. **Explain Sentinel concepts**
    - Make it easy to illustrate:
        - `subjectively down` vs `objectively down`.
        - Quorum.
        - Leader election among Sentinels.
        - Failover steps from “master down” to “new master”.

The focus is **observability and understanding**, not production‑grade configuration.

---

## 2. High‑level functional scope

From a feature point of view, the demo app should enable:

- A **dashboard page** that:
    - Shows the current Redis architecture:
        - Master and replicas.
        - Sentinels.
    - Shows key metrics and state, e.g.:
        - Which node is master.
        - Replication state.
        - Sentinel view of the master and last failover.
        - Optional: sample metrics like key counts or basic health.

- A set of **controls** (buttons / actions) to:
    - Trigger a simulated master failure (e.g. stop master container/process).
    - Restart the master/replicas/sentinels.
    - Optionally trigger other failure scenarios (e.g. sentinels down to break quorum).

- A **timeline / event log** view (even simple) to:
    - Show when Sentinels mark a master as down.
    - Show when a new master is elected.
    - Show when failover completes.

The UI does not need to be complex, but it must clearly reflect the Sentinel behavior humans can talk about during the presentation.

---

## 3. Technical boundaries and assumptions

- The project is primarily an **API + simple UI**:
    - Backend: Symfony 8+ (API endpoints and orchestration).
    - UI: basic web interface enough to visualize topology and trigger actions.
- Redis is managed outside Symfony (e.g. Docker compose, local services) but:
    - Symfony code can:
        - Query the cluster state.
        - Call scripts/commands to simulate failures (e.g. stopping containers).
- Performance and security are **not** the main focus:
    - The project is meant for local/demo environments.
    - However, code structure and architecture must remain clean and maintainable.

---

## 4. Domain and context definition

For the purposes of this demo, we can think of a single domain context:

- **Context name**: `SentinelDemo` (or similar, e.g. `Cluster`).
- Main domain concepts:
    - `RedisNode`:
        - Represents a Redis instance (master or replica).
        - Has attributes like `id`, `role`, `host`, `port`, `status`.
    - `SentinelNode`:
        - Represents a Sentinel process.
        - Has attributes like `id`, `host`, `port`, `status`.
    - `ClusterTopology`:
        - Represents the current state of the cluster:
            - Which node is master.
            - Which nodes are replicas.
            - Which Sentinels are monitoring the master.
    - `FailoverEvent`:
        - Represents a failover occurrence:
            - When it started and finished.
            - Old master.
            - New master.
            - Reason (simulated failure type).

The **Domain** should focus on these concepts and operations like:

- “Describe the current topology”.
- “Record a failover event”.
- “Simulate a failure scenario” (abstracted as a domain operation, even if implemented via scripts in Infrastructure).

---

## 5. Application layer responsibilities

The **Application** layer is responsible for:

- Use cases such as:
    - `GetClusterTopology` — returns the current topology (master, replicas, sentinels).
    - `SimulateMasterFailure` — triggers a master failure scenario.
    - `RestartNode` — restarts a given node.
    - `ListFailoverEvents` — lists recorded failover events for the UI.

- Interacting with:
    - Domain model (topology, events).
    - Ports that:
        - Read the real cluster state (from Redis/Sentinel, logs, or a monitoring script).
        - Trigger failure simulation (e.g. calling Docker or local scripts).

---

## 6. Infrastructure integration

The **Infrastructure** layer will provide:

- Adapters for interacting with:
    - Redis and Sentinel:
        - Querying current master and replicas.
        - Getting Sentinel info (quorum, votes, down state).
    - The environment that simulates failures:
        - Docker commands.
        - Local scripts.
        - Any simple wrapper that starts/stops nodes.

- Data storage (if needed):
    - Optional persistence for `FailoverEvent` history (e.g. SQLite/PostgreSQL).
    - Or purely in‑memory / ephemeral if the demo doesn’t require permanent storage.

The exact implementation details (e.g., using CLI calls, Docker APIs, or direct Redis commands) are intentionally left flexible so they can be refined according to the presentation setup.

---

## 7. UI expectations

The UI is mainly a **dashboard**:

- Show the nodes in a visual way (at least a simple list or grid):
    - Master node highlighted.
    - Replica nodes with their role and status.
    - Sentinel nodes with their status.

- Expose controls:
    - Buttons or actions to:
        - “Simulate master failure”.
        - “Restart master”.
        - “Simulate replica failure”.
        - “Restart replica”.
        - “Simulate sentinel failure” (optional).
        - “Restart sentinel” (optional).

- Show event logs:
    - A simple list/table of failover events (time, old master, new master).
    - Maybe display “quorum reached” / “leader elected” as messages for explanation.

The UI does not need complex styling; clarity for the audience is more important.

---

## 8. Non‑goals

The demo **does not** aim to:

- Provide a generic production management console for Redis Sentinel.
- Implement advanced security, authentication, or authorization.
- Handle multi‑tenant or multi‑cluster management.
- Optimize for extreme performance or very large data volumes.

It should remain:

- Simple enough to explain in a talk.
- Clean enough architecturally to be a good example of Symfony + Clean/Hexagonal practices.

---

## 9. How this project interacts with the global docs

- `AGENT.md` defines global rules (Clean/Hexagonal, Git workflow, tools).
- `docs/architecture.md` describes how the Sentinel demo is mapped to:
    - Domain (`SentinelDemo` context).
    - Application (use cases).
    - Infrastructure (Redis/Sentinel and simulation adapters).
    - UI (HTTP controllers for the dashboard).
- `docs/conventions.md` defines:
    - Class naming (`*Handler`, `*Dto`, etc.).
    - API URL patterns (e.g. `/api/cluster`, `/api/failover/simulate`).
    - JSON response formats (for the dashboard API).
- `docs/tools.md` and `docs/workflow.md` apply as‑is to this demo.

This project is meant to be a **reference implementation** that demonstrates both Redis Sentinel behaviors and the architectural practices defined in the documentation.
