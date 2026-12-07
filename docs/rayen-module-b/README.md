# Rayen's `feature/challange` — what was kept, what is parked

`feature/challange` is recorded as merged (history only: `git merge -s ours`), but its code was **not** taken as is:

1. 19 files of that branch contain **committed conflict markers** (`<<<<<<<` / `>>>>>>>`): `Challenge.php`,
   `ChallengeRepository.php`, `FlagChecker.php`, `security.yaml`, `composer.json`, `composer.lock`, `base.html.twig`,
   `assets/app.js`, `stimulus_bootstrap.js`, ... The branch cannot boot as it is.
2. It carries a **second data model** for the same things `main` already has and the game depends on:
   `Challenge` (enum `Difficulty`, `slug`, `categorie`), `Soumission` (`utilisateur`, `correcte`), `Badge`,
   `IndiceDebloque`, plus `Resolution`, `ProgressionJoueur`, `BadgeUtilisateur`, `DefiSemaine`, `PremierSang`.
   `main` uses `user`, `correct`, string difficulty, `ProgressService`, `GameApiController`, fixtures.
3. Its migrations (`Version202611220...`, `...24...`, `...25...`) describe that other schema.

## Kept (copied into `src/`, no dependency on Rayen's entities)

`ChessEngineService`, `CtfArtifactGenerator` (builds forensic/crypto artifacts: useful for challenges and labs),
`SecureUploadService`, `ChallengeCategories`, `BeltService` + `BeltState` + `BeltExtension` + `templates/_belt.html.twig`.

## Parked here (`docs/rayen-module-b/`, same relative paths, not autoloaded)

Admin dashboard, challenge/badge/weekly/submission admin, scoreboard, achievements, chess lab, services
(`ScoreService`, `HintService`, `BadgeService`, `WeeklyChallengeService`, `TeamScoreboardProvider`), his entities, forms,
seeders and tests.

## To port them

Decide per feature, adapt to `main`'s model, then move the file into `src/` / `templates/`:

| Feature | Needs |
|---|---|
| Challenge admin CRUD (`ChallengeAdminController`, `ChallengeType`) | fields `module`, `slot`, `prerequis`, string difficulty; no `slug`/`categorie` unless added |
| Badges (`BadgeService`, admin) | `main` has `Badge` + `AttributionBadge` (points threshold); his has condition types |
| Weekly challenge, first blood | new tables; independent enough to port first |
| Scoreboard / belts | `User::points` is enough for belts; team scoreboard needs `Equipe` of the CTF module |
| Chess lab | `Challenge` + `Resolution` -> replace by `ProgressService::submit` |

Rayen should rebase his remaining work on `main` (not the other way round) so these conflicts do not come back.
