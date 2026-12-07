import { Controller } from '@hotwired/stimulus';
import { LabShell } from '../game/lab-shell.js';

// Terminal of a simulated lab (templates/course_window/lab.html.twig).
// The scenario comes from the server; the shell only reads it (see assets/game/lab-shell.js).
const MAX_LINES = 300;

export default class extends Controller {
  static targets = ['output', 'prompt', 'input'];
  static values = { scenario: Object };

  connect() {
    this.shell = new LabShell(this.scenarioValue ?? {});
    this.cursor = null; // position in the command history while browsing it
    this.print(this.shell.motd, 'dim');
    this.refreshPrompt();
    this.inputTarget.focus();
  }

  refreshPrompt() {
    this.promptTarget.textContent = this.shell.prompt;
  }

  /** textContent only: scenario text is never interpreted as HTML. */
  print(text, className = '') {
    if (text === '' || text === undefined) return;
    const line = document.createElement('div');
    if (className) line.className = className;
    line.textContent = text;
    this.outputTarget.append(line);
    while (this.outputTarget.childElementCount > MAX_LINES) this.outputTarget.firstElementChild.remove();
    this.outputTarget.scrollTop = this.outputTarget.scrollHeight;
  }

  keydown(event) {
    const input = this.inputTarget;
    if (event.key === 'Enter') {
      event.preventDefault();
      const line = input.value;
      this.print(`${this.shell.prompt} ${line}`, 'cmd');
      const result = this.shell.run(line);
      if (result.clear) this.outputTarget.replaceChildren();
      this.print(result.out);
      if (result.err) this.print(result.err, 'err');
      input.value = '';
      this.cursor = null;
      this.refreshPrompt();
    } else if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
      event.preventDefault();
      const history = this.shell.history;
      if (history.length === 0) return;
      const step = event.key === 'ArrowUp' ? -1 : 1;
      this.cursor = Math.min(history.length, Math.max(0, (this.cursor ?? history.length) + step));
      input.value = history[this.cursor] ?? '';
    } else if (event.key === 'Tab') {
      event.preventDefault();
      const completed = this.shell.complete(input.value);
      if (completed) input.value = completed;
    } else if (event.key === 'l' && event.ctrlKey) {
      event.preventDefault();
      this.outputTarget.replaceChildren();
    }
  }
}
