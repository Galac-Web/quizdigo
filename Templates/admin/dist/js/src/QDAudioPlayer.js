/**
 * QuizDigo – player audio stabil (editor + joc live).
 *
 * De ce: playerul vechi cădea pe o versiune veche și nu cânta fișierele (mp4 ca audio,
 * linkuri de exemplu, autoplay blocat de browser fără niciun mesaj).
 *
 *  - HTML5 Audio nativ, fără biblioteci; MP3 (recomandat), OGG, WAV.
 *  - Deblocare automată la primul click/atingere (browserele blochează sunetul până atunci).
 *  - Două canale: „music” (în buclă, cu fade) și „sfx” (gong, corect, greșit) – nu se taie între ele.
 *  - Erorile nu opresc jocul; se raportează prin onError.
 *
 * Folosire:
 *   const audio = new QDAudioPlayer({ volume: 0.6 });
 *   audio.playMusic(url);           // pagina de așteptare / întrebare (buclă)
 *   audio.playEffect(url);          // gong, corect, greșit
 *   audio.stopMusic();              // la final
 */
export class QDAudioPlayer {
  constructor({ volume = 0.6, onError = null } = {}) {
    this.volume = volume;
    this.onError = onError;
    this.unlocked = false;
    this.pendingMusicUrl = null;

    this.music = new Audio();
    this.music.loop = true;
    this.music.preload = 'auto';

    this.effects = [new Audio(), new Audio(), new Audio()];
    this.effectIndex = 0;

    this.unlock = this.unlock.bind(this);
    if (typeof document !== 'undefined') {
      ['pointerdown', 'keydown', 'touchstart'].forEach((eventName) => {
        document.addEventListener(eventName, this.unlock, { once: false, passive: true });
      });
    }
  }

  static isPlayableUrl(url) {
    const text = String(url || '').trim();
    if (!text) return false;
    if (/site-ul-tau\.com/i.test(text)) return false; // linkuri de exemplu
    return /\.(mp3|ogg|wav)(\?|#|$)/i.test(text) || text.startsWith('blob:');
  }

  unlock() {
    if (this.unlocked) return;
    this.unlocked = true;
    if (this.pendingMusicUrl) {
      const url = this.pendingMusicUrl;
      this.pendingMusicUrl = null;
      this.playMusic(url);
    }
  }

  reportError(error, url) {
    if (typeof this.onError === 'function') this.onError(error, url);
    else console.warn('[QDAudio]', url, error?.message || error);
  }

  setVolume(volume) {
    this.volume = Math.max(0, Math.min(1, Number(volume) || 0));
    this.music.volume = this.volume;
    this.effects.forEach((effect) => { effect.volume = this.volume; });
  }

  playMusic(url, { fadeMs = 600 } = {}) {
    if (!QDAudioPlayer.isPlayableUrl(url)) {
      this.reportError(new Error('Fișier audio invalid (folosește MP3).'), url);
      return Promise.resolve(false);
    }
    if (!this.unlocked) {
      this.pendingMusicUrl = url; // pornește la primul click
    }
    if (this.music.src !== new URL(url, window.location.href).href) {
      this.music.src = url;
    }
    this.music.volume = 0;
    return this.music.play()
      .then(() => {
        this.unlocked = true;
        this.fadeTo(this.music, this.volume, fadeMs);
        return true;
      })
      .catch((error) => {
        if (error?.name === 'NotAllowedError') {
          this.pendingMusicUrl = url;
          return false;
        }
        this.reportError(error, url);
        return false;
      });
  }

  stopMusic({ fadeMs = 400 } = {}) {
    return this.fadeTo(this.music, 0, fadeMs).then(() => {
      this.music.pause();
      this.music.currentTime = 0;
    });
  }

  playEffect(url) {
    if (!QDAudioPlayer.isPlayableUrl(url)) return Promise.resolve(false);
    const effect = this.effects[this.effectIndex];
    this.effectIndex = (this.effectIndex + 1) % this.effects.length;
    effect.src = url;
    effect.volume = this.volume;
    effect.currentTime = 0;
    return effect.play().then(() => true).catch((error) => {
      if (error?.name !== 'NotAllowedError') this.reportError(error, url);
      return false;
    });
  }

  /** Previzualizare scurtă în editor (max. 10 s). */
  preview(url, seconds = 10) {
    this.stopPreview();
    return this.playEffect(url).then((ok) => {
      if (ok) this.previewTimer = setTimeout(() => this.stopPreview(), seconds * 1000);
      return ok;
    });
  }

  stopPreview() {
    clearTimeout(this.previewTimer);
    this.effects.forEach((effect) => { effect.pause(); });
  }

  fadeTo(audioElement, targetVolume, durationMs) {
    return new Promise((resolve) => {
      const start = audioElement.volume;
      const steps = Math.max(1, Math.round(durationMs / 40));
      let step = 0;
      const timer = setInterval(() => {
        step += 1;
        audioElement.volume = Math.max(0, Math.min(1, start + (targetVolume - start) * (step / steps)));
        if (step >= steps) {
          clearInterval(timer);
          resolve();
        }
      }, 40);
    });
  }
}

/** Momentele din jocul live pentru care se alege muzică (la nivel de quiz). */
export const LIVE_AUDIO_SLOTS = [
  { key: 'lobby', category: 'lobby', label: 'Pagina de așteptare' },
  { key: 'intro', category: 'intro', label: 'Intro' },
  { key: 'gameStart', category: 'gameStart', label: 'Început de joc' },
  { key: 'gongStart', category: 'gongStart', label: 'Gong de start' },
  { key: 'gongEnd', category: 'gongEnd', label: 'Gong de final' },
  { key: 'correct', category: 'correct', label: 'Răspuns corect' },
  { key: 'wrong', category: 'wrong', label: 'Răspuns greșit' },
];
