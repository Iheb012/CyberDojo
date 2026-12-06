"""Build the CTF window frame from the blank neon terminal mock-up.

Input : art-src/raw/Neon_Purple_System_Terminal.png (1672x941, blank screen, '[S] System' title)
Output: public/game/ui/ctf-frame.jpg

The baked '[S] System' title and gear are painted over with the title-bar colour so the game
can print its own title on top (assets/game/ctf-window.js). Everything else is kept as is.
"""
from pathlib import Path

from PIL import Image
import numpy as np

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'art-src' / 'raw' / 'Neon_Purple_System_Terminal.png'
OUT = ROOT / 'public' / 'game' / 'ui' / 'ctf-frame.jpg'

im = Image.open(SRC).convert('RGB')
a = np.array(im)
X0, X1, Y0, Y1, SAMPLE = 62, 340, 24, 86, 346
for y in range(Y0, Y1):
    a[y, X0:X1] = a[y, SAMPLE]
Image.fromarray(a).save(OUT, quality=92)
print(OUT, im.size)


# Arena frame (title '[C] CTF' and flag are part of the art, nothing to repaint):
ARENA_SRC = ROOT / 'art-src' / 'raw' / 'Retro-Futuristic_CTF_Terminal_Interface.png'
ARENA_OUT = ROOT / 'public' / 'game' / 'ui' / 'ctf-arena-frame.jpg'
Image.open(ARENA_SRC).convert('RGB').save(ARENA_OUT, quality=92)
print(ARENA_OUT)
