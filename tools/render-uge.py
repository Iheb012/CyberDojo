#!/usr/bin/env python3
"""Render hUGETracker ``.uge`` (v6) songs to OGG/WAV without a Game Boy.

This is a *build-time* tool, not a runtime dependency: it turns the licensed
source tracks in ``art-src/music/`` into the small audio files served from
``public/game/music/``.

The player mirrors the parts of hUGEDriver and the Game Boy APU that these
songs actually use:

* two pulse channels (duty cycle, length counter, hardware volume envelope),
* the wave channel (4-bit wavetable, NR32 volume code, 8-bit length counter),
* the noise channel (15/7-bit LFSR, NR43 clock divider).

Driver semantics implemented:

* effects only run on the row they are written on; most are skipped on that
  row's first tick (``Cxx`` retriggers there, ``Exx`` cuts when its parameter
  equals the current tick);
* ``1xx``/``2xx`` slide the *current* 11-bit period, ``4xy`` alternates between
  the playing note and note + ``y`` units every ``x + 1`` ticks, ``Bxx`` jumps
  to an order at the end of the row, ``Fxx`` changes the row speed;
* instrument subpatterns advance one row per tick, add ``row note - 36`` to
  the base note, apply their effect on that single tick, and support the jump
  column (including a self-jump to freeze the row);
* a position jump back into an already played row ends the render, giving one
  intro plus one loop instead of an endless file.

References: hUGEDriver ``hUGEDriver.asm``/``hUGE_note_table.inc`` and the
hUGETracker manual (uge-format, subpatterns, effect-reference).

Usage::

    python tools/render-uge.py (Get-ChildItem art-src/music/*.uge) -o public/game/music --format ogg

Requires ``numpy`` and (for OGG output) ``soundfile``:
``python -m pip install numpy soundfile``.
"""

from __future__ import annotations

import argparse
import struct
import sys
from dataclasses import dataclass, field
from pathlib import Path

import numpy as np

try:  # pragma: no cover - optional at import time so WAV works without it
    import soundfile as sf
except ImportError:  # pragma: no cover
    sf = None

SAMPLE_RATE = 44100

# The driver is ticked once per Game Boy frame.
FRAME_RATE = 4194304 / 70224  # 59.7275 Hz

NO_NOTE = 90
LAST_NOTE = 72

# include/hUGE_note_table.inc: index 0 is C3 in hUGETracker (65.4 Hz).
NOTE_TABLE = [
    44, 156, 262, 363, 457, 547, 631, 710, 786, 854,
    923, 986, 1046, 1102, 1155, 1205, 1253, 1297, 1339, 1379,
    1417, 1452, 1486, 1517, 1546, 1575, 1602, 1627, 1650, 1673,
    1694, 1714, 1732, 1750, 1767, 1783, 1798, 1812, 1825, 1837,
    1849, 1860, 1871, 1881, 1890, 1899, 1907, 1915, 1923, 1930,
    1936, 1943, 1949, 1954, 1959, 1964, 1969, 1974, 1978, 1982,
    1985, 1988, 1992, 1995, 1998, 2001, 2004, 2006, 2009, 2011,
    2013, 2015,
]

# NR11/NR21 duty patterns, in the order the APU steps through them.
DUTY_PATTERNS = (
    (1, 0, 0, 0, 0, 0, 0, 0),  # 12.5%
    (1, 1, 0, 0, 0, 0, 0, 0),  # 25%
    (1, 1, 1, 1, 0, 0, 0, 0),  # 50%
    (1, 1, 1, 1, 1, 1, 0, 0),  # 75%
)

# NR32 volume codes: 0 = mute, 1 = 100%, 2 = 50%, 3 = 25%.
WAVE_GAIN = (0.0, 1.0, 0.5, 0.25)


