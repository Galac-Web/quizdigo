import { cleanQuizStrings } from './constants.js';

/**
 * Salvarea quiz-ului din editor.
 *
 *  - Salvare automată PE CONT la fiecare secundă (doar dacă s-a schimbat ceva), plus salvare manuală.
 *  - Copie de rezervă locală (localStorage) – dacă pică internetul, nu se pierde nimic.
 *  - La reintrare în cont se continuă ULTIMUL draft (nu pornește un quiz gol).
 *    /public/addquizz?id=123  → quiz-ul 123
 *    /public/addquizz?new=1   → quiz nou, gol
 *    /public/addquizz         → ultimul quiz editat
 *  - Lansarea e permisă doar după o salvare reușită pe server (vezi isSavedOnServer()).
 */
export class QuizStorage {
  constructor(store, storageKey = 'quiz_builder_data', options = {}) {
    this.store = store;
    this.storageKey = storageKey;
    this.endpoint = options.endpoint || '/quiz_autosave.php';
    this.intervalMs = options.intervalMs || 1000;

    this.dirty = false;
    this.inFlight = null;
    this.lastSavedAt = null;
    this.lastError = '';
    this.timer = null;
    this.statusElement = null;
  }

  /* ---------------- stare vizibilă ---------------- */

  ensureStatusElement() {
    if (this.statusElement || typeof document === 'undefined') return this.statusElement;
    this.statusElement = document.createElement('div');
    this.statusElement.className = 'qd-save-status';
    this.statusElement.setAttribute('role', 'status');
    this.statusElement.setAttribute('aria-live', 'polite');
    document.body.appendChild(this.statusElement);
    return this.statusElement;
  }

  setStatus(text, state = '') {
    const element = this.ensureStatusElement();
    if (!element) return;
    element.textContent = text;
    element.className = `qd-save-status ${state ? `is-${state}` : ''}`;
  }

  formatTime(date) {
    return date.toLocaleTimeString('ro-RO', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  }

  /* ---------------- API folosit de editor ---------------- */

  /** Apelat după fiecare modificare: salvează local imediat și marchează pentru server. */
  save() {
    this.saveLocal();
    this.dirty = true;
    if (!this.inFlight) this.setStatus('Modificări nesalvate…', 'dirty');
    return true;
  }

  saveLocal() {
    try {
      localStorage.setItem(this.storageKey, JSON.stringify(this.store.getData()));
      return true;
    } catch (error) {
      // localStorage plin (ex. imagini mari) – serverul rămâne sursa principală
      return false;
    }
  }

  getQuizId() {
    const id = Number(this.store.getData()?.id_quiz || 0);
    return id > 0 ? id : null;
  }

  isSavedOnServer() {
    return !!this.getQuizId() && !this.dirty && !this.inFlight;
  }

  /** Salvare imediată pe server (butonul „Salvează” și înainte de lansare). */
  async saveNow() {
    if (this.inFlight) {
      await this.inFlight.catch(() => {});
    }
    if (!this.dirty && this.getQuizId()) return true;
    this.dirty = true;
    return this.flush();
  }

  async flush() {
    if (!this.dirty || this.inFlight) return !this.dirty;

    this.dirty = false;
    this.setStatus('Se salvează…', 'saving');
    const payload = cleanQuizStrings(this.store.getData());

    this.inFlight = fetch(`${this.endpoint}?action=save`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    })
      .then(async (response) => {
        const json = await response.json().catch(() => ({}));
        if (!response.ok || !json.success) {
          throw new Error(json.message || `Eroare ${response.status}`);
        }
        if (json.id_quiz) {
          this.store.getData().id_quiz = Number(json.id_quiz);
          this.updateUrlWithId(Number(json.id_quiz));
        }
        this.lastSavedAt = new Date();
        this.lastError = '';
        this.saveLocal();
        if (!this.dirty) this.setStatus(`Salvat în cont · ${this.formatTime(this.lastSavedAt)}`);
        return true;
      })
      .catch((error) => {
        this.dirty = true; // reîncearcă la următoarea secundă
        this.lastError = error.message;
        this.setStatus(`Nesalvat pe server – reîncerc… (${error.message})`, 'error');
        return false;
      })
      .finally(() => {
        this.inFlight = null;
      });

    return this.inFlight;
  }

  startAutosave() {
    if (this.timer) return;
    this.timer = setInterval(() => {
      if (this.dirty && !this.inFlight) this.flush();
    }, this.intervalMs);

    window.addEventListener('beforeunload', (event) => {
      if (!this.dirty && !this.inFlight) return;
      // Ultima încercare la închiderea paginii
      try {
        const blob = new Blob([JSON.stringify(cleanQuizStrings(this.store.getData()))], { type: 'application/json' });
        navigator.sendBeacon(`${this.endpoint}?action=save`, blob);
      } catch (error) { /* ignorat */ }
      event.preventDefault();
      event.returnValue = '';
    });
  }

  updateUrlWithId(quizId) {
    try {
      const url = new URL(window.location.href);
      if (url.searchParams.get('id') === String(quizId)) return;
      url.searchParams.set('id', String(quizId));
      url.searchParams.delete('new');
      window.history.replaceState({}, '', url.toString());
    } catch (error) { /* ignorat */ }
  }

  /* ---------------- încărcare ---------------- */

  /** Încarcă: ?id → acel quiz; ?new=1 → gol; altfel ultimul draft de pe cont; la nevoie copia locală. */
  async load() {
    const params = new URLSearchParams(window.location.search);
    const requestedId = Number(params.get('id') || 0);
    const wantsNew = params.get('new') === '1';

    if (wantsNew) {
      this.clear();
      return false;
    }

    try {
      const query = requestedId > 0 ? `action=get&id=${requestedId}` : 'action=latest';
      const response = await fetch(`${this.endpoint}?${query}`, { credentials: 'same-origin', cache: 'no-store' });
      const json = await response.json();
      if (response.ok && json.success && json.data && Array.isArray(json.data.slides)) {
        this.store.setData(json.data);
        this.lastSavedAt = json.saved_at ? new Date(json.saved_at) : new Date();
        this.setStatus(`Salvat în cont · ${this.formatTime(this.lastSavedAt)}`);
        this.updateUrlWithId(Number(json.data.id_quiz));
        return true;
      }
      if (response.ok && json.success && !json.data && requestedId === 0) {
        // Utilizatorul nu are încă niciun quiz → pornim de la copia locală (dacă există) sau gol
        return this.loadLocal(true);
      }
    } catch (error) {
      this.setStatus('Fără conexiune la server – lucrezi pe copia locală', 'error');
    }

    return this.loadLocal(true);
  }

  loadLocal(markDirty = false) {
    try {
      const raw = localStorage.getItem(this.storageKey);
      if (!raw) return false;
      const parsed = JSON.parse(raw);
      if (!parsed || !Array.isArray(parsed.slides)) return false;
      this.store.setData(parsed);
      if (markDirty) this.dirty = true; // se urcă pe cont la prima secundă
      return true;
    } catch (error) {
      return false;
    }
  }

  clear() {
    try {
      localStorage.removeItem(this.storageKey);
      return true;
    } catch (error) {
      return false;
    }
  }
}
