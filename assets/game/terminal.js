// Terminal of the dojo computer ("computer-desk").
//
// The window is pure DOM on top of the artwork (terminal-frame.jpg). Every value it
// prints comes from `host`, an adapter the game controller builds around the real
// server data (see buildTerminalHost() in assets/controllers/game_controller.js), and
// is written with textContent only: usernames and challenge titles are never HTML.
//
// host = {
//   user: { name: string, roles: string[] },
//   rooms: string[],                                   // every room id
//   currentRoom(): { id, name, doors: [{ id, to, facing }] },
//   roomName(id): Promise<string>,
//   fetchObjects(roomId): Promise<object[] | null>,    // GET /labs/{id}/objets
//   fetchChallenge(id): Promise<object | null>,        // GET /challenges/{id}
//   checkAccess(roomId): Promise<{ allowed, message }>,// POST /salles/{id}/acces
//   skins: { list(): [{ id, name, price, owned, equipped }], equip(id): boolean },
//   coins(): number,
//   openShop(): void,
//   close(): void,
// }

const HISTORY = []; // survives closing and re-opening the terminal
const HISTORY_MAX = 100;
const OUTPUT_MAX = 700; // lines kept in the window
const PROGRESS_TTL = 20000;

const BANNER = [
  "  ____      _               ____        _",
  " / ___|   _| |__   ___ _ __|  _ \\  ___ (_) ___",
  "| |  | | | | '_ \\ / _ \\ '__| | | |/ _ \\| |/ _ \\",
  "| |__| |_| | |_) |  __/ |  | |_| | (_) | | (_) |",
  " \\____\\__, |_.__/ \\___|_|  |____/ \\___// |\\___/",
  "      |___/                          |__/",
];

const TIPS = [
  'Un mot de passe long vaut mieux qu’un mot de passe compliqué.',
  'Ne réutilise jamais le même mot de passe sur deux services.',
  'Le chiffrement n’est pas du hachage : on déchiffre, on ne « dé-hache » pas.',
  'Base64 n’est pas du chiffrement, c’est un simple encodage.',
  'Avant d’attaquer, lis : la moitié des flags sont dans l’énoncé.',
  'Vérifie toujours l’URL avant de saisir tes identifiants (hameçonnage).',
  'Un bon analyste note tout : commandes, hypothèses, impasses.',
  'Mets à jour tes logiciels : la plupart des failles exploitées sont déjà corrigées.',
  'Le principe du moindre privilège : donne juste les droits nécessaires.',
  'En OSINT, croise toujours deux sources avant de conclure.',
  'Un flag ressemble à CYBERDOJO{...} : ne le partage pas avec les autres élèves.',
  'La patience est la première arme du hacker.',
];

// ---------- small helpers ----------

function h(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined && text !== null) node.textContent = text;
  return node;
}

function tokenize(line) {
  const out = [];
  const pattern = /"([^"]*)"|'([^']*)'|(\S+)/g;
  let match;
  while ((match = pattern.exec(line)) !== null) out.push(match[1] ?? match[2] ?? match[3]);
  return out;
}

const pad = (value, width) => {
  const text = String(value);
  return text.length > width ? `${text.slice(0, width - 1)}…` : text.padEnd(width);
};
const padLeft = (value, width) => String(value).padStart(width);
const bar = (value, total, width = 20) => {
  const filled = total > 0 ? Math.round((value / total) * width) : 0;
  return '█'.repeat(filled) + '░'.repeat(width - filled);
};
function wrap(text, width) {
  const lines = [];
  let line = '';
  for (const word of String(text).split(' ')) {
    if (line && `${line} ${word}`.length > width) {
      lines.push(line);
      line = word;
    } else {
      line = line ? `${line} ${word}` : word;
    }
  }
  if (line) lines.push(line);
  return lines;
}
const plural = (n, one, many) => (n > 1 ? many : one);

function duration(ms) {
  const total = Math.max(0, Math.floor(ms / 1000));
  const hours = Math.floor(total / 3600);
  const minutes = Math.floor((total % 3600) / 60);
  const seconds = total % 60;
  if (hours) return `${hours} h ${minutes} min ${seconds} s`;
  if (minutes) return `${minutes} min ${seconds} s`;
  return `${seconds} s`;
}

function distance(a, b) {
  const row = Array.from({ length: b.length + 1 }, (_, i) => i);
  for (let i = 1; i <= a.length; i += 1) {
    let prev = row[0];
    row[0] = i;
    for (let j = 1; j <= b.length; j += 1) {
      const tmp = row[j];
      row[j] = Math.min(row[j] + 1, row[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1));
      prev = tmp;
    }
  }
  return row[b.length];
}

async function mapLimit(items, limit, task) {
  const results = new Array(items.length);
  let next = 0;
  const worker = async () => {
    while (next < items.length) {
      const index = next;
      next += 1;
      results[index] = await task(items[index], index);
    }
  };
  await Promise.all(Array.from({ length: Math.min(limit, items.length) }, worker));
  return results;
}

