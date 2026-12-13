#!/usr/bin/env python3
"""Edits the NPCs of the maps (idempotent; dry run unless --write):

  * removes every NPC of the `ctf` and `hall` rooms;
  * gives the Sensei (room `dojo`) a full-body solid box. The box stands on his feet like the sprite:
    SENSEI_SOLID is measured on assets/game/sprites/character_sensei_atlas.png (body ~26x43 px of a
    48x48 frame, drawn at scale 3.5). Change the numbers below if you redraw him;
  * adds the Librarian to `courses_lobby` (sprite built by tools/make-librarian-atlas.py) and registers her
    sprite in templates/game/index.html.twig. An existing Librarian is never overwritten, so you can move
    her (x, y) or change her lines in the JSON afterwards.

Usage (project root):   python tools/npc-edits.py [--write]
"""
import argparse
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MAPS = ROOT / 'assets/game/maps'
TEMPLATE = ROOT / 'templates/game/index.html.twig'
CLEAR_NPCS = ('ctf', 'hall')
SENSEI_SOLID = {'w': 90, 'h': 150}

# Standing next to the reception desk (interactable "reception": rect 620,170 300x90). x/y = her feet.
LIBRARIAN = {
    'id': 'bibliothecaire',
    'name': 'La Bibliothécaire',
    'x': 585,
    'y': 300,
    'sprite': 'librarian',
    'atlas': {'w': 40, 'h': 52, 'anims': ['idle', 'walk', 'talk', 'think'], 'dirs': ['down', 'left', 'up', 'right']},
    'scale': 3.5,
    'frames': {'idle': 2, 'walk': 3, 'talk': 3, 'think': 2},
    'fps': {'idle': 2, 'walk': 6, 'talk': 4, 'think': 2},
    # She stays at her desk: no "motion", and she never walks.
    'behavior': {'random': True, 'talk': 2400, 'idleMin': 1800, 'idleMax': 5000, 'walkChance': 0, 'thinkChance': 0.4},
    # Full-body box, measured on the atlas (idle body 16x39 px at scale 3.5).
    'solid': {'w': 60, 'h': 136},
    'dialog': 'bibliothecaire_intro',
    'lines': [
        'Bienvenue au Hall des cours !',
        "Le catalogue est sur le tableau, à droite de l'accueil.",
        "Lisez un module, passez ses défis, puis le lab chronométré vous attend.",
        'Votre progrès est affiché sur le panneau, en bas.',
        'Chut… ici, on lit en silence.',
    ],
}


def edit(map_id, change):
    path = MAPS / f'{map_id}.json'
    data = json.loads(path.read_text(encoding='utf-8'))
    message = change(data)
    return path, data, message


def clear_npcs(data):
    count = len(data.get('npcs') or [])
    if not count:
        return None
    ids = ', '.join(str(n.get('id')) for n in data['npcs'])
    data['npcs'] = []
    return f'{count} PNJ retiré(s) : {ids}'


def sensei_solid(data):
    for npc in data.get('npcs') or []:
        if npc.get('id') == 'sensei':
            if npc.get('solid') == SENSEI_SOLID:
                return None
            npc['solid'] = dict(SENSEI_SOLID)
            return f'sensei.solid = {SENSEI_SOLID}'
    return 'ERREUR : PNJ « sensei » introuvable dans dojo.json'


def add_librarian(data):
    npcs = data.setdefault('npcs', [])
    if any(n.get('id') == LIBRARIAN['id'] for n in npcs):
        return None
    npcs.append(json.loads(json.dumps(LIBRARIAN)))
    return f"PNJ ajouté : {LIBRARIAN['id']} en ({LIBRARIAN['x']}, {LIBRARIAN['y']})"


def register_sprite(write):
    """Adds the Librarian's atlas to the sprites the game preloads (one line of the game template)."""
    text = TEMPLATE.read_text(encoding='utf-8')
    if "'librarian'" in text:
        return None
    old = "{'sensei': asset('game/sprites/character_sensei_atlas.png')}"
    new = "{'sensei': asset('game/sprites/character_sensei_atlas.png'), 'librarian': asset('game/sprites/character_librarian_atlas.png')}"
    if old not in text:
        return ("À FAIRE À LA MAIN dans templates/game/index.html.twig : ajoutez à data-game-sprites-value\n"
                "          'librarian': asset('game/sprites/character_librarian_atlas.png')")
    if write:
        TEMPLATE.write_text(text.replace(old, new, 1), encoding='utf-8')
    return 'templates/game/index.html.twig : sprite « librarian » enregistré'


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('--write', action='store_true')
    args = parser.parse_args()

    jobs = [(m, clear_npcs) for m in CLEAR_NPCS] + [('dojo', sensei_solid), ('courses_lobby', add_librarian)]
    changed = 0
    failed = False
    for map_id, change in jobs:
        path, data, message = edit(map_id, change)
        if message is None:
            continue
        print(f'[{map_id}] {message}')
        if message.startswith('ERREUR'):
            failed = True
            continue
        if args.write:
            path.write_text(json.dumps(data, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
            changed += 1

    message = register_sprite(args.write)
    if message:
        print(message)
        changed += 1 if args.write and message.startswith('templates') else 0

    atlas = ROOT / 'public/game/sprites/character_librarian_atlas.png'
    if not atlas.is_file():
        print(f'ATTENTION : {atlas.relative_to(ROOT)} est absent (python tools/make-librarian-atlas.py).')
    if args.write:
        print(f'{changed} fichier(s) réécrit(s). Relancez : php bin/console app:maps:validate')
    else:
        print('Simulation seulement. Ajoutez --write pour appliquer.')
    return 1 if failed else 0


if __name__ == '__main__':
    sys.exit(main())
