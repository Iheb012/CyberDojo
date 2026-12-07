import { Controller } from '@hotwired/stimulus';

// Countdown of a timed lab. The server sets the deadline (LabSession::$expiresAt) and sends the seconds
// left; the browser only displays them. When the time is up the lab area is made inert, and the server
// refuses the flag anyway.
export default class extends Controller {
  static targets = ['label', 'bar', 'work'];
  static values = { remaining: Number, total: Number };

  connect() {
    this.endsAt = performance.now() + Math.max(0, this.remainingValue) * 1000;
    this.tick();
    this.timer = setInterval(() => this.tick(), 250);
  }

  disconnect() {
    clearInterval(this.timer);
  }

  tick() {
    const left = Math.max(0, Math.ceil((this.endsAt - performance.now()) / 1000));
    const minutes = String(Math.floor(left / 60)).padStart(2, '0');
    const seconds = String(left % 60).padStart(2, '0');
    this.labelTarget.textContent = `${minutes}:${seconds}`;
    const total = Math.max(1, this.totalValue);
    this.barTarget.style.width = `${Math.round((left / total) * 100)}%`;
    this.element.classList.toggle('is-low', left <= 60);

    if (left === 0) {
      clearInterval(this.timer);
      this.labelTarget.textContent = 'Temps écoulé';
      for (const area of this.workTargets) area.setAttribute('inert', '');
      this.dispatch('expired');
    }
  }
}
