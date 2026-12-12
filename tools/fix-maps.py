#!/usr/bin/env python3
"""Repairs the errors of `php bin/console app:maps:validate` that come from editing hitboxes.

What it fixes (same rules as src/Service/MapValidator.php):
  1. walls / doors / slots / interactables rectangles that stick out of the image: clipped to the image;
  2. door arrival points ("spawn" + "facing" of a door): when the spawn is outside the image, inside a wall
     or a door of the destination room, too far from the return door, or the facing does not match the side
     the player arrives on, a new spawn is placed just inside the room in front of the return door.
     A spawn that is already valid is never touched.

Usage (from the project root):
  python tools/fix-maps.py            # dry run: only prints what would change
  python tools/fix-maps.py --write    # rewrites the JSON files (commit or stash your work first)
It warns when a wall covers a door (the door becomes unreachable) but cannot guess what you meant:
narrow the wall yourself. It does not check reachability by walking: run the validator afterwards.
"""
import argparse
import json
import math
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
GRID_KEYS = {'walls': None, 'doors': 'rect', 'slots': 'rect', 'interactables': 'rect'}


def load_hitbox():
    """Player feet box, as MapValidator derives it from character_1.json."""
    w, h = 8, 5
    scale = 1.0
    try:
        config = json.loads((ROOT / 'assets/game/characters/character_1.json').read_text(encoding='utf-8'))
        variants = config.get('variants') or {}
        key = config.get('default') if config.get('default') in variants else next(iter(variants), None)
        variant = variants.get(key) or {}
        box = variant.get('hitbox') or {}
        scale = float(variant.get('playerScale') or variant.get('scale') or 1)
        w, h = float(box.get('w', 8)), float(box.get('h', 5))
    except (OSError, ValueError, StopIteration):
        pass
    return max(1, math.ceil(w * scale)), max(1, math.ceil(h * scale))


def rect_of(item, key):
    box = item.get(key) if key else item
    if not isinstance(box, dict) or not all(isinstance(box.get(k), (int, float)) for k in 'xywh'):
        return None
    return box


def overlap(a, b):
    return a['x'] < b['x'] + b['w'] and a['x'] + a['w'] > b['x'] and a['y'] < b['y'] + b['h'] and a['y'] + a['h'] > b['y']


def overlap_ratio(wall, door):
    """Share of the door's area covered by the wall."""
    w = min(wall['x'] + wall['w'], door['x'] + door['w']) - max(wall['x'], door['x'])
    h = min(wall['y'] + wall['h'], door['y'] + door['h']) - max(wall['y'], door['y'])
    return max(0, w) * max(0, h) / (door['w'] * door['h']) if door['w'] * door['h'] else 0


def contains(r, x, y):
    return r['x'] <= x <= r['x'] + r['w'] and r['y'] <= y <= r['y'] + r['h']


def facing_from(center, spawn):
    dx, dy = spawn[0] - center[0], spawn[1] - center[1]
    if abs(dx) >= abs(dy):
        return 'right' if dx >= 0 else 'left'
    return 'down' if dy >= 0 else 'up'