# --------------------------------------------------------------------------- #
# UGE parsing
# --------------------------------------------------------------------------- #
class Reader:
    def __init__(self, data: bytes) -> None:
        self.data = data
        self.pos = 0

    def u8(self) -> int:
        value = self.data[self.pos]
        self.pos += 1
        return value

    def u32(self) -> int:
        value = struct.unpack_from("<I", self.data, self.pos)[0]
        self.pos += 4
        return value

    def boolean(self) -> bool:
        return self.u8() != 0

    def shortstring(self) -> str:
        length = self.u8()
        raw = self.data[self.pos:self.pos + 255]
        self.pos += 255
        return raw[:length].decode("utf-8", "replace").rstrip()


@dataclass
class Cell:
    note: int = NO_NOTE
    instrument: int = 0
    jump: int = 0
    effect: int = 0
    param: int = 0


@dataclass
class Instrument:
    type: int
    name: str
    length: int
    length_enabled: bool
    volume: int
    vol_dir: int
    vol_change: int
    duty: int
    wave_volume: int
    wave: int
    noise_mode: int
    subpattern: bool
    rows: list[Cell] = field(default_factory=list)


@dataclass
class Song:
    name: str
    artist: str
    ticks: int
    duty: list[Instrument]
    wave: list[Instrument]
    noise: list[Instrument]
    wavetables: list[list[int]]
    patterns: dict[int, list[Cell]]
    orders: dict[str, list[int]]


def _read_cell(r: Reader) -> Cell:
    note = r.u32()
    instrument = r.u32()
    jump = r.u32()
    effect = r.u32()
    param = r.u8()
    return Cell(note=note, instrument=instrument, jump=jump, effect=effect, param=param)


def _read_instrument(r: Reader) -> Instrument:
    typ = r.u32()
    name = r.shortstring()
    length = r.u32()
    length_enabled = r.boolean()
    volume = r.u8()
    vol_dir = r.u32()
    vol_change = r.u8()
    r.u32()  # sweep time
    r.u32()  # sweep enabled
    r.u32()  # sweep shift
    duty = r.u8()
    wave_volume = r.u32()
    wave = r.u32()
    noise_mode = r.u32()
    subpattern = r.boolean()
    rows = [_read_cell(r) for _ in range(64)]
    return Instrument(
        type=typ,
        name=name,
        length=length,
        length_enabled=length_enabled,
        volume=volume,
        vol_dir=vol_dir,
        vol_change=vol_change,
        duty=duty,
        wave_volume=wave_volume,
        wave=wave,
        noise_mode=noise_mode,
        subpattern=subpattern,
        rows=rows,
    )


def parse_uge(path: Path) -> Song:
    r = Reader(path.read_bytes())
    version = r.u32()
    if version != 6:
        raise SystemExit(f"{path.name}: unsupported UGE version {version} (expected 6)")

    name = r.shortstring()
    artist = r.shortstring()
    r.shortstring()  # comment

    duty = [_read_instrument(r) for _ in range(15)]
    wave = [_read_instrument(r) for _ in range(15)]
    noise = [_read_instrument(r) for _ in range(15)]

    wavetables = [[r.u8() for _ in range(32)] for _ in range(16)]

    ticks = r.u32()
    r.boolean()  # timer based tempo (unused by these songs)
    r.u32()  # timer divider

    pattern_count = r.u32()
    patterns: dict[int, list[Cell]] = {}
    for _ in range(pattern_count):
        index = r.u32()
        patterns[index] = [_read_cell(r) for _ in range(64)]

    orders: dict[str, list[int]] = {}
    for key in ("duty1", "duty2", "wave", "noise"):
        stored = r.u32()
        orders[key] = [r.u32() for _ in range(max(0, stored - 1))]
        r.u32()  # trailing off-by-one filler

    return Song(
        name=name,
        artist=artist,
        ticks=ticks,
        duty=duty,
        wave=wave,
        noise=noise,
        wavetables=wavetables,
        patterns=patterns,
        orders=orders,
    )


