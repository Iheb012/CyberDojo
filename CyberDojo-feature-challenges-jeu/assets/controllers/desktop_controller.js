import { Controller } from '@hotwired/stimulus';

const THEMES = [
    { id: 'matrix', label: 'Matrix' },
    { id: 'ocean', label: 'Océan' },
    { id: 'violet', label: 'Violet' },
];
const THEME_STORAGE_KEY = 'cyberdojo-theme';

/**
 * Bureau virtuel CTF : ouverture, réduction, agrandissement et fermeture des
 * fenêtres, synchronisation avec la barre des tâches, navigation clavier et
 * thème adaptatif. Les icônes sont de vrais boutons : aucune commande décorative.
 */
export default class extends Controller {
    static targets = ['icon', 'window', 'taskItem', 'startMenu', 'themeButton', 'themeLabel'];

    connect() {
        this.zIndex = 30;
        const initiallyActive = this.windowTargets.find((win) => win.classList.contains('is-active'));
        this.activeId = initiallyActive ? initiallyActive.dataset.desktopWindowId : null;
        this.windowTargets.forEach((win) => this.syncWindow(win, this.activeId));
        this.applyTheme(this.readTheme());
        document.addEventListener('keydown', this.onKeydown);
        document.addEventListener('click', this.onDocumentClick);
    }

    /** Le thème est lu avant le CSS via le script inline : aucun flash de couleur. */
    readTheme() {
        let stored = null;
        try {
            stored = localStorage.getItem(THEME_STORAGE_KEY);
        } catch (error) {
            stored = null;
        }
        if (THEMES.some((theme) => theme.id === stored)) return stored;

        const initial = document.documentElement.dataset.theme;
        return THEMES.some((theme) => theme.id === initial) ? initial : THEMES[0].id;
    }

    applyTheme(id) {
        const theme = THEMES.find((candidate) => candidate.id === id) ?? THEMES[0];
        document.documentElement.dataset.theme = theme.id;
        if (this.hasThemeButtonTarget) {
            this.themeButtonTarget.setAttribute('aria-label', `Changer de thème — actuel : ${theme.label}`);
            this.themeButtonTarget.title = `Thème : ${theme.label} (cliquer pour changer)`;
        }
        if (this.hasThemeLabelTarget) this.themeLabelTarget.textContent = theme.label;
    }

    cycleTheme() {
        const index = THEMES.findIndex((theme) => theme.id === this.readTheme());
        const next = THEMES[(index + 1 + THEMES.length) % THEMES.length];
        this.applyTheme(next.id);
        try {
            localStorage.setItem(THEME_STORAGE_KEY, next.id);
        } catch (error) {
            // Le thème reste appliqué pour cette session même sans stockage.
        }
    }

    disconnect() {
        document.removeEventListener('keydown', this.onKeydown);
        document.removeEventListener('click', this.onDocumentClick);
    }

    onKeydown = (event) => {
        if (event.key !== 'Escape') return;

        if (this.hasStartMenuTarget && !this.startMenuTarget.hidden) {
            this.closeStartMenu();
            return;
        }

        const active = this.windowTargets.find((win) => win.dataset.desktopWindowId === this.activeId);
        if (active && !active.hidden && !active.classList.contains('is-minimized')) {
            this.activeId = null;
            active.classList.add('is-minimized');
            this.sync();
        }
    };

    onDocumentClick = (event) => {
        if (!this.hasStartMenuTarget || this.startMenuTarget.hidden) return;
        if (event.target.closest('.cd-start-menu, [data-action*="toggleStart"]')) return;
        this.closeStartMenu();
    };

    open(event) {
        this.openById(event.currentTarget.dataset.desktopWindowId);
    }

    /** Entrée et Espace sur une icône : le bouton natif gère aussi le clic. */
    iconKeydown(event) {
        if (event.key !== 'Enter' && event.key !== ' ' && event.key !== 'Spacebar') return;
        event.preventDefault();
        this.openById(event.currentTarget.dataset.desktopWindowId);
    }

