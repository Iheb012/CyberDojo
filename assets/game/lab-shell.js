// A small, safe shell for the simulated labs. Nothing here touches a real system:
// it only reads the virtual files and scripted commands of a lab scenario.
//
// Scenario (JSON stored in Lab::$scenario, "{{FLAG}}" is replaced server-side by the session flag):
// {
//   "user": "student", "hostname": "lab", "cwd": "/home/student",
//   "motd": "text shown when the lab starts",
//   "files": { "/home/student/notes.txt": "content", "/var/log/auth.log": "..." },
//   "commands": [ { "match": "^nmap\\b", "output": "text printed" } ]   // match = regex on the whole line
// }
// Built-ins: help ls cd pwd cat head tail grep wc sort uniq base64 echo whoami hostname id clear history,
// plus pipes (cmd | cmd). Unknown commands answer "command not found" unless a scripted one matches.

const MAX_OUTPUT = 20000;

function normalizeDirs(files) {
  const dirs = new Set(['/']);
  for (const path of Object.keys(files)) {
    const parts = path.split('/').filter(Boolean);
    for (let i = 1; i < parts.length; i += 1) dirs.add(`/${parts.slice(0, i).join('/')}`);
  }
  return dirs;
}

/** Splits a command line on `|` outside quotes. */
function splitPipes(line) {
  const parts = [];
  let current = '';
  let quote = null;
  for (const ch of line) {
    if (quote) {
      if (ch === quote) quote = null;
      current += ch;
    } else if (ch === '"' || ch === "'") {
      quote = ch;
      current += ch;
    } else if (ch === '|') {
      parts.push(current);
      current = '';
    } else {
      current += ch;
    }
  }
  parts.push(current);
  return parts.map((part) => part.trim()).filter(Boolean);
}

function tokenize(text) {
  const tokens = [];
  const re = /"([^"]*)"|'([^']*)'|(\S+)/g;
  let match;
  while ((match = re.exec(text)) !== null) tokens.push(match[1] ?? match[2] ?? match[3]);
  return tokens;
}

export class LabShell {
  constructor(scenario = {}) {
    this.scenario = scenario;
    this.files = Object.fromEntries(
      Object.entries(scenario.files ?? {}).map(([path, content]) => [this.clean(path), String(content)]),
    );
    this.dirs = normalizeDirs(this.files);
    this.user = scenario.user ?? 'student';
    this.hostname = scenario.hostname ?? 'lab';
    this.cwd = this.clean(scenario.cwd ?? `/home/${this.user}`);
    this.dirs.add(this.cwd);
    this.history = [];
    this.scripted = (scenario.commands ?? []).flatMap((entry) => {
      try {
        return [{ re: new RegExp(entry.match), output: String(entry.output ?? '') }];
      } catch {
        return [];
      }
    });
  }

  get prompt() {
    const dir = this.cwd === `/home/${this.user}` ? '~' : this.cwd;
    return `${this.user}@${this.hostname}:${dir}$`;
  }

  get motd() {
    return this.scenario.motd ?? 'Tapez « help » pour la liste des commandes.';
  }

  clean(path) {
    const base = path.startsWith('/') ? path : `${this.cwd ?? '/'}/${path}`;
    const out = [];
    for (const part of base.split('/')) {
      if (!part || part === '.') continue;
      if (part === '..') out.pop();
      else out.push(part);
    }
    return `/${out.join('/')}`;
  }

  isDir(path) {
    return this.dirs.has(path);
  }

  list(dir) {
    const prefix = dir === '/' ? '/' : `${dir}/`;
    const names = new Set();
    for (const path of [...Object.keys(this.files), ...this.dirs]) {
      if (path !== dir && path.startsWith(prefix)) names.add(path.slice(prefix.length).split('/')[0]);
    }
    return [...names].sort();
  }

  /** Runs one line. Returns { out, err, clear }. */
  run(line) {
    const text = line.trim();
    if (!text) return { out: '' };
    this.history.push(text);

    const scripted = this.scripted.find((entry) => entry.re.test(text));
    if (scripted) return { out: scripted.output };

    let input = null;
    let result = { out: '' };
    for (const part of splitPipes(text)) {
      result = this.runOne(part, input);
      if (result.err || result.clear) return result;
      input = result.out;
    }
    if (result.out.length > MAX_OUTPUT) result.out = `${result.out.slice(0, MAX_OUTPUT)}\n[sortie tronquée]`;
    return result;
  }