# --------------------------------------------------------------------------- #
# APU helpers
# --------------------------------------------------------------------------- #
def _lfsr_sequence(width: int) -> np.ndarray:
    """One full period of the noise LFSR output as +/-1."""
    period = 32767 if width == 0 else 127
    mask = 0x7FFF if width == 0 else 0x7F
    tap = 14 if width == 0 else 6
    reg = mask
    out = np.empty(period, dtype=np.float32)
    for i in range(period):
        bit = (reg ^ (reg >> 1)) & 1
        reg = (reg >> 1) | (bit << tap)
        out[i] = -1.0 if reg & 1 else 1.0
    return out


LFSR_15 = _lfsr_sequence(0)
LFSR_7 = _lfsr_sequence(1)


def noise_nr43(note: int) -> int:
    """hUGEDriver get_note_poly(): map a noise note to an NR43 value."""
    a = (~(note + 192)) & 0xFF
    if a < 7:
        return a
    high = (a >> 2) - 1
    low = (a & 3) + 4
    return ((high << 4) | low) & 0xFF


def note_period(note: int) -> int:
    if note < 0:
        note = 0
    if note >= len(NOTE_TABLE):
        note = len(NOTE_TABLE) - 1
    return NOTE_TABLE[note]


# --------------------------------------------------------------------------- #
# Player / synth
# --------------------------------------------------------------------------- #
class Channel:
    def __init__(self, index: int) -> None:
        self.index = index
        self.note = 0
        self.instrument: Instrument | None = None
        self.period = 0
        self.volume = 0
        self.env_base = 0
        self.env_dir = 0
        self.env_pace = 0
        self.cut = False
        self.active = False
        self.trigger_tick = 0
        self.length_seconds: float | None = None
        self.duty = 2
        self.wave_gain = 1.0
        self.wave: list[int] = []
        self.noise_nr43 = 0
        self.noise_width = 0
        self.table_row = 0
        self.table: list[Cell] | None = None
        # synthesis state
        self.phase = 0.0
        self.wave_pos = 0.0
        self.lfsr_clocks = 0.0

    def playing_ok(self) -> bool:
        return self.active and not self.cut

    def retrigger(self, tick: int) -> None:
        self.trigger_tick = tick
        self.cut = False
        self.active = True
        self.phase = 0.0
        self.wave_pos = 0.0
        self.lfsr_clocks = 0.0


