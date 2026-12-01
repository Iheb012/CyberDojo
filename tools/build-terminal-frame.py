"""Build the terminal-only window frame from the full CyberSec Terminal mock-up.

Drops the sidebar and the right-hand panels, re-stitches the title bar and the
status bar, blanks the terminal screen and trims its height. The game draws the
text itself on top (assets/game/terminal.js).

Input : art-src/raw/CyberSec_Terminal_Pixel_Interface.png  (1672x941, kept out of
        art-src/ so convert-art.py does not turn it into a map)
Output: art-src/terminal-frame.jpg (1067x761)  ->  convert-art.py copies it to
        public/game/ui/
"""
from pathlib import Path

from PIL import Image, ImageDraw
import numpy as np

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / 'art-src' / 'raw' / 'CyberSec_Terminal_Pixel_Interface.png'
im=Image.open(SRC).convert('RGB')
W,H=im.size                      # 1672 x 941

# --- source cut lines (original pixels) ---
A_END, B_END = 113, 822          # title band | middle band | bottom bar band
L_STRIP = 32                     # outer frame, left
T0, T1 = 296, 1298               # terminal block (sidebar and right panel dropped)
R0 = 1639                        # outer frame, right
CUT0, CUT_H = 330, 180           # rows removed from the (blank) terminal body
NEW_W = L_STRIP + (T1-T0) + (W-R0)       # 1067
NEW_H = H - CUT_H                         # 761

out = Image.new('RGB',(NEW_W,NEW_H))

# ---- band A: title bar = [icons+title] + filler + [window buttons]
LA, RA = 565, 1410
fillA = NEW_W - LA - (W-RA)
out.paste(im.crop((0,0,LA,A_END)),(0,0))
out.paste(im.crop((LA,0,LA+fillA,A_END)),(LA,0))
out.paste(im.crop((RA,0,W,A_END)),(LA+fillA,0))

# ---- band B: left strip + terminal + right strip, with CUT rows removed
def band_b(x0,x1,dest_x):
    top = im.crop((x0,A_END,x1,CUT0))
    bot = im.crop((x0,CUT0+CUT_H,x1,B_END))
    out.paste(top,(dest_x,A_END))
    out.paste(bot,(dest_x,A_END+top.height))
band_b(0,L_STRIP,0)
band_b(T0,T1,L_STRIP)
band_b(R0,W,L_STRIP+(T1-T0))
b_end_new = A_END + (CUT0-A_END) + (B_END-(CUT0+CUT_H))   # new y where band C starts

# ---- band C: bottom bar = [? icon] + stretched clean middle + [right end]
LC, RC = 112, 1630
fillC = NEW_W - LC - (W-RC)
mid = im.crop((640,B_END,1360,H)).resize((fillC,H-B_END),Image.LANCZOS)
out.paste(im.crop((0,B_END,LC,H)),(0,b_end_new))
out.paste(mid,(LC,b_end_new))
out.paste(im.crop((RC,B_END,W,H)),(LC+fillC,b_end_new))
assert b_end_new+(H-B_END)==NEW_H, (b_end_new,NEW_H)

# ---- blank the terminal screen (logo, text, prompt, scrollbar) with a rounded rect
IX0, IX1 = L_STRIP+(317-T0), L_STRIP+(1279-T0)     # interior x (new coords)
IY0, IY1 = 122, 799-CUT_H                           # interior y (new coords)
mask = Image.new('L',out.size,0)
ImageDraw.Draw(mask).rounded_rectangle((IX0,IY0,IX1,IY1),radius=8,fill=255)
fill = Image.new('RGB',out.size,(3,7,10))
out = Image.composite(fill,out,mask)

# ---- cleanup 1: leftover glow of the old sidebar's "Home" button on the left frame
arr = np.array(out)
clean = arr[232:240, 0:32].mean(axis=0)          # 8 clean frame rows, averaged
for y in range(A_END, 193):
    arr[y, 0:32] = clean.round().astype('uint8')
# ---- cleanup 2: notch/dots where the bottom bar's icon cell used to end
left = arr[b_end_new:NEW_H, 101].astype(float)
right = arr[b_end_new:NEW_H, 140].astype(float)
for x in range(101, 140):
    t = (x - 101) / 39
    arr[b_end_new:NEW_H, x] = ((1 - t) * left + t * right).round().astype('uint8')
out = Image.fromarray(arr)
out.save(ROOT / 'art-src' / 'terminal-frame.jpg', quality=93, subsampling=0, optimize=True)
print('terminal-frame.jpg',out.size,'interior',(IX0,IY0,IX1,IY1),'bandC starts',b_end_new,'fillA',fillA,'fillC',fillC)
