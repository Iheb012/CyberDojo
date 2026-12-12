#!/usr/bin/env python3
"""Edits the NPCs of the maps (idempotent; dry run unless --write):

  * removes every NPC of the `ctf` and `hall` rooms;
  * gives the Sensei (room `dojo`) a full-body solid box. The box stands on his feet like the sprite:
    SENSEI_SOLID is measured on assets/game/sprites/character_sensei_atlas.png (body ~26x43 px of a
    48x48 frame, drawn at scale 3.5). Change the numbers below if you redraw him.

Usage (project root):   python tools/npc-edits.py [--write]
"""
import argparse
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MAPS = ROOT / 'assets/game/maps'
CLEAR_NPCS = ('ctf', 'hall')
SENSEI_SOLID = {'w': 90, 'h': 150}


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
    return 'PNJ « sensei » introuvable dans dojo.json'


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('--write', action='store_true')
    args = parser.parse_args()

    jobs = [(m, clear_npcs) for m in CLEAR_NPCS] + [('dojo', sensei_solid)]
    changed = 0
    for map_id, change in jobs:
        path, data, message = edit(map_id, change)
        if message is None:
            continue
        print(f'[{map_id}] {message}')
        if args.write and not message.endswith('introuvable dans dojo.json'):
            path.write_text(json.dumps(data, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
            changed += 1
    if not changed and not args.write:
        print('Simulation seulement. Ajoutez --write pour appliquer.')
    elif args.write:
        print(f'{changed} fichier(s) réécrit(s).')
    return 0


if __name__ == '__main__':
    sys.exit(main())
