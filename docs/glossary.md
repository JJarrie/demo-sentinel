# docs/glossary.md — Redis / Sentinel / Cluster Terms

This glossary defines key terms used in this project and during the demo.  
Names in code (entities, DTOs, routes, etc.) should stay consistent with these definitions.

---

## 1. Redis basics

**Redis**  
An in‑memory data structure store commonly used as a cache, message broker, or key‑value database.

**Primary / Master**  
The main Redis instance that accepts **write** operations.  
Replicas copy data from this node.  
In older documentation and tools, the term *master* is often used; in this project we prefer “primary” in explanations, but in code we may still encounter `master` in Redis configuration or logs.

**Replica / Slave**  
A Redis instance that copies data from the primary asynchronously.  
Replicas can serve **read** requests and can be promoted to primary during failover.

**Replication**  
The process by which replicas continuously synchronize data from the primary.  
Redis replication is typically asynchronous: writes reach replicas slightly after they are written to the primary.

---

## 2. Redis Sentinel

**Redis Sentinel**  
A separate system/process that runs alongside Redis nodes to provide **high availability** by:
- Monitoring primaries and replicas.
- Detecting failures.
- Coordinating automatic failover.
- Acting as a configuration provider so clients can discover the current primary.

In a typical setup, several Sentinel processes run in parallel, forming a small distributed system.

**Sentinel node / Sentinel process**  
A single running instance of Sentinel.  
Sentinels talk to each other and to Redis nodes to:
- Check health.
- Agree when a primary is down.
- Elect a leader to perform failover.

**Monitored master**  
The Redis primary instance that a Sentinel configuration is “watching”.  
Sentinels are configured with one or more monitored masters (by name, host, port).

---

## 3. Down states and health checks

**Health check / Monitoring**  
Sentinels periodically ping Redis nodes and perform checks to see if they are reachable and behaving as expected.

**Subjectively Down (SDOWN)**  
A state where a **single** Sentinel believes a primary is down because its health checks are failing.  
This state is *local* to that Sentinel and does **not** trigger failover yet.

**Objectively Down (ODOWN)**  
A state where **enough Sentinels** agree that the primary is down (quorum reached).  
Only after a master is considered *objectively down* can a failover be initiated.

---

## 4. Quorum, majority and voting

**Quorum**  
The **minimum number of Sentinels** that must agree that the primary is not reachable before it is marked as objectively down and a failover can begin.
- Defined in Sentinel configuration for a monitored master.
- Example: with 3 Sentinels, a quorum of 2 means at least 2 Sentinels must see the master as down.

**Majority (of Sentinels)**  
The number of Sentinels representing a **majority** of all Sentinel nodes, typically `floor(N/2) + 1` where `N` is the total number of Sentinels.
- Used when electing a leader Sentinel to perform failover.
- Even if quorum is reached, the chosen leader must be authorized by a majority of Sentinels.

**Leader Sentinel**  
The Sentinel that is elected by its peers to **orchestrate failover** when a primary is considered objectively down.
- Chooses which replica becomes the new primary.
- Coordinates reconfiguration of other replicas and updates Sentinel state.

---

## 5. Failover and high availability

**Failover**  
The process, coordinated by Sentinels, by which:
1. The failing primary is detected and marked as down.
2. One replica is promoted to new primary.
3. Other replicas are reconfigured to replicate from the new primary.
4. Clients are redirected/updated to use the new primary.

**Automatic failover**  
Failover triggered and executed by Sentinels **without manual intervention**, after they detect a failure and reach quorum.

**High availability (HA)**  
The property of a system to remain operational despite failures.  
With Redis Sentinel, HA is achieved by combining replication (primary + replicas) with automatic failover.

---

## 6. Redis Cluster vs Sentinel

**Redis Sentinel (mode)**  
A high‑availability solution that builds on **primary‑replica** setups:
- Provides monitoring, failover, and configuration updates.
- Does *not* shard data: all data lives on a single primary (with replicas).
- Focus: **uptime and failover**, not horizontal scaling.

**Redis Cluster (mode)**  
A different deployment mode that provides **data sharding and horizontal scaling**:
- Splits the keyspace into hash slots distributed across multiple primaries.
- Each primary can have replicas for failover per shard.
- Focus: **scalability + availability**; more complex client behavior.

In this project/demo, we focus on **Redis Sentinel**, not Redis Cluster.

---

## 7. Demo‑specific concepts

These terms are used in this project’s domain model (see `docs/project.md`):

**RedisNode**  
Generic term for a Redis instance in the demo topology.  
Key attributes may include:
- `id` (logical identifier used in the UI and code)
- `role` (`primary` or `replica`)
- `host`, `port`
- `status` (e.g. `up`, `down`, `promoted`)

**SentinelNode**  
Represents a Sentinel process in the demo.  
Attributes similar to `RedisNode` but with `role = sentinel` and possibly additional metadata (e.g. whether it currently sees the primary as up or down).

**ClusterTopology**  
A model of the current state of the whole Redis+Sentinel setup:
- Which node is primary.
- Which nodes are replicas.
- Which Sentinels are monitoring the primary.
- Any known down nodes or ongoing failover.

**FailoverEvent**  
A record of a failover occurrence in the context of the demo:
- Timestamp(s) (start, end).
- Old primary.
- New primary.
- Reason (e.g. simulated master failure).
- Possibly details about quorum and leader election.

---

## 8. Failure scenarios (demo language)

To keep the demo vocabulary consistent:

**Simulated master failure**  
A scenario where the demo intentionally makes the primary unavailable (e.g. by stopping its container/process) in order to observe Sentinel detection and failover.

**Simulated replica failure**  
A scenario where one or more replicas are taken down to observe how Sentinel and replication behave (and how it affects failover options).

**Simulated sentinel failure**  
A scenario where one or more Sentinel processes are stopped:
- To illustrate impact on quorum and failover ability.
- To show how an insufficient number of Sentinels can block failover.

**Split‑brain (risk)**  
A situation (to be discussed in the talk, not necessarily fully simulated) where different parts of the system disagree on who the current primary is.  
Redis Sentinel’s quorum and majority rules are designed to reduce the risk of split‑brain.

---

## 9. Client and configuration concepts

**Sentinel‑aware client**  
A Redis client configured to talk to Sentinels to discover the current primary address, rather than using a fixed host/port.  
In this demo, Symfony may act as a Sentinel‑aware client when interacting with Redis.

**Service name (monitored master name)**  
A logical name used in Sentinel config to identify the monitored primary (e.g. `mymaster`).  
Clients often refer to this name when asking Sentinels for the current primary.

---

## 10. How to use this glossary in code and docs

- When naming classes, fields, and routes:
    - Prefer terms defined here (`primary`, `replica`, `Sentinel`, `quorum`, `failover`, etc.).
- When writing explanations in comments or docs:
    - Reuse these terms consistently to reduce confusion.
- If a new term becomes central to the project:
    - Add it here with a short, clear definition.

If in doubt between different names (e.g. *master* vs *primary*), this document should be treated as the single source of truth for vocabulary inside this repo.