class Fixer:
    def __init__(self, maps_dir):
        self.dir = maps_dir
        self.maps = {p.stem: json.loads(p.read_text(encoding='utf-8')) for p in sorted(maps_dir.glob('*.json'))}
        self.changed = set()
        self.log = []
        self.hit_w, self.hit_h = load_hitbox()

    # --- 1. rectangles inside the image ---
    def clip_rects(self):
        for map_id, data in self.maps.items():
            width, height = int(data.get('width', 0)), int(data.get('height', 0))
            for category, key in GRID_KEYS.items():
                for index, item in enumerate(data.get(category, [])):
                    box = rect_of(item, key)
                    if box is None:
                        continue
                    x, y = max(0, box['x']), max(0, box['y'])
                    w = min(box['w'], width - x)
                    h = min(box['h'], height - y)
                    if (x, y, w, h) == (box['x'], box['y'], box['w'], box['h']):
                        continue
                    if w <= 0 or h <= 0:
                        self.log.append(f"[{map_id}] {category}[{index}] est entièrement hors de l'image : à supprimer ou à déplacer à la main.")
                        continue
                    self.log.append(f"[{map_id}] {category}[{index}] ({box['x']},{box['y']} {box['w']}x{box['h']}) -> ({x},{y} {w}x{h})")
                    box.update(x=int(x), y=int(y), w=int(w), h=int(h))
                    self.changed.add(map_id)

    # --- 2. door arrival points ---
    def free(self, target, x, y):
        width, height = int(target['width']), int(target['height'])
        if x < 0 or y < 0 or x >= width or y >= height:
            return False
        feet = {'x': x - self.hit_w / 2, 'y': y - self.hit_h / 2, 'w': self.hit_w, 'h': self.hit_h}
        if any(overlap(feet, w) for w in (rect_of(i, None) for i in target.get('walls', [])) if w):
            return False
        for door in target.get('doors', []):
            box = rect_of(door, 'rect')
            if box and contains(box, x, y):
                return False
        return True

    def spawn_errors(self, target, back, spawn):
        x, y = spawn
        box = back['rect']
        center = (box['x'] + box['w'] / 2, box['y'] + box['h'] / 2)
        problems = []
        if not self.free(target, x, y):
            problems.append('spawn bloqué')
        if math.hypot(x - center[0], y - center[1]) > 400:
            problems.append('spawn trop loin')
        return problems, facing_from(center, spawn)

    def candidate(self, target, back):
        box = back['rect']
        width, height = int(target['width']), int(target['height'])
        center = (box['x'] + box['w'] / 2, box['y'] + box['h'] / 2)
        edges = {
            'left': (box['x'], (1, 0), box['w'] / 2),
            'right': (width - (box['x'] + box['w']), (-1, 0), box['w'] / 2),
            'top': (box['y'], (0, 1), box['h'] / 2),
            'bottom': (height - (box['y'] + box['h']), (0, -1), box['h'] / 2),
        }
        _, normal, half = min(edges.values(), key=lambda e: e[0])
        lateral = (normal[1], normal[0])
        for gap in range(50, 301, 10):
            for shift in (0, 30, -30, 60, -60, 100, -100, 150, -150):
                x = round(center[0] + normal[0] * (half + gap) + lateral[0] * shift)
                y = round(center[1] + normal[1] * (half + gap) + lateral[1] * shift)
                if self.free(target, x, y) and math.hypot(x - center[0], y - center[1]) <= 380:
                    return (x, y)
        return None

    def fix_spawns(self):
        for map_id, data in self.maps.items():
            for door in data.get('doors', []):
                target_id = door.get('to')
                target = self.maps.get(target_id)
                if target is None:
                    continue
                back = next((d for d in target.get('doors', []) if d.get('to') == map_id and rect_of(d, 'rect')), None)
                if back is None:
                    self.log.append(f"[{map_id}] porte {door.get('id')}: pas de porte retour dans {target_id} (à créer à la main).")
                    continue
                spawn = door.get('spawn') or {}
                current = (int(spawn.get('x', -1)), int(spawn.get('y', -1)))
                problems, facing = self.spawn_errors(target, back, current)
                if not problems and door.get('facing') == facing:
                    continue
                if problems:
                    new = self.candidate(target, back)
                    if new is None:
                        self.log.append(f"[{map_id}] porte {door.get('id')}: aucun point d'arrivée libre devant la porte retour de {target_id} ({', '.join(problems)}) : à placer à la main.")
                        continue
                    box = back['rect']
                    facing = facing_from((box['x'] + box['w'] / 2, box['y'] + box['h'] / 2), new)
                    self.log.append(f"[{map_id}] porte {door.get('id')} -> {target_id}: spawn {current} -> {new}, facing {door.get('facing')} -> {facing} ({', '.join(problems)})")
                    door['spawn'] = {'x': new[0], 'y': new[1]}
                else:
                    self.log.append(f"[{map_id}] porte {door.get('id')} -> {target_id}: facing {door.get('facing')} -> {facing}")
                door['facing'] = facing
                self.changed.add(map_id)

    # --- 3. warnings: a wall on top of a door makes it unreachable ---
    def warn_wall_on_door(self):
        for map_id, data in self.maps.items():
            walls = [(i, rect_of(w, None)) for i, w in enumerate(data.get('walls', []))]
            for door in data.get('doors', []):
                box = rect_of(door, 'rect')
                if box is None:
                    continue
                for index, wall in walls:
                    if wall and overlap_ratio(wall, box) >= 0.8:
                        self.log.append(f"[{map_id}] ATTENTION walls[{index}] ({wall['x']},{wall['y']} {wall['w']}x{wall['h']}) "
                                        f"recouvre presque toute la porte \"{door.get('id')}\" : elle sera inatteignable. Réduisez ce mur.")

    def save(self):
        for map_id in sorted(self.changed):
            path = self.dir / f'{map_id}.json'
            path.write_text(json.dumps(self.maps[map_id], indent=2, ensure_ascii=False) + '\n', encoding='utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('--write', action='store_true', help='rewrite the JSON files (default: dry run)')
    parser.add_argument('--maps-dir', default=str(ROOT / 'assets/game/maps'))
    args = parser.parse_args()

    fixer = Fixer(Path(args.maps_dir))
    fixer.clip_rects()
    fixer.fix_spawns()
    fixer.warn_wall_on_door()
    if not fixer.log:
        print('Rien à corriger.')
        return 0
    print('\n'.join(fixer.log))
    if args.write:
        fixer.save()
        print(f"\n{len(fixer.changed)} fichier(s) réécrit(s) : {', '.join(sorted(fixer.changed))}.")
        print('Relancez : php bin/console app:maps:validate')
    else:
        print('\nSimulation seulement. Ajoutez --write pour appliquer.')
    return 0


if __name__ == '__main__':
    sys.exit(main())