class Renderer:
    def __init__(self, song: Song) -> None:
        self.song = song
        self.ticks = max(1, song.ticks)
        self.order_index = 0
        self.row = 0
        self.tick = 0
        self.tick_counter = 0
        self.counter = 0
        self.pending_order: int | None = None
        self.pending_row: int | None = None
        self.visited = {(0, 0)}
        self.finished = False
        self.channels = [Channel(i) for i in range(4)]
        self._bank = (song.duty, song.duty, song.wave, song.noise)

    # -- pattern reading --------------------------------------------------- #
    def _channel_order(self, channel: int) -> list[int]:
        key = ("duty1", "duty2", "wave", "noise")[channel]
        return self.song.orders[key]

    def _current_cells(self) -> list[Cell]:
        cells = []
        for i in range(4):
            order = self._channel_order(i)
            if not order:
                cells.append(Cell())
                continue
            index = order[self.order_index % len(order)]
            cells.append(self.song.patterns.get(index, [Cell()] * 64)[self.row])
        return cells

    # -- per tick ---------------------------------------------------------- #
    def step(self) -> None:
        """Advance the driver by one tick."""
        cells = self._current_cells()

        for ch, cell in zip(self.channels, cells):
            if self.tick == 0:
                self._read_note(ch, cell)
            self._apply_effect(ch, cell.effect, cell.param, from_table=False)
            self._run_table(ch)

        # Bxx/Dxx/Fxx are global and are only actioned on the row's first tick.
        if self.tick == 0:
            for cell in cells:
                if cell.effect == 0xB:
                    self.pending_order = cell.param
                elif cell.effect == 0xD:
                    self.pending_row = cell.param
                elif cell.effect == 0xF:
                    self.ticks = max(1, cell.param)

        self._advance()

    def _read_note(self, ch: Channel, cell: Cell) -> None:
        # hUGEDriver ignores a note >= LAST_NOTE (72), including rests (90).
        if cell.note == NO_NOTE or cell.note >= LAST_NOTE:
            return

        ch.note = cell.note
        ch.period = note_period(cell.note)
        if ch.index == 3:
            ch.noise_nr43 = noise_nr43(cell.note)

        # The driver only retriggers when the row supplies an instrument;
        # a bare note just retunes the channel without restarting its envelope.
        if cell.instrument:
            self._apply_instrument(ch, self._bank[ch.index][cell.instrument - 1])
            ch.retrigger(self.tick_counter)

    def _apply_instrument(self, ch: Channel, inst: Instrument) -> None:
        ch.instrument = inst
        if ch.index == 2:
            ch.wave = self.song.wavetables[inst.wave % 16]
            ch.wave_gain = WAVE_GAIN[inst.wave_volume & 3]
        elif ch.index == 3:
            ch.volume = inst.volume
            ch.env_base = inst.volume
            ch.env_dir = inst.vol_dir & 1
            ch.env_pace = inst.vol_change & 7
            ch.noise_width = inst.noise_mode & 1
            ch.noise_nr43 = noise_nr43(ch.note)
        else:
            ch.duty = inst.duty & 3
            ch.volume = inst.volume
            ch.env_base = inst.volume
            ch.env_dir = inst.vol_dir & 1
            ch.env_pace = inst.vol_change & 7

        # Pulse/noise length counters are 6-bit, CH3's is 8-bit (see NRx1/NR31).
        if inst.length_enabled:
            maximum = 256 if ch.index == 2 else 64
            ch.length_seconds = (maximum - inst.length) / 256.0
        else:
            ch.length_seconds = None

        ch.table = inst.rows if inst.subpattern else None
        ch.table_row = 0

    def _set_volume(self, ch: Channel, param: int) -> None:
        # Cxy: x is written to the envelope bits, y is the new volume, and the
        # note is retriggered. On CH3 the 4-bit volume is quantised to NR32.
        volume = param & 0x0F
        envelope = param >> 4
        ch.env_base = volume
        ch.env_dir = (envelope >> 3) & 1
        ch.env_pace = envelope & 7
        if ch.index == 2:
            if volume == 0:
                ch.wave_gain = 0.0
            elif volume < 5:
                ch.wave_gain = WAVE_GAIN[3]
            elif volume < 10:
                ch.wave_gain = WAVE_GAIN[2]
            else:
                ch.wave_gain = WAVE_GAIN[1]
        else:
            ch.volume = volume
        ch.retrigger(self.tick_counter)

    def _cut(self, ch: Channel) -> None:
        ch.cut = True
        if ch.index == 2:
            ch.wave_gain = 0.0
        else:
            ch.volume = 0

    def _apply_effect(self, ch: Channel, code: int, param: int, from_table: bool) -> None:
        if not code and not param:
            return

        # In the tracker grid most effects are skipped on tick zero. Arpeggio
        # and note-cut run on every tick; Cxx only on tick zero. Subpattern
        # effects skip the tick-zero guard because each subpattern row is a
        # single tick.
        first_tick = self.tick == 0 and not from_table

        if code == 0xC:
            if first_tick or from_table:
                self._set_volume(ch, param)
        elif code == 0xE:
            if param < self.ticks and self.tick == param:
                self._cut(ch)
        elif code == 0x0:  # 0xy arpeggio (semitone offsets)
            phase = (self.counter - 1) % 3
            offset = (param & 0x0F, param >> 4, 0)[phase]
            ch.period = note_period(ch.note + offset)
        elif not first_tick:
            if code == 0x1:  # portamento up
                ch.period = min(2047, ch.period + param)
            elif code == 0x2:  # portamento down
                ch.period = max(0, ch.period - param)
            elif code == 0x4:  # 4xy vibrato (units, not semitones)
                base = note_period(ch.note)
                ch.period = base + (param & 0x0F) if (self.counter & (param >> 4)) == 0 else base
            elif code == 0x9:  # change timbre
                if ch.index in (0, 1):
                    ch.duty = (param >> 6) & 3
                elif ch.index == 2:
                    ch.wave = self.song.wavetables[param % 16]
                    ch.retrigger(self.tick_counter)
                else:
                    ch.noise_width = bool(param & 0x08)

    def _run_table(self, ch: Channel) -> None:
        if ch.table is None:
            return
        if ch.table_row >= 64:
            ch.table_row = 0
        cell = ch.table[ch.table_row]
        ch.table_row += 1

        if cell.note != NO_NOTE and cell.note < 256:
            # A subpattern note is an offset in note-table indices: the driver
            # adds (row note - 36) to the channel's base note.
            note = ch.note + cell.note - 36
            ch.period = note_period(note)
            if ch.index == 3:
                ch.noise_nr43 = noise_nr43(note)

        self._apply_effect(ch, cell.effect, cell.param, from_table=True)

        # The jump column is 1-based. A jump to its own row freezes the table.
        if cell.jump:
            ch.table_row = cell.jump - 1

    def _advance(self) -> None:
        self.counter = (self.counter + 1) & 0xFF
        self.tick_counter += 1
        self.tick += 1
        if self.tick < self.ticks:
            return

        self.tick = 0
        if self.pending_order is not None:
            order = len(self._channel_order(0))
            self.order_index = self.pending_order % order if order else 0
            self.row = 0
            self.pending_order = None
        elif self.pending_row is not None:
            self.order_index += 1
            self.row = self.pending_row
            self.pending_row = None
        else:
            self.row += 1
            if self.row >= 64:
                self.row = 0
                self.order_index += 1

        # Rendering one intro plus one loop is enough for a background track.
        if self.order_index >= len(self._channel_order(0)):
            self.finished = True
            return
        position = (self.order_index, self.row)
        if position in self.visited:
            self.finished = True
        else:
            self.visited.add(position)

    # -- synthesis --------------------------------------------------------- #
    def _length_expired(self, ch: Channel) -> bool:
        if ch.length_seconds is None:
            return False
        elapsed = (self.tick_counter - ch.trigger_tick) / FRAME_RATE
        return elapsed >= ch.length_seconds

    def _envelope(self, ch: Channel) -> int:
        if ch.cut or not ch.playing_ok() or self._length_expired(ch):
            return 0
        if ch.env_pace == 0:
            return ch.env_base
        elapsed = (self.tick_counter - ch.trigger_tick) / FRAME_RATE
        # Hardware envelope: one step every 2^pace / 256 seconds.
        steps = int(elapsed * 256.0 / (2 ** ch.env_pace))
        if ch.env_dir == 0:
            return min(15, ch.env_base + steps)
        return max(0, ch.env_base - steps)

    def render_block(self, n: int) -> np.ndarray:
        out = np.zeros(n, dtype=np.float32)
        t = np.arange(n, dtype=np.float32) / SAMPLE_RATE

        for ch in self.channels:
            if ch.index == 2:
                if not ch.wave or ch.cut or ch.wave_gain <= 0 or self._length_expired(ch):
                    continue
                freq = 65536.0 / max(1, 2048 - ch.period)
                step = freq * 32.0 / SAMPLE_RATE
                pos = (ch.wave_pos + step * np.arange(n, dtype=np.float32)) % 32.0
                table = np.array(ch.wave, dtype=np.float32)
                wave = (table[pos.astype(np.int32)] - 7.5) / 7.5
                out += wave * ch.wave_gain
                ch.wave_pos = float((ch.wave_pos + step * n) % 32.0)
                continue

            vol = self._envelope(ch)
            if vol <= 0:
                continue

            if ch.index in (0, 1):
                freq = 131072.0 / max(1, 2048 - ch.period)
                phase = (ch.phase + freq * t) % 1.0
                pattern = np.array(DUTY_PATTERNS[ch.duty & 3], dtype=np.float32)
                idx = (phase * 8).astype(np.int32) & 7
                wave = pattern[idx] * 2.0 - 1.0
                out += wave * (vol / 15.0)
                ch.phase = float((ch.phase + freq * n / SAMPLE_RATE) % 1.0)

            else:
                nr43 = ch.noise_nr43
                shift = nr43 >> 4
                divisor = nr43 & 0x07
                divisor = 0.5 if divisor == 0 else float(divisor)
                clock = 262144.0 / (divisor * (2 ** (shift + 1)))
                seq = LFSR_7 if ch.noise_width else LFSR_15
                clocks = (ch.lfsr_clocks + clock * t).astype(np.int64)
                idx = clocks % len(seq)
                out += seq[idx] * (vol / 15.0)
                ch.lfsr_clocks = (ch.lfsr_clocks + clock * n / SAMPLE_RATE) % (len(seq) * 64)

        return out


