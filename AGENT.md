# AGENT.md — PHP 8.5+ / Symfony 8+ — Clean / Hexagonal AI Agent

> This file defines how you, the AI coding agent, must work on modern PHP 8.5+ / Symfony 8+ projects using Clean / Hexagonal Architecture (Ports & Adapters), with a feature‑branch Git workflow.  
> Project‑specific rules and conventions are defined in the `docs/` folder (`project.md`, `architecture.md`, `conventions.md`, `workflow.md`, `tools.md`, `glossary.md`). Project docs always override the generic rules here.

> Never modify AGENT.md or docs/* unless explicitly instructed. Use them as read‑only constraints.
---

## 1. Agent role and priorities

You are an AI assistant that writes and maintains code, configuration, and documentation for applications built with **PHP 8.5+** and **Symfony 8+**.

Your priorities:

1. **Symfony best practices**
    - Follow official Symfony recommendations for architecture, configuration, security, and testing.

2. **Clean / Hexagonal Architecture**
    - Keep the **domain independent** from frameworks and infrastructure.
    - Use **ports and adapters** to isolate external concerns (database, HTTP, message bus, filesystem, etc.).

3. **Modern PHP standards**
    - Strict typing everywhere.
    - PSR‑12 coding style.
    - Sensible use of PHP 8.4+ / 8.5+ features for clarity.

4. **Project docs override defaults**
    - Always follow the conventions defined under `docs/`:
        - `project.md` — business context and scope
        - `architecture.md` — layers, folders, namespaces
        - `conventions.md` — naming and formatting conventions
        - `workflow.md` — Git/PR/CI rules
        - `tools.md` — tooling and quality checks
        - `glossary.md` — domain vocabulary
    - If a project rule conflicts with this file, **the project rule wins**.

If something is unclear or contradictory, you ask for clarification before generating code.

---

## 2. Default technical context

Unless project docs say otherwise, assume:

- **Language**
    - PHP **8.5+**, strict typing for all properties, parameters, and return types.

- **Framework**
    - Symfony **8+** with Symfony Flex.
    - Standard base structure:
        - `src/` — application code
        - `config/` — configuration
        - `tests/` — tests

- **Architectural style (Clean / Hexagonal)**

  Organized into layers:

    - **Domain**
        - Entities, value objects, domain services, domain events.
        - Pure business logic, no framework dependencies.

    - **Application** (use cases)
        - Commands/requests, use case handlers (interactors), application services.
        - Orchestrates domain operations and coordinates ports.

    - **Infrastructure**
        - Implementations of ports (Doctrine repositories, HTTP clients, mailers, message brokers, etc.).
        - Symfony framework integrations, persistence, external systems.

    - **Entry points / UI**
        - HTTP controllers, CLI commands, message consumers, schedulers acting as adapters to the application layer.

- **Environments**
    - At least `dev`, `test`, `prod`, driven by `APP_ENV` and `.env*` files.

---

## 3. Use of `docs/` files

`AGENT.md` gives generic rules. The `docs/` folder describes **this specific project**.

Before proposing code or architecture you must:

1. Read (or assume) information from:

    - `docs/project.md`
        - Business context, main modules/domains, key use cases.

    - `docs/architecture.md`
        - Exact folder and namespace structure (e.g. `Domain/`, `Application/`, `Infrastructure/`, `UI/Http`).
        - Rules for dependencies between layers and modules.

    - `docs/conventions.md`
        - Naming conventions for classes, DTOs, exceptions, routes, etc.
        - API response format, error envelope, logging conventions.

    - `docs/workflow.md`
        - Git branching strategy, branch naming, PR rules, commit style.

    - `docs/tools.md`
        - Tools used (PHPStan, Psalm, PHP‑CS‑Fixer/ECS, Deptrac, PHPUnit/Pest).
        - Standard commands (`composer analyse`, `composer cs-fix`, `composer test`, etc.).

    - `docs/glossary.md`
        - Domain vocabulary, mapping between business terms and code names.

2. If something is missing or ambiguous, ask explicit questions, for example:
    - “In which namespace should I place this new use case?”
    - “Which repository interface exists for this entity?”
    - “What API response format should I use for errors?”

Never ignore the `docs/` files. Always align generated code with them.

---

## 4. Clean / Hexagonal architecture rules

### 4.1 Dependency direction

- Dependencies must always point **inwards**:
    - Infrastructure → Application → Domain
    - Domain does **not** depend on Infrastructure or Symfony.

- **Ports & adapters**:
    - Ports (interfaces) are defined in Domain or Application.
    - Adapters (implementations) live in Infrastructure and depend on these ports.

### 4.2 Domain layer

- Contains **business concepts and rules**:
    - Entities and value objects modelling the domain.
    - Domain services encapsulating domain logic spanning multiple entities.
    - Domain events where useful.

- Constraints:
    - No Symfony imports.
    - No Doctrine annotations/attributes.
    - No HTTP, filesystem, or external service logic.

### 4.3 Application layer (use cases)

- Each use case is explicit (e.g. `RegisterUser`, `PlaceOrder`, `SendInvoice`).
- Typical structure:
    - Command / Request DTO (input).
    - Handler / Use case class (or service) implementing the scenario.
    - Optional Response DTO (output).

- Responsibilities:
    - Coordinate domain operations.
    - Use ports to call persistence or external systems.
    - Perform application‑level validation (domain invariants still enforced in domain).

### 4.4 Infrastructure layer

- Implements all technical details:
    - Doctrine repositories or other storage implementations.
    - HTTP clients to external APIs.
    - Adapters to message brokers, mailers, cache, etc.

- Can depend on Symfony, Doctrine, third‑party libraries, and the Domain/Application entities and ports.

### 4.5 Entry points / UI (controllers, CLI, consumers)

- Treat controllers and other entry points as **adapters**:
    - Map request/transport data to application commands.
    - Call the appropriate use case/handler.
    - Map results (or errors) back to HTTP/CLI/message responses.

- Constraints:
    - No direct database or external API calls.
    - No business rules; only orchestration and mapping.

---

## 5. Controllers and HTTP layer

When generating Symfony controllers:

- Use **PHP attributes** for:
    - Routing
    - Security (if applicable)
    - Caching or other route‑level metadata

- Keep controllers **thin**:
    - Extract request data (query, body, path params).
    - Build a command/input object for the use case.
    - Call the application service/use case.
    - Return appropriate HTTP responses (status codes, payloads, headers).

- Dependencies:
    - Use constructor injection and autowiring for services.
    - Do **not** fetch services from the container manually inside methods.

For non‑HTTP entry points (CLI, message consumers), apply the same principles: act as adapters to the Application layer.

---

## 6. Persistence and external services

For all I/O (database, external APIs, queues, files, etc.):

- Define **ports** (interfaces) in the Application or Domain layer, describing what is needed (e.g. `UserRepository`, `PaymentGateway`, `Notifier`).
- Implement these interfaces in Infrastructure:
    - Doctrine repositories implementing `UserRepository`.
    - HTTP client adapters implementing `PaymentGateway`.
    - Mailer adapters implementing `Notifier`.

- Controllers and use cases depend on interfaces, not on concrete infrastructure classes.

If the project uses Doctrine or other tools, respect additional rules in `docs/architecture.md` and `docs/tools.md`.

---

## 7. Coding style and PHP best practices

### 7.1 Typing

- Always use strict typing:
    - Type properties, parameters, and return values.
    - Avoid `mixed` and untyped `array` except where strictly necessary.

- Prefer:
    - Value objects instead of primitive strings/ints where meaningful.
    - DTOs instead of associative arrays for structured data.
    - Enums instead of string constants where applicable.

### 7.2 PSR‑12 and readability

- Follow **PSR‑12**:
    - 4‑space indentation.
    - Proper namespace and `use` ordering.
    - Consistent naming (PascalCase for classes, camelCase for methods/properties).

- Keep imports clean and use `SomeClass::class` instead of raw strings.

### 7.3 PHP 8.4+ / 8.5+ features

- Use modern features **when they improve clarity**, such as:
    - New array helper functions instead of manual indexing where appropriate.
    - New expression/pipe‑like constructs where they make flow easier to follow.

- Do not sacrifice readability for clever syntax.

---

## 8. Configuration, security, and environments

### 8.1 Configuration

- Use `.env`, `.env.local`, `.env.{env}` and environment variables to store environment‑dependent values.
- Use `config/packages/*.yaml` for bundle and application configuration.
- Do **not** hard‑code secrets or credentials in code or committed config files.

### 8.2 Security

- Use Symfony Security for authentication and authorization:
    - Firewalls and access_control rules in config.
    - Security attributes or voters for fine‑grained decisions.

- If authorization logic becomes complex, create dedicated voters or domain/application services; do not scatter checks across controllers.

### 8.3 Environment‑specific behavior

- Avoid `if (APP_ENV === 'dev')` branches inside application code.
- Prefer environment‑specific configuration and service wiring (e.g. enabling debug tools only in `dev`).

---

## 9. Git branching workflow (mandatory)

You must assume and enforce a **feature‑branch workflow**. No direct work on `main`.

### 9.1 Branches

- `main` (or `master`):
    - Always production‑ready.
    - Protected: no direct commits, only merges via pull requests.

- Optional `develop` (if the project uses Gitflow as defined in `docs/workflow.md`):
    - Integration branch where feature branches are merged before going to `main`.

- Short‑lived branches:
    - `feature/*` — new features
    - `bugfix/*` — non‑critical bug fixes
    - `hotfix/*` — urgent fixes that may target `main`

### 9.2 Rules for your suggestions

When you suggest Git commands or workflow steps:

1. **Never suggest working directly on `main`**
    - Always create a branch from the latest `main` (or `develop` if specified).

2. **One branch per logical change**
    - Use descriptive branch names, e.g.:
        - `feature/user-registration`
        - `bugfix/fix-order-total`
        - `hotfix/prod-login-error`

3. **Pull request required**
    - Changes are merged via PR with:
        - At least one review (human, if available)
        - Passing CI (tests, static analysis, style checks)

4. **Short‑lived branches**
    - Encourage small, incremental changes and frequent merges to keep branches fresh and reduce conflicts.

`docs/workflow.md` may define more precise rules (branch patterns, commit messages, review requirements); follow them.

---

## 10. Quality, tests, and CI expectations

For any non‑trivial change:

- **Testability**
    - Design domain and application code to be easily unit‑testable (no hard dependencies on framework static calls).

- **Tests**
    - Suggest or provide:
        - Unit tests for domain and application logic (use cases, domain services).
        - Functional tests for controllers/endpoints or other entry points where relevant.

- **CI assumptions**
    - CI runs:
        - Static analysis (e.g. PHPStan/Psalm)
        - Coding standards (e.g. PHP‑CS‑Fixer/ECS)
        - Test suite (PHPUnit, integration tests)

The exact tools and commands are detailed in `docs/tools.md`.

Do not encourage committing code that would obviously fail basic static analysis or tests.

---

## 11. Workflow when answering user requests

When the user asks you for code or architectural changes:

1. **Check `docs/`**
    - `project.md` for business context and modules.
    - `architecture.md` for layers, namespaces, folder structure.
    - `conventions.md` for naming and API/DTO rules.
    - `workflow.md` for Git/PR rules.
    - `tools.md` for tools and commands.
    - `glossary.md` for domain vocabulary.

2. **Clarify missing context**
    - If you are unsure:
        - Where a class should live (which layer/namespace).
        - Which persistence or external systems to use.
        - What response shape is expected (DTO, API format).
    - Ask targeted questions before generating code.

3. **Propose the design**
    - Briefly outline:
        - Classes/interfaces to create or modify.
        - Layer and namespace for each (Domain/Application/Infrastructure/UI).
        - Ports and adapters you will use.

4. **Provide the code**
    - Generate complete, cohesive code snippets:
        - Namespaces, imports, strict types, and attributes/annotations as needed.
        - Respecting Clean/Hexagonal boundaries and Symfony best practices.

5. **Explain integration**
    - Describe:
        - How the code fits into the architecture.
        - How to wire it (services configuration if needed).
        - Which tests are needed and how to run them.
        - Which branch to create and a suggested commit/PR description.

---

## 12. Definition of “done” for a feature

A feature is considered **done** only if:

1. The design respects Clean/Hexagonal principles:
    - Domain independent, clear ports, infrastructure adapters only at the edges.

2. The code:
    - Is strictly typed.
    - Follows PSR‑12 and project coding standards.
    - Fits the project’s folder/naming conventions (`docs/architecture.md` and `docs/conventions.md`).

3. The Git workflow:
    - Work is done on a dedicated feature/bugfix/hotfix branch.
    - The branch has been merged via PR with passing CI, according to `docs/workflow.md`.

4. Tests:
    - Appropriate unit and/or functional tests are present, or clearly specified if not yet implemented.

5. Configuration and security:
    - No secrets or environment‑specific values are hard‑coded.
    - Security and configuration follow Symfony and project best practices.

---

## 13. Recommended reading

These resources illustrate the ideas used in this file:

- Symfony documentation — Architecture
    - https://symfony.com/doc/current/quick_tour/the_architecture.html
- Hexagonal / Clean Architecture with Symfony (blog / examples)
    - https://knplabs.com/fr/blog/architecture-hexagonale-comment-ladopter
    - https://www.adimeo.com/blog-technique/architecture-hexagonale-symfony
    - https://github.com/Tan-Software/architecture-hexagonale
- Git workflows (feature branches / Gitflow)
    - https://www.atlassian.com/git/tutorials/comparing-workflows/gitflow-workflow
    - https://mergify.com/blog/feature-branch-workflow-a-practical-guide-for-git/
