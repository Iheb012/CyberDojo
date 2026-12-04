// CTF window of the CTF room computers.
//
// Like the dojo terminal it is pure DOM on top of the artwork (ctf-frame.jpg), no iframe and
// no second page: the CTF screens (Mon bureau, Mon équipe, Mes missions, arena…) are the
// Symfony templates of templates/ctf/, requested as XHR. The server then answers with the
// screen only (templates/ctf/_fragment.html.twig, no <html>, no frame) and this window swaps
// it in. Links and forms of those screens are followed with fetch() so the game never reloads.
// The CSS is assets/styles/ctf-window.css, ctf.css scoped under `.ctf-win`.

const BASE = '/ctf';
const WARM_TTL = 60000;
// Size (px) of the screen the CTF pages are drawn at, then scaled to the frame's screen.
const DESIGNS = { desk: [1000, 452], arena: [1240, 577] };

let warmed = null; // { url, at, promise }

const h = (tag, className, text) => {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined) node.textContent = text;
  return node;
};

async function request(url, init = {}) {
  const response = await fetch(url, {
    credentials: 'same-origin',
    ...init,
    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html', ...(init.headers ?? {}) },
  });
  const type = response.headers.get('content-type') ?? '';
  return { response, type, html: type.includes('text/html') ? await response.text() : null };
}

export class CtfWindow {
  /** Fetches the desk page in the background so the window opens instantly. */
  static warm(url = BASE) {
    if (warmed && warmed.url === url && performance.now() - warmed.at < WARM_TTL) return;
    warmed = { url, at: performance.now(), promise: request(url).catch(() => null) };
  }

  /** kind: 'desk' (terminal, scoreboard, wall) or 'arena' (the PC window, bigger, own frame art). */
  constructor({ art = '', kind = 'desk', title = '', close }) {
    this.close = close;
    this.kind = kind;
    [this.designW, this.designH] = DESIGNS[kind] ?? DESIGNS.desk;
    this.title = title;
    this.art = art;
    this.destroyed = false;
    this.url = BASE;
    this.token = 0;
    this.build();
  }

  build() {
    const overlay = h('div', 'game-overlay is-ctf');
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) this.close();
    });

    const panel = h('div', `game-ctf-panel is-${this.kind}`);
    if (this.art) {
      const art = h('img', 'game-term-art');
      art.alt = '';
      art.draggable = false;
      art.addEventListener('error', () => panel.classList.add('no-art'));
      art.src = this.art;
      panel.append(art);
    }
    if (this.title) panel.append(h('div', 'game-ctf-title', this.title));
    for (const [name, label] of [['close', 'Fermer le terminal'], ['exit', 'Quitter le terminal']]) {
      const hit = h('button', `game-term-hit game-ctf-${name}`);
      hit.type = 'button';
      hit.setAttribute('aria-label', label);
      hit.addEventListener('click', () => this.close());
      panel.append(hit);
    }

    this.screen = h('div', 'game-ctf-screen');
    this.root = h('div', 'ctf-win');
    this.root.style.width = `${this.designW}px`;
    this.root.style.height = `${this.designH}px`;
    this.root.addEventListener('click', (event) => this.onClick(event));
    this.root.addEventListener('submit', (event) => this.onSubmit(event));
    // Raised by the CTF pages: the mission is over / the countdown reached the start.
    this.root.addEventListener('ctf:timeup', () => this.timeUp());
    this.root.addEventListener('ctf:start', () => this.go(this.url));
    this.screen.append(this.root);
    panel.append(this.screen);
    overlay.append(panel);

    this.resizer = new ResizeObserver(() => this.fit());
    this.resizer.observe(this.screen);
    this.element = overlay;
    this.panel = panel;
  }

  fit() {
    const width = this.screen.clientWidth;
    if (!width) return;
    this.root.style.transform = `scale(${width / this.designW})`;
  }

  /** "Time is Up" over the screen, then the window closes by itself. */
  timeUp() {
    if (this.destroyed || this.ended) return;
    this.ended = true;
    const veil = h('div', 'game-ctf-timeup');
    veil.append(h('strong', '', 'TIME IS UP'), h('span', '', 'La CTF est terminée.'));
    this.screen.append(veil);
    this.closeTimer = setTimeout(() => this.close(), 4000);
  }

  async open(url = BASE) {
    this.fit();
    const cached = warmed && warmed.url === url && performance.now() - warmed.at < WARM_TTL ? warmed.promise : null;
    warmed = null;
    await this.go(url, {}, cached);
  }

  loading() {
    this.root.replaceChildren(h('p', 'ctf-loading', 'Connexion au terminal'));
  }

  async go(url, init = {}, pending = null) {
    const token = ++this.token;
    if (!pending) this.loading();
    let result;
    try {
      result = (await pending) ?? (await request(url, init));
    } catch {
      result = null;
    }
    if (this.destroyed || token !== this.token) return;
    this.show(result);
  }

  show(result) {
    if (!result) {
      this.message('Terminal injoignable. Réessaie dans un instant.');
      return;
    }
    const { response, type, html } = result;
    if (new URL(response.url).pathname.startsWith('/login')) {
      this.message('Session expirée : reconnecte-toi puis rouvre le terminal.');
      return;
    }
    if (html === null) {
      window.open(response.url, '_blank', 'noopener');
      return;
    }
    if (response.status >= 500 || response.status === 404 || response.status === 403) {
      this.message(`Erreur ${response.status} : cette page n’est pas disponible.`);
      return;
    }
    this.url = response.url;
    this.root.innerHTML = html; // server-rendered, auto-escaped Twig
    this.root.querySelector('.main')?.scrollTo?.(0, 0);
    this.root.querySelector('[autofocus]')?.focus?.();
  }

  message(text) {
    const box = h('div', 'ctf-loading', text);
    box.style.animation = 'none';
    this.root.replaceChildren(box);
  }

  inside(url) {
    return url.origin === window.location.origin && (url.pathname === BASE || url.pathname.startsWith(`${BASE}/`));
  }

  onClick(event) {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.target || link.hasAttribute('download')) return;
    const url = new URL(link.href, window.location.href);
    if (!this.inside(url)) return;
    event.preventDefault();
    this.go(url.href);
  }

  onSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method === 'dialog' || event.defaultPrevented) return;
    const url = new URL(form.getAttribute('action') || this.url, this.url);
    if (!this.inside(url)) return;
    event.preventDefault();
    const data = new FormData(form, event.submitter);
    if ((form.method || 'get').toLowerCase() === 'get') {
      for (const [key, value] of data) if (typeof value === 'string') url.searchParams.set(key, value);
      this.go(url.href);
      return;
    }
    this.go(url.href, { method: 'POST', body: data });
  }

  destroy() {
    this.destroyed = true;
    clearTimeout(this.closeTimer);
    this.token += 1;
    this.resizer.disconnect();
    this.root.replaceChildren(); // lets the Stimulus controllers disconnect
    this.element.remove();
  }
}
