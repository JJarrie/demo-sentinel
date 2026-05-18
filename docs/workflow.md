# docs/workflow.md — Git, PR & CI Workflow

This document defines how work is done in Git for this project: branching, commits, pull requests, and CI expectations.  
It complements `AGENT.md` and the tools described in `docs/tools.md`.

---

## 1. Branching strategy

We use a **feature‑branch workflow** with a stable `main` branch.

### 1.1 Main branches

- `main`
    - Always represents production‑ready code.
    - Must remain green (tests passing) and deployable.
    - Protected branch: no direct commits, only merges via pull requests.

- `develop` (optional)
    - Only used if the team explicitly chooses a Gitflow‑like approach.
    - Integration branch for features before they reach `main`.
    - If not used, all feature branches are created from `main`.

If this project does **not** use `develop`, consider `main` as the only long‑lived branch.

### 1.2 Working branches

All work happens on short‑lived branches:

- `feature/<short-description>` for new features or refactors.
- `bugfix/<short-description>` for non‑critical bug fixes.
- `hotfix/<short-description>` for urgent fixes targeting production.

Examples:

- `feature/user-registration`
- `bugfix/order-total-calculation`
- `hotfix/fix-critical-login-bug`

---

## 2. Standard workflow for a change

### 2.1 Create a feature branch

Start from the latest `main` (or `develop` if used):

```bash
git checkout main
git pull
git checkout -b feature/<short-description>
```

Work **only** on this branch until the feature is ready for review.

### 2.2 Develop and commit

- Make small, **atomic commits** that each represent a logical change.
- Keep commits focused and descriptive (see commit message conventions below).
- Rebase or merge from `main` regularly if the feature branch lives for more than a couple of days.

---

## 3. Commit message conventions

We aim for clear, meaningful commit messages. Optionally, Conventional Commits may be used if the team agrees.

Guidelines:

- Use a short, imperative description as the first line (max ~72 chars):
    - `Add user registration handler`
    - `Fix order total rounding error`
    - `Refactor user repository interface`

- If more detail is needed, add a blank line and then a longer description:
    - What changed.
    - Why it changed.
    - Any important side effects or decisions.

If Conventional Commits are used, typical prefixes include:

- `feat:`, `fix:`, `refactor:`, `test:`, `docs:`, `chore:`…

Document any stricter rules here if applied.

---

## 4. Opening a Pull Request (PR)

When the feature/bugfix is ready:

1. Ensure your branch is up to date:

   ```bash
   git checkout feature/<short-description>
   git pull --rebase origin main
   ```

   (or rebase on `develop` if that is the integration branch).

2. Push the branch:

   ```bash
   git push -u origin feature/<short-description>
   ```

3. Open a PR from `feature/<short-description>` to `main` (or `develop`).

### 4.1 PR description

A PR description should include:

- **Title**: short, descriptive (e.g. “Add user registration endpoint”).
- **Summary**: what the PR does in a few sentences.
- **Issue/ticket reference**: link or ID if applicable.
- **Testing**: how the change was tested (commands run, test suites).
- **Impact**:
    - Any migrations or data changes.
    - Any breaking changes or behavior changes worth noting.

### 4.2 PR checklist

Before marking the PR as ready for review, ensure:

- [ ] Code is formatted (e.g. `composer cs:check` passes).
- [ ] Static analysis passes (`composer analyse`).
- [ ] Tests pass (`composer test`, and Panther tests if applicable).
- [ ] New/changed features are covered by tests where appropriate.
- [ ] Documentation is updated if needed (`docs/`, README, etc.).

---

## 5. Code review and merging

### 5.1 Code review expectations

- Every PR should be reviewed by at least one other developer (if team size allows).
- Reviewer responsibilities:
    - Check for readability, maintainability, and adherence to `AGENT.md`, `docs/architecture.md`, and `docs/conventions.md`.
    - Verify tests and static analysis have been run.
    - Ask for clarifications or changes when needed.

### 5.2 Merge strategy

- Default strategy: **squash merge** or **rebase and merge** to keep history clean.
- Avoid merge commits from feature branches into `main` unless there is a specific reason.

After merging:

- Delete the feature branch (locally and on the remote) to keep the repository clean.

---

## 6. CI expectations

Continuous Integration (CI) must run on every PR and at least on pushes to `main` (and `develop` if used).

Minimum CI steps:

1. Install dependencies.
2. Run coding style check:

   ```bash
   composer cs:check
   ```

3. Run static analysis:

   ```bash
   composer analyse
   ```

4. Run tests:

   ```bash
   composer test
   ```

5. Optionally run Panther tests (can be a separate job or scheduled):

   ```bash
   composer test:panther
   ```

A PR should not be merged unless CI is green.

---

## 7. Handling long‑running branches

Long‑lived feature branches should be avoided. When unavoidable:

- Regularly rebase on latest `main` (or `develop`) to reduce merge conflicts.
- Consider splitting large changes into smaller, incremental PRs:
    - Structural changes first (e.g. move files, introduce interfaces).
    - Feature implementation next.
    - Final cleanup and follow‑up refactors.

---

## 8. Hotfix procedure

For urgent issues in production:

1. Create a `hotfix/` branch from `main`:

   ```bash
   git checkout main
   git pull
   git checkout -b hotfix/<short-description>
   ```

2. Fix the issue with minimal changes.
3. Run at least:
    - `composer cs:check`
    - `composer analyse`
    - `composer test` (or a minimal subset for very urgent fixes, but document this in the PR).

4. Open a PR to `main` with high priority.

5. Once merged:
    - If a `develop` branch exists, ensure `main` is merged back into `develop` to keep branches in sync.

---

## 9. How the AI agent should use this workflow

When the AI agent suggests Git usage, it should:

- Always create or work on a **feature / bugfix / hotfix branch**, never directly on `main`.
- Suggest branch names following the patterns above.
- Recommend running:
    - `composer cs:check`
    - `composer analyse`
    - `composer test`
      (and `composer test:panther` if relevant) before opening or updating a PR.
- Mention the need for:
    - Clear PR descriptions.
    - Code review.
    - Green CI before merging.

If a suggested change is large, the agent may propose splitting it into multiple feature branches and PRs following this workflow.