async function digest(algorithm, text) {
  if (!globalThis.crypto?.subtle) {
    throw new Error('Le hachage demande une page sécurisée (https ou localhost).');
  }
  const buffer = await crypto.subtle.digest(algorithm, new TextEncoder().encode(text));
  return [...new Uint8Array(buffer)].map((b) => b.toString(16).padStart(2, '0')).join('');
}

const toBase64 = (text) => btoa(String.fromCharCode(...new TextEncoder().encode(text)));
const fromBase64 = (text) => new TextDecoder('utf-8', { fatal: true })
  .decode(Uint8Array.from(atob(text), (c) => c.charCodeAt(0)));
const toHex = (text) => [...new TextEncoder().encode(text)]
  .map((b) => b.toString(16).padStart(2, '0')).join(' ');
const fromHex = (text) => {
  const clean = text.replace(/0x|[\s,:-]/gi, '');
  if (!/^([0-9a-f]{2})+$/i.test(clean)) throw new Error('hexadécimal invalide');
  const bytes = clean.match(/../g).map((pair) => Number.parseInt(pair, 16));
  return new TextDecoder('utf-8', { fatal: true }).decode(Uint8Array.from(bytes));
};
const caesar = (text, shift) => text.replace(/[a-z]/gi, (char) => {
  const base = char <= 'Z' ? 65 : 97;
  return String.fromCharCode(((char.charCodeAt(0) - base + shift) % 26 + 26) % 26 + base);
});

// ---------- the terminal ----------

export class GameTerminal {
  constructor(host, { art = '' } = {}) {
    this.host = host;
    this.art = art;
    this.busy = false;
    this.aborted = false;
    this.destroyed = false;
    this.sleepers = new Set();
    this.progressCache = null;
    this.details = new Map();
    this.historyIndex = HISTORY.length;
    this.draft = '';
    this.openedAt = performance.now();
    this.commands = this.buildCommands();
    this.aliases = {
      man: 'help', '?': 'help', ls: 'doors', me: 'profile', coins: 'wallet',
      quit: 'exit', logout: 'exit', cls: 'clear', sensei: 'fortune', coin: 'wallet',
    };
    this.build();
  }

  // ----- DOM -----

