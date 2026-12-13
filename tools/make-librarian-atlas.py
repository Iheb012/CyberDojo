#!/usr/bin/env python3
"""Builds the Librarian's game atlas from the hand-made sheet art-src/Librarian.png.

Input sheet: 4 rows x 4 groups. Rows = idle (2 frames), walk (3), talk (3), poses (2: book, pointing, thinking, reading).
Groups = facing down, left, up, right. Frames are cut automatically (touching frames are split at the
quietest column) and shrunk so that the pixel blocks of the art become real pixels (nearest-neighbour friendly).

Output: public/game/sprites/character_librarian_atlas.png (+ a copy in art-src/), read by the engine like the Sensei's:
  cell CELL_W x CELL_H, row = anim * 4 + direction, anims = idle walk talk think, dirs = down left up right,
  column = frame. "think" reuses the thinking pose (row 4, 3rd group) for every direction.

Needs Pillow, numpy and scipy:  pip install pillow numpy scipy
Usage (project root):  python tools/make-librarian-atlas.py
"""
import sys
from pathlib import Path

import numpy as np
from PIL import Image
from scipy import ndimage as ndi

ROOT = Path(__file__).resolve().parent.parent
SOURCE = ROOT / 'art-src/Librarian.png'
OUTPUTS = [ROOT / 'public/game/sprites/character_librarian_atlas.png', ROOT / 'art-src/character_librarian_atlas.png']

FRAMES = {'idle': 2, 'walk': 3, 'talk': 3, 'think': 2}   # frames per animation in the sheet
SHEET_ROW = {'idle': 0, 'walk': 1, 'talk': 2}            # sheet row of each animation
BODY_HEIGHT = 43                                         # body height in atlas pixels (the Sensei's is 43)
CELL_W, CELL_H = 40, 52
ALPHA_MIN = 40


def split_blob(mask, x0, x1, pieces):
    """Cut a blob that holds several touching frames at the columns with the fewest pixels."""
    columns = mask.sum(axis=0)
    cuts = [x0]
    step = (x1 - x0) / pieces
    for i in range(1, pieces):
        target = int(x0 + i * step)
        window = range(max(cuts[-1] + 10, target - 22), min(x1 - 10, target + 22))
        cuts.append(min(window, key=lambda x: columns[x]))
    cuts.append(x1)
    return list(zip(cuts[:-1], cuts[1:]))


def cut_frames(image):
    alpha = np.array(image)[..., 3]
    mask = alpha > ALPHA_MIN
    labels, count = ndi.label(ndi.binary_dilation(mask, iterations=7))
    groups = {}
    for index, box in enumerate(ndi.find_objects(labels), 1):
        ys, xs = box
        row, group = int(((ys.start + ys.stop) / 2) // 256), int(((xs.start + xs.stop) / 2) // 384)
        groups.setdefault((row, group), []).append((xs.start, xs.stop, ys.start, ys.stop))

    # Width of one frame: median of the blobs that obviously hold a single frame.
    singles = sorted(b[1] - b[0] for blobs in groups.values() for b in blobs if b[1] - b[0] < 150)
    single = singles[len(singles) // 2]

    frames = {}
    for (row, group), blobs in groups.items():
        expected = {0: 2, 1: 3, 2: 3, 3: 2}[row]
        blobs.sort()
        ranges = []
        for x0, x1, y0, y1 in blobs:
            pieces = max(1, round((x1 - x0) / single)) if len(blobs) < expected else 1
            ranges += [(a, b, y0, y1, pieces > 1) for a, b in split_blob(mask, x0, x1, pieces)]
        if len(ranges) != expected:
            sys.exit(f'row {row} group {group}: found {len(ranges)} frames, expected {expected}')
        frames[(row, group)] = ranges
    return frames


def trim_and_shrink(image, box, scale):
    x0, x1, y0, y1, was_split = box
    crop = image.crop((x0, y0, x1, y1))
    pixels = np.array(crop)
    # Frames cut out of a touching blob carry slivers of their neighbour along the cut: drop the small
    # pieces that touch the cut edges. Small loose specks are dropped everywhere.
    labels, count = ndi.label(pixels[..., 3] > ALPHA_MIN)
    if count > 1:
        areas = ndi.sum(np.ones_like(labels), labels, range(1, count + 1))
        biggest = int(np.argmax(areas)) + 1
        drop = []
        for i, area in enumerate(areas, 1):
            if i == biggest:
                continue
            on_edge = bool(was_split and (np.any(labels[:, 0] == i) or np.any(labels[:, -1] == i)))
            if area < 0.01 * areas[biggest - 1] or (on_edge and area < 0.5 * areas[biggest - 1]):
                drop.append(i)
        if drop:
            pixels[np.isin(labels, drop)] = 0
            crop = Image.fromarray(pixels, 'RGBA')
    solid = crop.getchannel('A').point(lambda v: 255 if v > ALPHA_MIN else 0).getbbox()
    crop = crop.crop(solid)
    size = (max(1, round(crop.width * scale)), max(1, round(crop.height * scale)))
    small = crop.convert('RGBa').resize(size, Image.LANCZOS).convert('RGBA')
    alpha = small.getchannel('A').point(lambda v: 255 if v >= 128 else 0)   # no half-transparent halo
    small.putalpha(alpha)
    return small


def main():
    if not SOURCE.is_file():
        sys.exit(f'Missing {SOURCE}')
    image = Image.open(SOURCE).convert('RGBA')
    frames = cut_frames(image)

    tallest = max(b[3] - b[2] for ranges in frames.values() for b in ranges)
    scale = BODY_HEIGHT / tallest
    anims = ['idle', 'walk', 'talk', 'think']
    atlas = Image.new('RGBA', (3 * CELL_W, 16 * CELL_H), (0, 0, 0, 0))
    idle_down = None
    for a_index, anim in enumerate(anims):
        for d_index in range(4):
            sheet_row, group = (3, 2) if anim == 'think' else (SHEET_ROW[anim], d_index)
            for f_index, box in enumerate(frames[(sheet_row, group)][:FRAMES[anim]]):
                sprite = trim_and_shrink(image, box, scale)
                if sprite.width > CELL_W or sprite.height > CELL_H:
                    sys.exit(f'{anim}/{d_index}/{f_index}: {sprite.size} does not fit the {CELL_W}x{CELL_H} cell')
                left = f_index * CELL_W + (CELL_W - sprite.width) // 2
                top = (a_index * 4 + d_index) * CELL_H + CELL_H - sprite.height - 1
                atlas.alpha_composite(sprite, (left, top))
                if anim == 'idle' and d_index == 0 and f_index == 0:
                    idle_down = sprite.size

    for path in OUTPUTS:
        path.parent.mkdir(parents=True, exist_ok=True)
        atlas.save(path)
        print('written', path.relative_to(ROOT))
    print(f'scale {scale:.3f}; atlas {atlas.size}; cell {CELL_W}x{CELL_H}; idle-down body {idle_down[0]}x{idle_down[1]} px')


if __name__ == '__main__':
    main()
