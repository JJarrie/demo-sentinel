# Ticket 001 — Project bootstrap: architecture + Docker + tools

## Goal

Bootstrap the Redis Sentinel demo project with:

- A Symfony 8+ skeleton aligned with the Clean/Hexagonal architecture described in:
    - `AGENT.md`
    - `docs/architecture.md`
- A Docker setup for local development including:
    - PHP / Symfony app container
    - Redis stack for the demo:
        - 1 primary (master)
        - 2 replicas (slaves)
        - 3 Sentinel nodes
- The tooling defined in `docs/tools.md`:
    - php-cs-fixer (PSR-12 + custom rules)
    - PHPStan
    - Rector
    - PHPUnit
    - Symfony Panther

## Scope

1. Symfony project scaffolding
    - Create the Symfony 8+ skeleton (if not already created).
    - Ensure PHP version is set to 8.5+ in configuration (Docker and composer).
    - Prepare the base src/ structure according to `docs/architecture.md`:
        - `src/Domain/`
        - `src/Application/`
        - `src/Infrastructure/`
        - `src/UI/Http/`, `src/UI/Cli/`, `src/UI/Message/`

2. Docker setup
    - Add a `compose.yml` (or equivalent) with:
        - `app` service for the Symfony application.
        - Redis services:
            - `redis-primary`
            - `redis-replica-1`
            - `redis-replica-2`
        - Sentinel services:
            - `sentinel-1`
            - `sentinel-2`
            - `sentinel-3`
    - Provide basic Redis and Sentinel configuration files to:
        - Set up replication (replicas following the primary).
        - Configure Sentinels to monitor the primary and reach quorum with 3 Sentinels.
    - Ensure the app container can reach the Redis/Sentinel network.

3. Tooling setup (code quality)
    - Configure **php-cs-fixer** with a `.php-cs-fixer.php` file:
        - Base ruleset: `@PSR12`, `strict_param`, short arrays.
    - Configure **PHPStan** with `phpstan.neon(.dist)`:
        - Paths: `src/`, `tests/`
        - Symfony extension for PHPStan.
    - Configure **Rector** with `rector.php`:
        - At least a minimal config that can run without doing anything destructive initially.
    - Configure **PHPUnit** with `phpunit.dist.xml`:
        - Base suites (Unit/Integration/Functional) ready for later tests.
    - Configure **Panther**:
        - Install dependencies.
        - Add a basic Panther testsuite (even if empty to start).

4. Composer scripts
    - Add Composer scripts matching `docs/tools.md`:
        - `"cs:fix"`, `"cs:check"`, `"analyse"`, `"rector"`, `"test"`, `"test:panther"`.

## Out of scope (for this ticket)

- No business/domain logic yet (no RedisNode/SentinelNode entities).
- No use cases or controllers.
- No UI pages beyond default Symfony skeleton.

## Acceptance criteria

- `docker compose up` starts:
    - The Symfony app container.
    - One Redis primary, two replicas, three Sentinels configured for high availability.
- The Symfony container can connect to Redis.
- Running the following commands from the app container works:
    - `composer cs:check`
    - `composer analyse`
    - `composer test`
    - `composer test:panther` (even if no tests yet, the suite runs).
- The directory structure under `src/` matches `docs/architecture.md`.
- No code or config violates `AGENT.md` and the conventions in `docs/tools.md`.
