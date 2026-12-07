// Course window of the course rooms and the course lobby.
//
// Same idea as CtfWindow (ctf-window.js, left untouched on purpose): pure DOM on top of the frame art
// (public/game/ui/course-*-frame.jpg), no iframe and no second page. The screens are Twig fragments of
// templates/course_window/ requested with XHR (CourseWindowController); links and forms are followed
// with fetch() so the game never reloads. Stimulus controllers inside a fragment (lab terminal, lab
// timer) connect on their own when the fragment is inserted.
// The CSS is assets/styles/course-window.css.

const BASE = '/jeu/cours';
// Size (px) of the screen the pages are drawn at, then scaled to the frame's screen area.
const DESIGN = [1000, 393];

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

export class CourseWindow {
  /** art: frame image of the room; close: called to close the window. */
  constructor({ art = '', close }) {
    this.close = close;
    this.art = art;
    [this.designW, this.designH] = DESIGN;
    this.destroyed = false;
    this.url = BASE;
    this.token = 0;
    this.build();
  }

  build() {
    // `is-ctf` gives the window the same keyboard rules as the CTF one (Escape / E close it,
    // except while typing in a field: flags and the lab terminal).
    const overlay = h('div', 'game-overlay is-ctf is-course');
    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) this.close();
    });

    const panel = h('div', 'game-course-panel');
    if (this.art) {
      const art = h('img', 'game-term-art');
      art.alt = '';
      art.draggable = false;
      art.addEventListener('error', () => panel.classList.add('no-art'));
      art.src = this.art;
      panel.append(art);
    } else {
      panel.classList.add('no-art');
    }
    for (const [name, label] of [['close', 'Fermer la fenêtre'], ['exit', 'Quitter le terminal']]) {
      const hit = h('button', `game-term-hit game-course-${name}`);
      hit.type = 'button';
      hit.setAttribute('aria-label', label);
      hit.addEventListener('click', () => this.close());
      panel.append(hit);
    }

    this.screen = h('div', 'game-course-screen');
    this.root = h('div', 'course-win');
    this.root.style.width = `${this.designW}px`;
    this.root.style.height = `${this.designH}px`;
    this.root.addEventListener('click', (event) => this.onClick(event));
    this.root.addEventListener('submit', (event) => this.onSubmit(event));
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

  async open(url = BASE) {
    this.fit();
    await this.go(url);
  }

  loading() {
    this.root.replaceChildren(h('p', 'cw-loading', 'Connexion au terminal'));
  }

  async go(url, init = {}) {
    const token = ++this.token;
    this.loading();
    let result;
    try {
      result = await request(url, init);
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
    const { response, html } = result;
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
    this.root.querySelector('.cw-pane')?.scrollTo?.(0, 0);
    this.root.querySelector('[autofocus]')?.focus?.();
  }

  message(text) {
    const box = h('div', 'cw-loading', text);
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
    this.token += 1;
    this.resizer.disconnect();
    this.root.replaceChildren(); // lets the Stimulus controllers disconnect
    this.element.remove();
  }
}
