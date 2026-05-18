# docs/architecture.md — Project Architecture (Clean / Hexagonal)

This document describes how this project is structured in terms of layers, folders, and dependencies.  
It complements `AGENT.md` and is considered **authoritative** for this repository.

---

## 1. Architectural style overview

The project follows **Clean / Hexagonal Architecture** with Domain‑Driven Design influences:

- The **Domain** encapsulates business rules and concepts, independent of any framework or infrastructure.
- The **Application** layer exposes use cases and orchestrates Domain logic.
- The **Infrastructure** layer implements technical concerns (database, HTTP clients, messaging, framework integration).
- The **UI / Entry points** (HTTP controllers, CLI commands, consumers) act as adapters to the Application layer.

Dependency direction:

- `Infrastructure` → `Application` → `Domain`
- `UI` → `Application` (and then `Domain`)
- The `Domain` layer does **not** depend on Symfony, Doctrine, or any external library.

---

## 2. Base directory structure

Unless specified otherwise for a particular module, the base structure under `src/` is:

```text
src/
  Domain/
  Application/
  Infrastructure/
  UI/
    Http/
    Cli/
    Message/
```

- `src/Domain/`  
  Business logic, entities, value objects, domain services, domain events, domain‑level interfaces (ports).

- `src/Application/`  
  Use cases (commands/queries, handlers), application services, application‑level ports.

- `src/Infrastructure/`  
  Implementations of ports (repositories, external API clients, message brokers, mailers), framework‑specific glue except controllers.

- `src/UI/`  
  Entry points: HTTP controllers, CLI commands, message consumers, schedulers. These adapt external protocols to Application use cases.

If the project is organized **by bounded context / module**, each context can repeat this structure:

```text
src/
  <ContextName>/
    Domain/
    Application/
    Infrastructure/
    UI/
      Http/
      Cli/
      Message/
```

For example:

```text
src/
  User/
    Domain/
    Application/
    Infrastructure/
    UI/
      Http/
  Billing/
    Domain/
    Application/
    Infrastructure/
    UI/
      Http/
```

---

## 3. Domain layer

**Folder:** `src/Domain/` (or `src/<Context>/Domain/` in modular setups)

Responsibilities:

- Define the **domain model**:
    - Entities, aggregates
    - Value objects
    - Domain services
    - Domain events
- Define **domain ports** (interfaces) for services the domain needs (e.g. `UserRepository`, `Clock`, `UuidGenerator`).

Constraints:

- No Symfony or Doctrine dependencies.
- No HTTP, filesystem, or external service code.
- No framework annotations or attributes on domain classes.

Inside each domain context, it is recommended to group by business concept, for example:

```text
src/Domain/User/
  User.php
  UserId.php
  UserEmail.php
  UserRepository.php   # interface
  UserDomainService.php
```

---

## 4. Application layer

**Folder:** `src/Application/` (or `src/<Context>/Application/`)

Responsibilities:

- Expose **use cases** of the system as commands/queries and handlers:
    - Commands/queries (input models).
    - Handlers / use cases (orchestrators).
    - Optional response DTOs (output models).
- Coordinate domain operations and call ports to infrastructure.

Typical structure:

```text
src/Application/User/
  CreateUser/
    CreateUserCommand.php
    CreateUserHandler.php
  UpdateUserEmail/
    UpdateUserEmailCommand.php
    UpdateUserEmailHandler.php
```

Rules:

- Application layer depends on `Domain`, but not on `Infrastructure`.
- It can define **application ports** when needed (e.g. `SendWelcomeEmail`), which are then implemented in `Infrastructure`.

---

## 5. Infrastructure layer

**Folder:** `src/Infrastructure/` (or `src/<Context>/Infrastructure/`)

Responsibilities:

- Implement all technical details:
    - Persistence (Doctrine repositories, migrations config).
    - External HTTP clients.
    - Message broker producers/consumers infrastructure.
    - Mailers, filesystem access, cache, etc.
- Integrate with Symfony and third‑party libraries.

Suggested structure:

```text
src/Infrastructure/
  Persistence/
    Doctrine/
      User/
        UserDoctrineRepository.php
        User.orm.xml or User.php (Doctrine entity mapping)
  Http/
    ExternalApi/
      ExternalApiClient.php
  Mailer/
    SymfonyMailerNotifier.php
  Symfony/
    EventSubscriber/
    Security/
```

Rules:

- Implement interfaces from `Domain` and `Application`.
- May depend on Symfony components, Doctrine, third‑party libraries.
- Must not introduce new dependencies from `Domain` to `Infrastructure`.

---

## 6. UI / Entry points

**Folder:** `src/UI/`

Responsibilities:

- Expose the application to the outside world:
    - HTTP controllers for REST/GraphQL.
    - CLI commands.
    - Message consumers (e.g. for queues).

Structure:

```text
src/UI/Http/
  Controller/
    User/
      CreateUserController.php
      GetUserController.php

src/UI/Cli/
  Command/
    User/
      ListUsersCommand.php

src/UI/Message/
  Consumer/
    User/
      UserRegisteredConsumer.php
```

Rules:

- Controllers/commands/consumers:
    - Map incoming data (HTTP, CLI arguments, messages) to Application commands or queries.
    - Call appropriate Application handlers.
    - Map results to responses (JSON, HTTP status codes, CLI output, etc.).
- No domain or persistence logic in controllers or commands.

Routing configuration (attributes, route files) is considered part of UI/Http and should stay close to controllers.

---

## 7. Cross‑cutting concerns

Some concerns span multiple layers:

- **Validation**
    - Input validation (API requests) is usually done in UI / Application layers.
    - Domain invariants must still be enforced in the Domain layer.

- **Logging and monitoring**
    - Typically implemented in `Infrastructure` and wired into Application/Domain via interfaces or decorators.

- **Transactions**
    - Usually handled in Infrastructure (e.g. Doctrine transactional decorators around use cases).

For each cross‑cutting concern, prefer defining interfaces at the Application/Domain level and implementing them in Infrastructure.

---

## 8. Dependencies and boundaries

To keep boundaries clear:

- Domain:
    - Can only depend on pure PHP and other Domain classes.
- Application:
    - Can depend on Domain and on interfaces (ports) for I/O.
- Infrastructure:
    - Can depend on Application and Domain.
    - Provides implementations for ports.
- UI:
    - Can depend on Application (and read DTOs from Domain if needed).
    - Does not access Infrastructure directly except for framework glue specific to entry points.

If a static analysis tool like **Deptrac** is configured, its rules must reflect these dependencies and are authoritative.

---

## 9. Configuration and wiring

- Autowiring and autoconfiguration should be used by default.
- Service definitions:
    - Domain and Application services are typically auto‑discovered.
    - Infrastructure adapters and UI controllers may require explicit configuration depending on the project setup.
- Each module/context can have its own service configuration if needed, but configuration files belong in `config/`, not in `src/`.

---

## 10. API REST specifics (if this project is an API)

If the project is an API‑only backend:

- All HTTP entry points live in `src/UI/Http/Controller/`.
- Controllers:
    - Accept and return JSON by default.
    - Use a consistent response envelope (defined in `docs/conventions.md`).
- Versioning strategy (e.g. `/api/v1/...`) and route organization should also be defined in `docs/conventions.md`.

---

## 11. How to place new code

When adding a new feature:

1. Identify the **domain context** (e.g. User, Billing, Notification).
2. In that context:
    - Add/modify domain model in `Domain/<Context>/...` if business rules change.
    - Add a use case in `Application/<Context>/<UseCaseName>/`.
    - Define or reuse ports (interfaces) in Domain/Application if infrastructure is needed.
    - Implement ports in `Infrastructure/...` (e.g. Doctrine repository, HTTP client).
    - Add a controller/command/consumer in `UI/...` if there is a new entry point.

3. Ensure dependencies follow the allowed directions (no imports from Domain to Infrastructure).

If there is any doubt about where a class should live, clarify before writing code.