    openById(id) {
        const win = this.windowTargets.find((element) => element.dataset.desktopWindowId === id);
        if (!win) return;

        if (win.hidden || win.classList.contains('is-minimized')) {
            win.hidden = false;
            win.classList.remove('is-minimized');
            win.classList.add('is-open');
        }

        this.focusWindow(win);
        win.focus({ preventScroll: true });
    }

    close(event) {
        const win = event.target.closest('[data-desktop-target~="window"]');
        if (!win) return;

        const id = win.dataset.desktopWindowId;
        win.hidden = true;
        win.classList.remove('is-open', 'is-active', 'is-maximized', 'is-minimized');
        win.style.zIndex = '';
        this.setMaximizedState(win, false);

        if (this.activeId === id) this.activeId = null;
        this.sync();

        const remaining = this.visibleWindows();
        if (remaining.length) this.focusWindow(remaining[remaining.length - 1]);
    }

    minimize(event) {
        const win = event.target.closest('[data-desktop-target~="window"]');
        if (!win) return;

        win.classList.add('is-minimized');
        if (this.activeId === win.dataset.desktopWindowId) this.activeId = null;
        this.sync();

        const remaining = this.visibleWindows();
        if (remaining.length) this.focusWindow(remaining[remaining.length - 1]);
    }

    maximize(event) {
        const win = event.target.closest('[data-desktop-target~="window"]');
        if (!win) return;

        const maximized = !win.classList.contains('is-maximized');
        this.setMaximizedState(win, maximized);
        this.focusWindow(win);
    }

    toggleTask(event) {
        const id = event.currentTarget.dataset.desktopWindowId;
        const win = this.windowTargets.find((element) => element.dataset.desktopWindowId === id);
        if (!win) return;

        if (this.activeId === id && !win.classList.contains('is-minimized')) {
            win.classList.add('is-minimized');
            this.activeId = null;
            this.sync();
            return;
        }

        this.openById(id);
    }

    toggleStart(event) {
        if (!this.hasStartMenuTarget) return;
        const willOpen = this.startMenuTarget.hidden;
        this.startMenuTarget.hidden = !willOpen;
        event.currentTarget.setAttribute('aria-expanded', String(willOpen));
    }

    closeStartMenu() {
        this.startMenuTarget.hidden = true;
        const button = this.element.querySelector('[data-action*="toggleStart"]');
        if (button) button.setAttribute('aria-expanded', 'false');
    }

    visibleWindows() {
        return this.windowTargets.filter(
            (win) => !win.hidden && !win.classList.contains('is-minimized'),
        );
    }

    focusWindow(win) {
        this.zIndex += 1;
        win.style.zIndex = String(this.zIndex);
        this.windowTargets.forEach((element) => element.classList.toggle('is-active', element === win));
        this.activeId = win.dataset.desktopWindowId;
        this.sync();
    }

    setMaximizedState(win, maximized) {
        win.classList.toggle('is-maximized', maximized);
        const button = win.querySelector('[data-action="desktop#maximize"]');
        if (button) button.setAttribute('aria-pressed', String(maximized));
    }

    sync() {
        this.windowTargets.forEach((win) => this.syncWindow(win, this.activeId));
    }

    syncWindow(win, activeId) {
        const id = win.dataset.desktopWindowId;
        const visible = !win.hidden && !win.classList.contains('is-minimized');
        const active = visible && id === activeId;

        this.iconTargets
            .filter((icon) => icon.dataset.desktopWindowId === id)
            .forEach((icon) => icon.setAttribute('aria-expanded', String(visible)));

        this.taskItemTargets
            .filter((item) => item.dataset.desktopWindowId === id)
            .forEach((item) => {
                item.hidden = !visible;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
            });
    }
}
