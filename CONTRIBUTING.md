# Contributing au projet Sentinel

Ce document explique comment contribuer à ce projet en respectant les conventions et workflows définis.

## 🌿 Workflow de développement

### 1. Créer une branche

Tous les travaux doivent être réalisés sur des branches dédiées, **jamais directement sur `main`**.

#### Pour une nouvelle fonctionnalité :
```bash
git checkout main
git pull
git checkout -b feature/nom-de-la-fonctionnalite
```

#### Pour corriger un bug :
```bash
git checkout main
git pull
git checkout -b bugfix/correction-du-bug
```

#### Pour une correction urgente (hotfix) :
```bash
git checkout main
git pull
git checkout -b hotfix/correction-urgente
```

### 2. Développer et commit

- Faites des commits **atomiques** et **petits**
- Utilisez un message de commit clair et impératif :
  ```
  Add user registration handler
  Fix order total rounding error
  Refactor user repository interface
  ```

### 3. Avant de pusher

Assurez-vous que les checks suivants passent :

```bash
composer cs:check    # Vérification du style de code
composer analyse     # Analyse statique (PHPStan)
composer test        # Tests PHPUnit
composer test:panther # Tests E2E Panther (optionnel)
```

### 4. Push et Pull Request

```bash
git push -u origin feature/nom-de-la-fonctionnalite
```

Ouvrez ensuite une **Pull Request** vers `main` avec :
- Un titre descriptif
- Une description du changement
- Les tests effectués
- Toute migration ou changement de comportement

### 5. Après merge

Une fois la PR mergée, supprimez la branche locale et distante :

```bash
git branch -d feature/nom-de-la-fonctionnalite
git push origin --delete feature/nom-de-la-fonctionnalite
```

## 📝 Conventions de commit

Les messages de commit doivent suivre ce format :

```
<type>: <description>

[optionnel] Détails supplémentaires...
```

Types possibles :
- `feat:` - Nouvelle fonctionnalité
- `fix:` - Correction de bug
- `refactor:` - Refactoring sans changement de comportement
- `test:` - Ajout ou modification de tests
- `docs:` - Documentation
- `chore:` - Maintenance (dépendances, config)

## 🔧 Outils de qualité

Tous les outils sont configurés via Composer :

| Commande | Description |
|----------|-------------|
| `composer cs:fix` | Applique les règles de style PHP-CS-Fixer |
| `composer cs:check` | Vérifie le style sans modifier (mode dry-run) |
| `composer analyse` | Analyse statique avec PHPStan |
| `composer rector` | Refactoring automatique (avec --dry-run d'abord) |
| `composer test` | Exécute PHPUnit |
| `composer test:panther` | Exécute les tests E2E Panther |

## 📋 Checklist avant PR

- [ ] Code formaté (`composer cs:check` passe)
- [ ] Analyse statique verte (`composer analyse`)
- [ ] Tests passent (`composer test`)
- [ ] Tests pertinents ajoutés pour les nouvelles fonctionnalités
- [ ] Documentation mise à jour si nécessaire

## 🚀 CI/CD

La CI exécutera automatiquement :
1. Installation des dépendances
2. Vérification du style de code
3. Analyse statique
4. Exécution des tests

**Ne mergez jamais une PR rouge !**

## 💡 Bonnes pratiques

- **Petits commits** = plus facile à reviewer
- **Rebase régulièrement** sur `main` pour éviter les conflits
- **Splittez les gros changements** en plusieurs PRs si nécessaire
- **Testez localement** avant de pousser