  runOne(part, stdin) {
    const [name, ...args] = tokenize(part);
    const flags = args.filter((a) => a.startsWith('-') && a.length > 1);
    const rest = args.filter((a) => !(a.startsWith('-') && a.length > 1));
    const read = (path) => {
      const full = this.clean(path);
      if (full in this.files) return { text: this.files[full] };
      return { error: `${name}: ${path}: ${this.isDir(full) ? 'est un dossier' : 'Aucun fichier ou dossier de ce type'}` };
    };
    const source = () => {
      if (rest.length === 0) return { text: stdin ?? '' };
      const parts = [];
      for (const path of rest) {
        const file = read(path);
        if (file.error) return file;
        parts.push(file.text);
      }
      return { text: parts.join('\n') };
    };

    switch (name) {
      case 'help':
        return { out: 'Commandes : ls [-a] cd pwd cat head tail grep [-i] [-n] wc [-l] sort uniq base64 [-d] echo whoami hostname id history clear\nAstuce : les pipes sont acceptés (cat fichier | grep mot).' };
      case 'pwd':
        return { out: this.cwd };
      case 'whoami':
        return { out: this.user };
      case 'hostname':
        return { out: this.hostname };
      case 'id':
        return { out: `uid=1000(${this.user}) gid=1000(${this.user}) groups=1000(${this.user})` };
      case 'clear':
        return { out: '', clear: true };
      case 'history':
        return { out: this.history.map((c, i) => `${String(i + 1).padStart(4)}  ${c}`).join('\n') };
      case 'echo':
        return { out: rest.join(' ') };
      case 'cd': {
        const target = this.clean(rest[0] ?? `/home/${this.user}`);
        if (!this.isDir(target)) return { out: '', err: `cd: ${rest[0]}: Aucun fichier ou dossier de ce type` };
        this.cwd = target;
        return { out: '' };
      }
      case 'ls': {
        const target = this.clean(rest[0] ?? this.cwd);
        if (target in this.files) return { out: rest[0] };
        if (!this.isDir(target)) return { out: '', err: `ls: impossible d'accéder à '${rest[0]}': Aucun fichier ou dossier de ce type` };
        const names = this.list(target).filter((n) => flags.some((f) => f.includes('a')) || !n.startsWith('.'));
        return { out: names.map((n) => (this.isDir(this.clean(`${target}/${n}`)) ? `${n}/` : n)).join('\n') };
      }
      case 'cat': {
        const s = source();
        return s.error ? { out: '', err: s.error } : { out: s.text };
      }
      case 'head':
      case 'tail': {
        const s = source();
        if (s.error) return { out: '', err: s.error };
        const lines = s.text.split('\n');
        const count = Number(flags.find((f) => /^-\d+$/.test(f))?.slice(1) ?? 10);
        return { out: (name === 'head' ? lines.slice(0, count) : lines.slice(-count)).join('\n') };
      }
      case 'grep': {
        const [pattern, ...files] = rest;
        if (pattern === undefined) return { out: '', err: 'grep: motif manquant' };
        let re;
        try {
          re = new RegExp(pattern, flags.some((f) => f.includes('i')) ? 'i' : '');
        } catch {
          return { out: '', err: `grep: motif invalide : ${pattern}` };
        }
        const withNumbers = flags.some((f) => f.includes('n'));
        let text = stdin ?? '';
        if (files.length) {
          const parts = [];
          for (const path of files) {
            const file = read(path);
            if (file.error) return { out: '', err: file.error };
            parts.push(file.text);
          }
          text = parts.join('\n');
        }
        const hits = text.split('\n')
          .map((l, i) => ({ l, i }))
          .filter(({ l }) => re.test(l))
          .map(({ l, i }) => (withNumbers ? `${i + 1}:${l}` : l));
        return { out: hits.join('\n') };
      }
      case 'wc': {
        const s = source();
        if (s.error) return { out: '', err: s.error };
        const lines = s.text === '' ? 0 : s.text.split('\n').length;
        return { out: flags.some((f) => f.includes('l')) ? String(lines) : `${lines} ${s.text.split(/\s+/).filter(Boolean).length} ${s.text.length}` };
      }
      case 'sort': {
        const s = source();
        return s.error ? { out: '', err: s.error } : { out: s.text.split('\n').sort().join('\n') };
      }
      case 'uniq': {
        const s = source();
        if (s.error) return { out: '', err: s.error };
        return { out: s.text.split('\n').filter((l, i, all) => i === 0 || l !== all[i - 1]).join('\n') };
      }
      case 'base64': {
        const s = source();
        if (s.error) return { out: '', err: s.error };
        try {
          if (flags.some((f) => f.includes('d'))) {
            return { out: new TextDecoder().decode(Uint8Array.from(atob(s.text.replace(/\s+/g, '')), (c) => c.charCodeAt(0))) };
          }
          return { out: btoa(String.fromCharCode(...new TextEncoder().encode(s.text))) };
        } catch {
          return { out: '', err: 'base64: entrée invalide' };
        }
      }
      default:
        return { out: '', err: `${name}: commande introuvable` };
    }
  }

  /** Tab completion of the last word: file and directory names of the current folder. */
  complete(line) {
    const words = line.split(/\s+/);
    const last = words.pop() ?? '';
    const slash = last.lastIndexOf('/');
    const dirPart = slash >= 0 ? last.slice(0, slash + 1) : '';
    const dir = this.clean(dirPart || this.cwd);
    const stem = last.slice(slash + 1);
    const matches = this.isDir(dir) ? this.list(dir).filter((n) => n.startsWith(stem)) : [];
    if (matches.length !== 1) return null;
    const full = this.clean(`${dir}/${matches[0]}`);
    return [...words, `${dirPart}${matches[0]}${this.isDir(full) ? '/' : ''}`].join(' ');
  }
}
