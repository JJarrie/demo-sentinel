# docs/conventions.md — Naming & API Conventions

This document defines naming rules, DTO and exception conventions, and API patterns used in this project.  
It complements `AGENT.md` and `docs/architecture.md`.

---

## 1. General naming conventions

- **Language**: all names (classes, methods, routes, fields) are in **English**.
- **Classes**: `PascalCase` (e.g. `User`, `UserController`, `CreateUserHandler`).
- **Methods / properties / variables**: `camelCase` (e.g. `getUserById`, `userEmail`).
- **Namespaces**: follow the directory structure described in `docs/architecture.md`.

Suffixes and responsibilities:

- Controllers: `*Controller` (e.g. `UserController`).
- Use cases / handlers: `*Handler` or `*UseCase` inside a subfolder named after the use case (`CreateUser`, `UpdateUserEmail`).
- Commands / queries: `*Command` or `*Query`.
- DTOs: `*Dto` or `*Request` / `*Response` when clearly input/output for a use case.
- Repositories (ports): `*Repository` interfaces in Domain or Application.
- Infrastructure implementations: may add a technology suffix, e.g. `UserDoctrineRepository`, `StripePaymentGateway`.

---

## 2. Domain model naming

- Entities: singular nouns representing business concepts (e.g. `User`, `Order`, `Invoice`).
- Value objects: singular nouns that represent values with behavior (e.g. `UserEmail`, `OrderId`, `Money`).
- Domain services: `*DomainService` or meaningful names expressing behavior (e.g. `PasswordHasher`, `OrderPriceCalculator`).
- Domain events: `PastTense` (e.g. `UserRegistered`, `OrderPaid`).

Domain names should match the vocabulary defined in `docs/glossary.md`.

---

## 3. Application layer naming

Structure for a use case:

```text
src/Application/<Context>/<UseCaseName>/
  <UseCaseName>Command.php      # input
  <UseCaseName>Handler.php      # use case implementation
  <UseCaseName>Response.php     # optional output DTO
```

Examples:

- `CreateUserCommand`, `CreateUserHandler`, `CreateUserResponse`.
- `ChangeUserEmailCommand`, `ChangeUserEmailHandler`.

Handlers:

- Implement a single public method (e.g. `__invoke(CreateUserCommand $command): CreateUserResponse` or `void`).
- The method name can be `__invoke` or a verb like `handle`, but be consistent for the whole project.

---

## 4. DTOs and data structures

- Prefer **DTO classes** over associative arrays for structured data crossing boundaries (UI ↔ Application ↔ Domain).
- Input DTOs:
    - `*Command`, `*Query` or `*Request` suffix.
    - Immutable where possible (values set in constructor, no public setters).
- Output DTOs:
    - `*Response` or `*Dto` suffix.
    - Represent the data exposed to the UI/API, not necessarily the internal domain entity.

JSON field naming (for API responses / requests) is defined in a dedicated section below.

---

## 5. Exceptions and error handling

Exceptions:

- Domain exceptions:
    - Extend a common domain base (e.g. `DomainException`).
    - Named by business concern, e.g. `UserAlreadyExists`, `EmailAlreadyUsed`, `InsufficientBalance`.
- Application exceptions:
    - Extend an `ApplicationException`.
    - Represent problems at the use‑case or orchestration level.
- Infrastructure exceptions:
    - Wrap technical issues (HTTP failures, database errors).
    - Should be translated into domain/application exceptions or standardized API errors at the boundaries.

API error responses:

- Use appropriate HTTP status codes (4xx for client errors, 5xx for server errors).
- Response body for errors should follow a consistent JSON structure, for example:

  ```json
  {
    "error": {
      "code": "user_already_exists",
      "message": "A user with this email already exists.",
      "details": {
        "field": "email"
      }
    }
  }
  ```

- Error codes are lowercase `snake_case` and stable identifiers (not translated messages).

---

## 6. REST API conventions

### 6.1 URIs and resources

- Use **plural nouns** for resource collections, e.g.:
    - `/api/users`
    - `/api/orders`
- Use path parameters for resource identifiers:
    - `/api/users/{id}`
    - `/api/orders/{orderId}`
