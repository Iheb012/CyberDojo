# Course rooms, challenges and labs

## Player flow

```
module (read, "J'ai terminé") ──► its challenges ──► its timed labs
```

* A module is open when it is the first of its course or when the previous module is done.
* Challenges of a module (`Challenge::$module`) open once the module is done.
* Labs of a module (`Lab::$module`) open once **every** challenge of the module is solved.
* Points and coins are paid once per challenge and once per lab (`ProgressService`, `LabService`).

Code: `CourseProgressService` (rules), `LabService` (sessions, deadline, flag), `CourseWindowController` (screens).

## In the game

| Where | What opens |
|---|---|
| a module drawn at a slot of a course room | the module page (`/jeu/cours/m/{id}`) |
| `teacher-desk` of a course room | the courses of the room's category (`/jeu/cours/salle/{room}`) |
| `reception` / `catalogue` in `courses_lobby` | every course (`/jeu/cours/salle/all`) |
| `progress` in `courses_lobby` | progress board (`/jeu/cours/progres`) |

The window is `assets/game/course-window.js` (frame art `public/game/ui/course-*-frame.jpg`, CSS
`assets/styles/course-window.css`). The screen area and the close/exit hit boxes are percentages in that CSS file:
adjust `.game-course-screen`, `.game-course-close`, `.game-course-exit` if the art changes.
`CtfWindow` is untouched; the two windows can share a base class later.

### Adding content (admin)

1. Category: `/admin/categories/new`, choose its **room** (`course_web`, `course_crypto`, ...). A category without a room is only
   listed from the lobby.
2. Course in that category, then **modules** (field *Emplacement* = the slot id of the room map, e.g. `web-03`; leave empty
   to hide the module from the room but keep it in the catalogue).
3. Challenges: `/admin/challenges` (or **+ Ajouter un défi** on a module page). Attach a challenge to a **module** (it then opens in
   the course window and `salle`/`slot` are cleared: a slot belongs to the module) or place it in a room (dojo, ctf, rewards,
   lobby: salle + slot). The flag is typed once and stored hashed. A challenge that already has submissions is deactivated, not
   deleted.
4. Labs: on the module page (admin) use **+ Ajouter un lab**; `/admin/labs` lists, edits and deletes them. The form checks the
   scenario JSON (structure, regexes, presence of `{{FLAG}}`) and the docker-compose path (`folder/file.yml` under `public/labs/`).

In a room the object of a module follows the player: **M** while the module is to be read, **T** when its challenges are
open (title ends with « · défis »), **L** when its lab is open (« · lab »), green once everything is done
(`CourseProgressService::phase`).

Room slots: `assets/game/maps/course_*.json` (`web-01..09`, `crypto-01..08`, `osint-01..05`, `reseaux-01..04`).

## Labs without paying for servers

| Type | Where it runs | Flag |
|---|---|---|
| `simulated` | in the game window, JS shell (`assets/game/lab-shell.js`) | one per session (HMAC of player, lab, attempt) |
| `docker` | on the player's machine (`public/labs/<name>/docker-compose.yml`) | the lab's `flagHash` |

The deadline is stored in `lab_session.expires_at` when the lab starts. The browser only shows the countdown; the server
refuses a flag after the deadline. A new attempt creates a new session (and a new flag).

### Simulated scenario (`lab.scenario`, JSON)

```json
{
  "user": "student", "hostname": "web01", "cwd": "/var/www/html",
  "motd": "text shown at start",
  "files": { "/var/www/html/robots.txt": "Disallow: /backup/", "/home/student/n.txt": "flag: {{FLAG}}" },
  "commands": [ { "match": "^nmap\\b", "output": "22/tcp open ssh" } ]
}
```

`{{FLAG}}` is replaced by the session flag on the server. `commands` are checked first, in order, as regexes on the whole
line. Built-ins: `help ls cd pwd cat head tail grep wc sort uniq base64 echo whoami hostname id history clear`, with pipes.

**Limit to know:** the scenario is sent to the browser, so a player who opens the dev tools can read the flag of their own
session. Per-session flags prevent sharing flags, not cheating alone. If that matters later, run the shell on the server
(a `POST /jeu/cours/l/{id}/cmd` endpoint using a PHP port of `LabShell`).

### Docker labs

Put `docker-compose.yml` (+ files) in `public/labs/<name>/`, set `fichier_compose` to `<name>/docker-compose.yml` and store the
hashed flag. Keep targets bound to `127.0.0.1`. Example: `public/labs/web-hidden-files/`.

## Checks after pulling this branch

```bash
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate          # must report "in sync"; otherwise run doctrine:migrations:diff
php bin/console doctrine:fixtures:load            # WARNING: empties the database (dev only)
php bin/console lint:twig templates/course_window
php bin/console lint:container
php bin/phpunit
```

Then in the game: `courses_lobby` → catalogue; `course_web` → module at `web-01` → finish it → challenge → lab.

## Next steps (not done)

* Server-side shell for labs if cheating becomes a concern.
* Port Rayen's Module B features (see `docs/rayen-module-b/README.md`).