  build() {
    const overlay = h('div', 'game-overlay is-terminal');
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) this.host.close();
    });

    const panel = h('div', 'game-term-panel');
    const missingArt = (url) => {
      console.warn(`Terminal artwork not found: ${url}`);
      panel.classList.add('no-art');
      panel.append(h('p', 'game-term-missing', `Image introuvable : ${url || '(aucune URL)'}`));
    };
    if (this.art) {
      const art = h('img', 'game-term-art');
      art.alt = '';
      art.draggable = false;
      art.addEventListener('error', () => {
        art.remove();
        missingArt(this.art);
      });
      art.src = this.art;
      panel.append(art);
    } else {
      missingArt('');
    }

    // Invisible buttons on the drawn close (X) and help (?) icons.
    const close = h('button', 'game-term-hit game-term-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Fermer le terminal');
    close.addEventListener('click', () => this.host.close());
    const help = h('button', 'game-term-hit game-term-help');
    help.type = 'button';
    help.setAttribute('aria-label', 'Afficher l’aide');
    help.addEventListener('click', () => this.submit('help'));

    this.screen = h('div', 'game-term-screen');
    this.output = h('div', 'game-term-output');
    this.output.setAttribute('role', 'log');
    this.output.setAttribute('aria-live', 'polite');
    this.inputLine = h('div', 't-input-line');
    this.prompt = h('span', 't-prompt');
    this.fillPrompt(this.prompt);
    this.input = h('input', 't-input');
    this.input.type = 'text';
    this.input.maxLength = 300;
    this.input.autocomplete = 'off';
    this.input.spellcheck = false;
    this.input.autocapitalize = 'off';
    this.input.setAttribute('aria-label', 'Ligne de commande');
    this.input.addEventListener('keydown', (event) => this.onKeyDown(event));
    this.inputLine.append(this.prompt, this.input);
    this.screen.append(this.output, this.inputLine);
    this.screen.addEventListener('click', () => {
      if (!window.getSelection()?.toString()) this.input.focus();
    });

    const status = h('div', 'game-term-status');
    status.append(h('span', 'game-term-keys', 'Tab compléter · ↑↓ historique · Ctrl+C stop · Échap quitter'));
    this.state = h('span', 'game-term-state');
    this.stateDot = h('i', 'game-term-dot');
    this.stateText = h('span', null, 'Terminal en ligne');
    this.state.append(this.stateDot, this.stateText);
    status.append(this.state);

    panel.append(close, help, this.screen, status);
    overlay.append(panel);
    this.overlay = overlay;
  }

  get element() {
    return this.overlay;
  }

  /** Called once the overlay is in the page: prints the welcome screen and focuses. */
  start() {
    const name = this.displayName();
    for (const row of BANNER) this.line(row, 'ok');
    this.line('');
    this.line([['Bienvenue, ', ''], [name, 'user'], [' !', '']]);
    this.line([['Tapez ', ''], ['help', 'key'], [' pour voir les commandes disponibles.', '']]);
    const room = this.host.currentRoom?.();
    this.line(`Session ouverte le ${new Date().toLocaleString('fr-FR')} · salle : ${room?.name ?? room?.id ?? '?'}`, 'dim');
    this.line('');
    // The E key that opened the terminal must not be typed into it.
    setTimeout(() => this.input.focus(), 40);
  }

  destroy() {
    this.destroyed = true;
    this.abort();
  }

  displayName() {
    return this.host.user?.name || 'invité';
  }

  shortName() {
    const raw = this.displayName();
    return (raw.includes('@') ? raw.split('@')[0] : raw).slice(0, 14) || 'invité';
  }

  fillPrompt(node) {
    node.replaceChildren(
      h('span', 't-ok', this.shortName()),
      h('span', 't-info', '@dojo'),
      h('span', null, ':~$ '),
    );
  }

  // ----- output -----

  line(parts, cls = '') {
    const row = h('div', cls ? `t-line t-${cls}` : 't-line');
    if (typeof parts === 'string') {
      row.textContent = parts === '' ? '\u00a0' : parts;
    } else {
      for (const [text, partClass] of parts) {
        row.append(h('span', partClass ? `t-${partClass}` : null, text));
      }
    }
    this.output.append(row);
    while (this.output.childElementCount > OUTPUT_MAX) this.output.firstElementChild.remove();
    this.scroll();
    return row;
  }

  print(text = '', cls = '') {
    for (const piece of String(text).split('\n')) this.line(piece, cls);
  }

  error(text) {
    this.print(text, 'err');
  }

  clear() {
    this.output.replaceChildren();
  }

  scroll() {
    this.screen.scrollTop = this.screen.scrollHeight;
  }

  setState(text, cls = '') {
    this.stateText.textContent = text;
    this.state.className = `game-term-state${cls ? ` is-${cls}` : ''}`;
  }

  // ----- input -----

  onKeyDown(event) {
    // Holding E (which opened the terminal) must not type "eeee" into it.
    if (event.repeat && (event.key === 'e' || event.key === 'E') && performance.now() - this.openedAt < 800) {
      event.preventDefault();
      return;
    }
    if (event.ctrlKey && (event.key === 'c' || event.key === 'C') && !window.getSelection()?.toString()) {
      event.preventDefault();
      if (this.busy) {
        this.abort();
      } else {
        this.line(this.echoParts(`${this.input.value}^C`));
        this.input.value = '';
      }
      return;
    }
    if (event.ctrlKey && (event.key === 'l' || event.key === 'L')) {
      event.preventDefault();
      this.clear();
      return;
    }
    if (this.busy) {
      if (event.key === 'Enter') event.preventDefault();
      return;
    }
    switch (event.key) {
      case 'Enter':
        event.preventDefault();
        this.submit(this.input.value);
        break;
      case 'ArrowUp':
        event.preventDefault();
        this.navigateHistory(-1);
        break;
      case 'ArrowDown':
        event.preventDefault();
        this.navigateHistory(1);
        break;
      case 'Tab':
        event.preventDefault();
        this.complete();
        break;
      default:
    }
  }

  promptParts() {
    return [[this.shortName(), 'ok'], ['@dojo', 'info'], [':~$ ', '']];
  }

  echoParts(text) {
    return [...this.promptParts(), [text, '']];
  }

  navigateHistory(step) {
    if (!HISTORY.length) return;
    if (this.historyIndex === HISTORY.length) this.draft = this.input.value;
    this.historyIndex = Math.min(HISTORY.length, Math.max(0, this.historyIndex + step));
    this.input.value = this.historyIndex === HISTORY.length ? this.draft : HISTORY[this.historyIndex];
    requestAnimationFrame(() => this.input.setSelectionRange(this.input.value.length, this.input.value.length));
  }

  complete() {
    const value = this.input.value;
    const caret = this.input.selectionStart ?? value.length;
    const before = value.slice(0, caret);
    const tokens = before.split(/\s+/);
    const partial = tokens[tokens.length - 1];
    let candidates;
    if (tokens.length === 1) {
      candidates = [
        ...Object.entries(this.commands).filter(([, c]) => c.group).map(([n]) => n),
        ...Object.keys(this.aliases).filter((a) => /^[a-z]/.test(a)),
      ];
    } else {
      const command = this.resolve(tokens[0]);
      candidates = command?.complete?.(this, tokens.slice(1, -1)) ?? [];
    }
    candidates = [...new Set(candidates)].filter((c) => c.startsWith(partial)).sort();
    if (!candidates.length) return;

    let replacement = candidates[0];
    if (candidates.length === 1) {
      replacement += ' ';
    } else {
      let prefix = candidates[0];
      for (const c of candidates) while (!c.startsWith(prefix)) prefix = prefix.slice(0, -1);
      if (prefix.length > partial.length) {
        replacement = prefix;
      } else {
        this.line(this.echoParts(value));
        this.print(candidates.join('   '), 'dim');
        return;
      }
    }
    this.input.value = before.slice(0, before.length - partial.length) + replacement + value.slice(caret);
  }

  // ----- running commands -----

  resolve(name) {
    const key = name.toLowerCase();
    return this.commands[this.aliases[key] ?? key] ?? null;
  }

  abort() {
    this.aborted = true;
    for (const release of this.sleepers) release();
    this.sleepers.clear();
  }

  /** Resolves true after `ms`, or false right away if the command was interrupted. */
  sleep(ms) {
    return new Promise((resolve) => {
      const release = () => {
        clearTimeout(timer);
        resolve(false);
      };
      const timer = setTimeout(() => {
        this.sleepers.delete(release);
        resolve(!this.aborted && !this.destroyed);
      }, ms);
      this.sleepers.add(release);
    });
  }

  async submit(raw) {
    if (this.busy || this.destroyed) return;
    const text = raw.trim();
    this.line(this.echoParts(raw));
    this.input.value = '';
    this.historyIndex = HISTORY.length;
    this.draft = '';
    if (!text) return;
    if (HISTORY[HISTORY.length - 1] !== text) HISTORY.push(text);
    if (HISTORY.length > HISTORY_MAX) HISTORY.shift();
    this.historyIndex = HISTORY.length;

    const [name, ...args] = tokenize(text);
    const command = this.resolve(name);
    if (!command) {
      this.error(`${name} : commande introuvable.`);
      const names = Object.keys(this.commands);
      const near = names.filter((n) => distance(name.toLowerCase(), n) <= 2);
      if (near.length) this.line([['Vouliez-vous dire : ', 'dim'], [near.slice(0, 3).join(', '), 'key'], [' ?', 'dim']]);
      else this.line([['Tapez ', 'dim'], ['help', 'key'], [' pour la liste des commandes.', 'dim']]);
      return;
    }

    this.busy = true;
    this.aborted = false;
    this.input.readOnly = true;
    this.inputLine.classList.add('is-busy');
    this.setState('Traitement…', 'busy');
    try {
      await command.run(this, args);
    } catch (error) {
      console.error(error);
      this.error(`${name} : ${error?.message ?? 'erreur inattendue'}`);
    } finally {
      if (this.aborted && !this.destroyed) this.line('^C', 'dim');
      this.busy = false;
      this.input.readOnly = false;
      this.inputLine.classList.remove('is-busy');
      this.setState('Terminal en ligne');
      this.scroll();
      if (!this.destroyed) this.input.focus();
    }
  }

  // ----- data helpers (cached, all from the host) -----

  async challenge(id) {
    if (!this.details.has(id)) this.details.set(id, await this.host.fetchChallenge(id));
    return this.details.get(id);
  }

  /** Solved/total and earned points per room, from the server. */
  async progress(force = false) {
    const now = Date.now();
    if (!force && this.progressCache && now - this.progressCache.at < PROGRESS_TTL) {
      return this.progressCache.data;
    }
    const rooms = await Promise.all(this.host.rooms.map(async (id) => ({
      id,
      name: await this.host.roomName(id),
      objets: await this.host.fetchObjects(id),
    })));
    const solved = rooms.flatMap((room) => (room.objets ?? []).filter((o) => o.etat === 'resolu'));
    await mapLimit(solved, 6, (object) => this.challenge(object.id));

    const summary = rooms.map((room) => {
      const objets = room.objets ?? [];
      const done = objets.filter((o) => o.etat === 'resolu');
      let points = 0;
      let unknown = 0;
      for (const object of done) {
        const detail = this.details.get(object.id);
        if (detail && Number.isFinite(Number(detail.points))) points += Number(detail.points);
        else unknown += 1;
      }
      return { id: room.id, name: room.name, ok: room.objets !== null, total: objets.length, solved: done.length, points, unknown };
    });
    const totals = summary.reduce((acc, room) => ({
      total: acc.total + room.total,
      solved: acc.solved + room.solved,
      points: acc.points + room.points,
      unknown: acc.unknown + room.unknown,
    }), { total: 0, solved: 0, points: 0, unknown: 0 });
    const data = { rooms: summary, totals };
    this.progressCache = { at: now, data };
    return data;
  }

  // ----- the commands -----

  buildCommands() {
    const roomIds = (t) => t.host.rooms;
    return {
      help: {
        group: 'Système', usage: 'help [commande]', desc: 'Liste des commandes, ou aide sur une commande',
        complete: () => Object.entries(this.commands).filter(([, c]) => c.group).map(([n]) => n),
        run: (t, args) => {
          if (args[0]) {
            const command = t.resolve(args[0]);
            if (!command) return t.error(`help : aucune aide pour « ${args[0]} ».`);
            t.line([['Usage : ', 'dim'], [command.usage, 'key']]);
            t.print(command.desc);
            return undefined;
          }
          const groups = ['Compte', 'Progression', 'Jeu', 'Outils', 'Système'];
          t.line('Commandes disponibles :', 'info');
          for (const group of groups) {
            const entries = Object.values(t.commands).filter((c) => c.group === group && c.listed !== false);
            if (!entries.length) continue;
            t.line('');
            t.line(group.toUpperCase(), 'purple');
            for (const entry of entries) {
              wrap(entry.desc, 34).forEach((part, index) => t.line([
                ['  ', ''],
                [pad(index === 0 ? entry.usage : '', 28), 'key'],
                [part, ''],
              ]));
            }
          }
          t.line('');
          t.line('Astuce : Tab complète, ↑ rappelle la commande précédente.', 'dim');
          return undefined;
        },
      },

      whoami: {
        group: 'Compte', usage: 'whoami', desc: 'Affiche le nom de ton compte',
        run: (t) => t.print(t.displayName(), t.host.user?.name ? 'ok' : 'warn'),
      },

      id: {
        group: 'Compte', usage: 'id', desc: 'Identifiant et rôles du compte',
        run: (t) => {
          const { name, roles = [] } = t.host.user ?? {};
          if (!name) return t.print('Aucun compte connecté (session invité).', 'warn');
          t.line([['compte ', 'dim'], [name, 'user']]);
          t.line([['rôles  ', 'dim'], [roles.length ? roles.join(', ') : '(aucun)', '']]);
          return undefined;
        },
      },

      profile: {
        group: 'Compte', usage: 'profile', desc: 'Fiche du compte : points, skin, pièces',
        run: async (t) => {
          t.line('Lecture du profil…', 'dim');
          const { totals } = await t.progress();
          const room = t.host.currentRoom?.();
          const skin = t.host.skins.list().find((s) => s.equipped);
          const row = (label, value, cls = '') => t.line([[`  ${pad(label, 11)}`, 'dim'], [value, cls]]);
          t.line('');
          t.line('PROFIL', 'purple');
          row('Compte', t.displayName(), 'user');
          row('Rôles', (t.host.user?.roles ?? []).join(', ') || '—');
          row('Salle', room?.name ?? room?.id ?? '?');
          row('Skin', skin?.name ?? '—');
          row('Pièces', t.host.coins().toLocaleString('fr-FR'), 'ok');
          row('Résolus', `${totals.solved} / ${totals.total}  ${bar(totals.solved, totals.total, 16)}`);
          row('Points', typeof t.host.points === 'function' ? String(t.host.points()) : `${totals.points}${totals.unknown ? ` (+${totals.unknown} non lus)` : ''}`, 'ok');
          return undefined;
        },
      },

      stats: {
        group: 'Progression', usage: 'stats', desc: 'Progression et points par salle',
        run: async (t) => {
          t.line('Interrogation du serveur…', 'dim');
          const { rooms, totals } = await t.progress(true);
          t.line('');
          t.line(`  ${pad('SALLE', 22)}${padLeft('RÉSOLUS', 9)}  ${pad('PROGRESSION', 20)}  ${padLeft('POINTS', 6)}`, 'dim');
          for (const room of rooms) {
            if (!room.ok) {
              t.line(`  ${pad(room.name, 22)}${padLeft('?', 9)}  (erreur de lecture)`, 'err');
            } else if (room.total === 0) {
              t.line(`  ${pad(room.name, 22)}${padLeft('—', 9)}  ${pad('aucun challenge', 20)}`, 'dim');
            } else {
              const done = room.solved === room.total;
              t.line([
                [`  ${pad(room.name, 22)}${padLeft(`${room.solved}/${room.total}`, 9)}  `, ''],
                [bar(room.solved, room.total), done ? 'ok' : 'info'],
                [`  ${padLeft(room.points, 6)}`, 'ok'],
              ]);
            }
          }
          t.line(`  ${'─'.repeat(61)}`, 'dim');
          t.line([
            [`  ${pad('TOTAL', 22)}${padLeft(`${totals.solved}/${totals.total}`, 9)}  `, 'key'],
            [bar(totals.solved, totals.total), 'key'],
            [`  ${padLeft(totals.points, 6)}`, 'key'],
          ]);
          return undefined;
        },
      },

      challenges: {
        group: 'Progression', usage: 'challenges [salle]', desc: 'Challenges d’une salle (par défaut : la salle actuelle)',
        complete: (t, done) => (done.length ? [] : roomIds(t)),
        run: async (t, args) => {
          const id = args[0] ?? t.host.currentRoom?.()?.id;
          if (!t.host.rooms.includes(id)) {
            return t.error(`challenges : salle inconnue « ${id} ». Salles : ${t.host.rooms.join(', ')}`);
          }
          const objets = await t.host.fetchObjects(id);
          if (objets === null) return t.error('challenges : le serveur n’a pas répondu.');
          const name = await t.host.roomName(id);
          if (!objets.length) return t.print(`${name} : aucun challenge dans cette salle.`, 'dim');

          const sorted = [...objets].sort((a, b) => String(a.slot ?? a.id).localeCompare(String(b.slot ?? b.id), 'fr', { numeric: true }));
          const rows = await mapLimit(sorted, 6, async (object) => ({
            object,
            detail: object.etat === 'verrouille' ? null : await t.challenge(object.id),
          }));
          t.line('');
          t.line(`${name.toUpperCase()}`, 'purple');
          t.line(`  ${pad('SLOT', 12)}${pad('ÉTAT', 12)}${pad('NIVEAU', 11)}${padLeft('PTS', 5)}  TITRE`, 'dim');
          for (const { object, detail } of rows) {
            const locked = object.etat === 'verrouille';
            const solved = object.etat === 'resolu';
            const label = locked ? 'VERROUILLÉ' : solved ? 'RÉSOLU' : 'OUVERT';
            t.line([
              [`  ${pad(object.slot ?? object.id, 12)}`, 'dim'],
              [pad(label, 12), locked ? 'err' : solved ? 'ok' : 'warn'],
              [`${pad(detail?.difficulte ?? '—', 11)}${padLeft(detail?.points ?? '—', 5)}  ${locked ? '???' : (detail?.titre ?? '—')}`, locked ? 'dim' : ''],
            ]);
          }
          const done = sorted.filter((o) => o.etat === 'resolu').length;
          t.line('');
          t.line(`${done} / ${sorted.length} ${plural(done, 'résolu', 'résolus')}`, 'info');
          return undefined;
        },
      },

      rooms: {
        group: 'Jeu', usage: 'rooms', desc: 'Salles et accès autorisés par le serveur',
        run: async (t) => {
          t.line('Vérification des accès…', 'dim');
          const current = t.host.currentRoom?.()?.id;
          const rows = await Promise.all(t.host.rooms.map(async (id) => ({
            id,
            name: await t.host.roomName(id),
            access: await t.host.checkAccess(id),
          })));
          t.line('');
          t.line(`    ${pad('ID', 16)}${pad('NOM', 22)}ACCÈS`, 'dim');
          for (const room of rows) {
            t.line([
              [`  ${room.id === current ? '* ' : '  '}${pad(room.id, 16)}${pad(room.name, 22)}`, room.id === current ? 'key' : ''],
              [room.access.allowed ? 'ouvert' : 'refusé', room.access.allowed ? 'ok' : 'err'],
            ]);
            if (!room.access.allowed && room.access.message) t.line(`      └ ${room.access.message}`, 'dim');
          }
          t.line('* = salle actuelle', 'dim');
          return undefined;
        },
      },

      doors: {
        group: 'Jeu', usage: 'doors', desc: 'Portes de la salle actuelle (alias : ls)',
        run: async (t) => {
          const room = t.host.currentRoom?.();
          const doors = room?.doors ?? [];
          if (!doors.length) return t.print('Aucune porte dans cette salle.', 'dim');
          t.line(`Portes de ${room.name ?? room.id} :`, 'info');
          for (const door of doors) {
            const target = door.to ? await t.host.roomName(door.to) : '?';
            t.line([[`  ${pad(`${door.id}/`, 10)}`, 'key'], [`→ ${door.to}  `, ''], [`(${target})`, 'dim']]);
          }
          return undefined;
        },
      },

      pwd: {
        group: 'Jeu', usage: 'pwd', desc: 'Salle où tu te trouves',
        run: (t) => {
          const room = t.host.currentRoom?.();
          t.line([[`/${room?.id ?? '?'}`, 'key'], [`  ${room?.name ?? ''}`, 'dim']]);
        },
      },

      skins: {
        group: 'Jeu', usage: 'skins [all]', desc: 'Tes skins (all : toute la boutique)',
        complete: (t, done) => (done.length ? [] : ['all']),
        run: (t, args) => {
          const all = args[0] === 'all';
          const list = t.host.skins.list();
          const shown = all ? list : list.filter((s) => s.owned);
          t.line(all ? `Boutique : ${list.length} skins` : `Tu possèdes ${shown.length} / ${list.length} skins`, 'info');
          for (const skin of shown) {
            const state = skin.equipped ? 'équipé' : skin.owned ? 'possédé' : `${skin.price} pièces`;
            t.line([
              [`  ${skin.equipped ? '*' : ' '} ${pad(skin.id, 12)}${pad(skin.name, 22)}`, skin.equipped ? 'key' : ''],
              [state, skin.equipped ? 'key' : skin.owned ? 'ok' : 'dim'],
            ]);
          }
          t.line([['skin equip <id>', 'key'], [' pour changer, ', 'dim'], ['skin shop', 'key'], [' pour acheter.', 'dim']]);
        },
      },

      skin: {
        group: 'Jeu', usage: 'skin equip <id>|shop', desc: 'Équipe un skin possédé, ou ouvre la boutique',
        complete: (t, done) => {
          if (!done.length) return ['equip', 'shop'];
          return done[0] === 'equip' ? t.host.skins.list().filter((s) => s.owned).map((s) => s.id) : [];
        },
        run: async (t, args) => {
          const [action, ...rest] = args;
          if (action === 'shop') {
            t.print('Ouverture de la boutique…', 'dim');
            t.host.openShop();
            return undefined;
          }
          if (action !== 'equip' || !rest.length) {
            return t.line([['Usage : ', 'dim'], ['skin equip <id>', 'key'], ['  ou  ', 'dim'], ['skin shop', 'key']]);
          }
          const query = rest.join(' ').toLowerCase();
          const list = t.host.skins.list();
          const skin = list.find((s) => s.id.toLowerCase() === query)
            ?? list.find((s) => s.name.toLowerCase() === query);
          if (!skin) return t.error(`skin : « ${rest.join(' ')} » n’existe pas. Tape « skins all ».`);
          if (!skin.owned) return t.error(`skin : ${skin.name} coûte ${skin.price} pièces. Tape « skin shop » pour l’acheter.`);
          if (skin.equipped) return t.print(`${skin.name} est déjà équipé.`, 'dim');
          if (!(await t.host.skins.equip(skin.id))) return t.error('skin : impossible d’équiper ce skin.');
          return t.print(`${skin.name} équipé ✓`, 'ok');
        },
      },

      wallet: {
        group: 'Compte', usage: 'wallet', desc: 'Ton nombre de pièces (alias : coins)',
        run: (t) => t.line([['Pièces : ', 'dim'], [t.host.coins().toLocaleString('fr-FR'), 'ok']]),
      },

      neofetch: {
        group: 'Système', usage: 'neofetch', desc: 'Résumé de ta session',
        run: (t) => {
          const art = [
            '      .      ',
            '     /|\\     ',
            '    / | \\    ',
            ' --<--+-->-- ',
            '    \\ | /    ',
            '     \\|/     ',
            "      '      ",
          ];
          const room = t.host.currentRoom?.();
          const skin = t.host.skins.list().find((s) => s.equipped);
          const totals = t.progressCache?.data?.totals;
          const label = (text) => [text.padEnd(10), 'info'];
          const info = [
            [[t.shortName(), 'ok'], ['@dojo', 'info']],
            [['─'.repeat(t.shortName().length + 5), 'dim']],
            [label('OS'), ['CyberDojo v2', '']],
            [label('Salle'), [room?.name ?? room?.id ?? '?', '']],
            [label('Skin'), [skin?.name ?? '—', '']],
            [label('Pièces'), [t.host.coins().toLocaleString('fr-FR'), '']],
            [label('Résolus'), [totals ? `${totals.solved} / ${totals.total}` : 'tape « stats »', totals ? '' : 'dim']],
            [label('Session'), [duration(performance.now()), '']],
            [label('Écran'), [`${window.innerWidth}×${window.innerHeight}`, '']],
          ];
          t.line('');
          for (let i = 0; i < Math.max(art.length, info.length); i += 1) {
            t.line([[`${art[i] ?? ' '.repeat(13)}   `, 'ok'], ...(info[i] ?? [])]);
          }
          return undefined;
        },
      },

      date: {
        group: 'Système', usage: 'date', desc: 'Date et heure',
        run: (t) => t.print(new Date().toLocaleString('fr-FR', { dateStyle: 'full', timeStyle: 'medium' })),
      },
      uptime: {
        group: 'Système', usage: 'uptime', desc: 'Durée de la session de jeu',
        run: (t) => t.print(`session ouverte depuis ${duration(performance.now())}`),
      },
      history: {
        group: 'Système', usage: 'history', desc: 'Commandes déjà tapées',
        run: (t) => {
          if (!HISTORY.length) return t.print('(historique vide)', 'dim');
          HISTORY.forEach((entry, index) => t.line([[`  ${padLeft(index + 1, 3)}  `, 'dim'], [entry, '']]));
          return undefined;
        },
      },
      clear: {
        group: 'Système', usage: 'clear', desc: 'Efface l’écran (Ctrl+L)',
        run: (t) => t.clear(),
      },
      echo: {
        group: 'Système', usage: 'echo <texte>', desc: 'Répète le texte',
        run: (t, args) => t.print(args.join(' ')),
      },
      exit: {
        group: 'Système', usage: 'exit', desc: 'Ferme le terminal (aussi : Échap)',
        run: (t) => t.host.close(),
      },

      b64: {
        group: 'Outils', usage: 'b64 encode|decode <texte>', desc: 'Encode ou décode du Base64',
        complete: (t, done) => (done.length ? [] : ['encode', 'decode']),
        run: (t, args) => {
          const [mode, ...rest] = args;
          const text = rest.join(' ');
          if (!['encode', 'decode'].includes(mode) || !text) return t.line([['Usage : ', 'dim'], ['b64 encode|decode <texte>', 'key']]);
          try {
            return t.print(mode === 'encode' ? toBase64(text) : fromBase64(text.trim()), 'ok');
          } catch {
            return t.error('b64 : texte Base64 invalide.');
          }
        },
      },
      hex: {
        group: 'Outils', usage: 'hex encode|decode <texte>', desc: 'Convertit du texte en hexadécimal et inversement',
        complete: (t, done) => (done.length ? [] : ['encode', 'decode']),
        run: (t, args) => {
          const [mode, ...rest] = args;
          const text = rest.join(' ');
          if (!['encode', 'decode'].includes(mode) || !text) return t.line([['Usage : ', 'dim'], ['hex encode|decode <texte>', 'key']]);
          try {
            return t.print(mode === 'encode' ? toHex(text) : fromHex(text), 'ok');
          } catch (error) {
            return t.error(`hex : ${error.message}`);
          }
        },
      },
      rot13: {
        group: 'Outils', usage: 'rot13 <texte>', desc: 'Chiffre de César avec décalage 13',
        run: (t, args) => (args.length ? t.print(caesar(args.join(' '), 13), 'ok') : t.line([['Usage : ', 'dim'], ['rot13 <texte>', 'key']])),
      },
      caesar: {
        group: 'Outils', usage: 'caesar <n> <texte>', desc: 'Chiffre de César (n négatif pour déchiffrer)',
        run: (t, args) => {
          const shift = Number.parseInt(args[0], 10);
          const text = args.slice(1).join(' ');
          if (!Number.isFinite(shift) || !text) return t.line([['Usage : ', 'dim'], ['caesar <n> <texte>', 'key']]);
          return t.print(caesar(text, shift), 'ok');
        },
      },
      sha256: {
        group: 'Outils', usage: 'sha256 <texte>', desc: 'Empreinte SHA (aussi sha1 et sha512)',
        run: async (t, args) => {
          if (!args.length) return t.line([['Usage : ', 'dim'], ['sha256 <texte>', 'key']]);
          return t.print(await digest('SHA-256', args.join(' ')), 'ok');
        },
      },
      sha1: {
        listed: false, group: 'Outils', usage: 'sha1 <texte>', desc: 'Empreinte SHA-1 du texte',
        run: async (t, args) => (args.length ? t.print(await digest('SHA-1', args.join(' ')), 'ok') : t.line([['Usage : ', 'dim'], ['sha1 <texte>', 'key']])),
      },
      sha512: {
        listed: false, group: 'Outils', usage: 'sha512 <texte>', desc: 'Empreinte SHA-512 du texte',
        run: async (t, args) => (args.length ? t.print(await digest('SHA-512', args.join(' ')), 'ok') : t.line([['Usage : ', 'dim'], ['sha512 <texte>', 'key']])),
      },
      ping: {
        group: 'Outils', usage: 'ping <hôte>', desc: 'Ping simulé, aucun paquet envoyé',
        run: async (t, args) => {
          if (!args[0]) return t.line([['Usage : ', 'dim'], ['ping <hôte>', 'key']]);
          t.line(`PING ${args[0]} 56 octets de données  [simulation]`, 'dim');
          const times = [];
          for (let i = 1; i <= 4; i += 1) {
            if (!(await t.sleep(450))) return undefined;
            const ms = 4 + Math.random() * 18;
            times.push(ms);
            t.print(`64 octets de ${args[0]} : icmp_seq=${i} ttl=64 temps=${ms.toFixed(1)} ms`);
          }
          const avg = times.reduce((a, b) => a + b, 0) / times.length;
          t.line(`4 paquets émis, 4 reçus, 0 % de perte · moyenne ${avg.toFixed(1)} ms`, 'dim');
          return undefined;
        },
      },
      fortune: {
        group: 'Outils', usage: 'fortune', desc: 'Un conseil du Sensei (alias : sensei)',
        run: (t) => t.line([['Le Sensei dit : ', 'warn'], [TIPS[Math.floor(Math.random() * TIPS.length)], '']]),
      },

      // A few things a curious player will try.
      sudo: {
        group: '', usage: 'sudo', desc: '',
        run: (t) => t.error(`${t.shortName()} n’est pas dans le fichier sudoers. Cet incident sera signalé… au Sensei.`),
      },
      rm: {
        group: '', usage: 'rm', desc: '',
        run: (t) => t.error('rm : opération refusée. Le Sensei te regarde.'),
      },
      cd: {
        group: '', usage: 'cd', desc: '',
        run: (t) => t.error('cd : pas de téléportation ici. Passe par les portes du dojo (tape « doors »).'),
      },
      cat: {
        group: '', usage: 'cat', desc: '',
        run: (t, args) => t.error(args[0] ? `cat : ${args[0]} : bien essayé, les flags ne sont pas ici.` : 'cat : fichier manquant.'),
      },
    };
  }
}