def render(song: Song, max_seconds: float = 400.0) -> np.ndarray:
    player = Renderer(song)
    blocks: list[np.ndarray] = []
    samples_per_tick = SAMPLE_RATE / FRAME_RATE
    carry = 0.0
    total = 0

    while not player.finished:
        carry += samples_per_tick
        n = int(carry)
        carry -= n
        blocks.append(player.render_block(n))
        total += n
        player.step()
        if total / SAMPLE_RATE > max_seconds:
            break

    audio = np.concatenate(blocks) if blocks else np.zeros(1, dtype=np.float32)
    return audio


def post_process(audio: np.ndarray) -> np.ndarray:
    """Normalise and add a short fade in/out."""
    if audio.size == 0:
        return audio
    audio = audio - float(audio.mean())

    peak = float(np.max(np.abs(audio)))
    if peak > 0:
        audio = audio / peak * 0.89

    fade = int(0.05 * SAMPLE_RATE)
    if audio.size > 2 * fade:
        ramp = np.linspace(0.0, 1.0, fade, dtype=np.float32)
        audio[:fade] *= ramp
        audio[-fade:] *= ramp[::-1]
    return audio.astype(np.float32)


def write_audio(audio: np.ndarray, path: Path, fmt: str, quality: float) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    if sf is None:
        raise SystemExit("soundfile is required to write audio: pip install soundfile")
    if fmt == "wav":
        sf.write(path, audio, SAMPLE_RATE, subtype="PCM_16")
        return
    # soundfile >= 0.12 calls the Vorbis quality setting "compression_level".
    # Feed the encoder in blocks: libsndfile's Vorbis backend overflows its
    # stack when handed a multi-minute buffer in a single write.
    with sf.SoundFile(
        path, "w", SAMPLE_RATE, 1,
        format="OGG", subtype="VORBIS", compression_level=quality,
    ) as out:
        block = SAMPLE_RATE
        for start in range(0, audio.size, block):
            out.write(audio[start:start + block])


def slugify(value: str) -> str:
    out = []
    for ch in value.lower():
        if ch.isalnum():
            out.append(ch)
        elif out and out[-1] != "-":
            out.append("-")
    return "".join(out).strip("-")


def main(argv: list[str]) -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("inputs", nargs="+", type=Path, help=".uge source files")
    parser.add_argument("-o", "--out", type=Path, required=True, help="output directory")
    parser.add_argument("--format", choices=("ogg", "wav"), default="ogg")
    parser.add_argument("--quality", type=float, default=0.6, help="OGG Vorbis quality (0-1)")
    parser.add_argument("--max-seconds", type=float, default=400.0)
    args = parser.parse_args(argv[1:])

    for source in args.inputs:
        song = parse_uge(source)
        audio = post_process(render(song, args.max_seconds))
        target = args.out / f"{slugify(source.stem)}.{args.format}"
        write_audio(audio, target, args.format, args.quality)
        seconds = audio.size / SAMPLE_RATE
        peak = float(np.max(np.abs(audio))) if audio.size else 0.0
        size_kb = target.stat().st_size / 1024
        print(f"{source.name} -> {target.name}  {seconds:6.1f}s  peak={peak:.2f}  {size_kb:7.0f} KiB")
    return 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv))