- Avoid verbs in URIs; use HTTP methods to express actions (GET, POST, PUT/PATCH, DELETE).

If the project uses versioning, a prefix like `/api/v1/` should be defined here and applied consistently.

### 6.2 HTTP methods

Typical mapping:

- `GET /api/users` → list / search users.
- `GET /api/users/{id}` → get a single user.
- `POST /api/users` → create a user.
- `PATCH /api/users/{id}` or `PUT /api/users/{id}` → update a user.
- `DELETE /api/users/{id}` → delete a user.

Non‑CRUD operations:

- Prefer sub‑resources or action‑like endpoints, e.g.:
    - `POST /api/users/{id}/activate`
    - `POST /api/orders/{id}/cancel`

---

## 7. JSON payload conventions

### 7.1 Field naming

- Use `snake_case` or `camelCase` consistently for JSON fields; pick one for the project and stick to it.
- Field names should align with the vocabulary from `docs/glossary.md`.

Example (camelCase):

```json
{
  "id": "uuid-123",
  "email": "user@example.com",
  "firstName": "John",
  "lastName": "Doe"
}
```

### 7.2 Response envelope

Choose one of the following conventions (and use it everywhere):

**Option A — flat response for single resources:**

- `GET /api/users/{id}`:

  ```json
  {
    "id": "uuid-123",
    "email": "user@example.com",
    "firstName": "John",
    "lastName": "Doe"
  }
  ```

**Option B — enveloped response:**

- `GET /api/users/{id}`:

  ```json
  {
    "data": {
      "id": "uuid-123",
      "email": "user@example.com",
      "firstName": "John",
      "lastName": "Doe"
    },
    "meta": {}
  }
  ```

For lists, include pagination metadata, e.g.:

```json
{
  "data": [
    { "id": "uuid-123", "email": "user@example.com" },
    { "id": "uuid-456", "email": "other@example.com" }
  ],
  "meta": {
    "total": 42,
    "page": 1,
    "perPage": 20
  }
}
```

Specify which option (A or B) the project uses and follow it across all endpoints.

---

## 8. Validation errors

For validation or client errors (400, 422), return a structured error, for example:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "One or more fields are invalid.",
    "details": {
      "email": ["This value is not a valid email address."],
      "password": ["This value is too short. It should have 8 characters or more."]
    }
  }
}
```

Conventions:

- `code`: a stable machine‑readable code (e.g. `validation_failed`).
- `message`: a human‑readable message (can be localized on the client if needed).
- `details`: per‑field error messages when applicable.

---

## 9. Logging and identifiers

- Log messages should be in English and focused on **events and decisions**, not internal implementation details.
- Use stable identifiers for:
    - Users (UUIDs or similar).
    - Orders / domain aggregates.
- If correlation IDs are used for tracing, document their name and propagation (e.g. HTTP header `X-Correlation-Id`) here.

---

## 10. Controller conventions

- Controller classes:
    - Live under `src/UI/Http/Controller/` (or context‑specific subfolders).
    - Named after the main resource or module (e.g. `UserController`, `OrderController`).
- Controller methods:
    - Named after their behavior/intent, not HTTP verbs only, e.g.:
        - `create`
        - `getOne`
        - `list`
        - `update`
        - `delete`
    - But actual routing is defined via PHP attributes, not method names.

- Each public controller method should:
    - Map request → input DTO/command.
    - Call a single use case/handler.
    - Map the result → JSON response using the conventions above.

---

## 11. Commit and branch naming (high‑level)

Detailed Git rules live in `docs/workflow.md`, but for naming consistency:

- Branches:
    - `feature/<short-description>`
    - `bugfix/<short-description>`
    - `hotfix/<short-description>`
- Commits:
    - Optionally follow Conventional Commits (`feat:`, `fix:`, `refactor:`, etc.) if specified in `docs/workflow.md`.

---

## 12. Extending these conventions

If a team or project needs to introduce additional conventions (e.g. prefix for domain events, special naming for CQRS queries, etc.), they should be added to this file under new sections and applied consistently.

When in doubt about a name or format, prefer:

- Clarity over brevity.
- Alignment with `docs/glossary.md`.
- Consistency across the project over local optimizations.
