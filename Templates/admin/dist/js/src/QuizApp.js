import { QuizDom } from './QuizDom.js';
import { GlobalPopup } from './GlobalPopup.js';
import { PopupInteractions } from './PopupInteractions.js';
import { QuizStore } from './QuizStore.js';
import { SlideRenderer } from './SlideRenderer.js';
import { SlideInteractions } from './SlideInteractions.js';
import { CanvasRenderer } from './CanvasRenderer.js';
import { CanvasInteractions } from './CanvasInteractions.js';
import { QuizStorage } from './QuizStorage.js';
import { CONFIG_PATHS, cleanText } from './constants.js';

export class QuizApp {
  constructor(root = document) {
    this.dom = new QuizDom(root);
    this.store = new QuizStore();
    this.storage = new QuizStorage(this.store);

    this.globalPopup = new GlobalPopup(this.dom);

    this.slideRenderer = new SlideRenderer(this.dom, this.store);
    this.canvasRenderer = new CanvasRenderer(this.dom, this.store);

    this.popupInteractions = new PopupInteractions({
      dom: this.dom,
      popup: this.globalPopup,
      store: this.store,
      canvasRenderer: this.canvasRenderer,
      slideRenderer: this.slideRenderer,
      storage: this.storage,
    });

    this.slideInteractions = new SlideInteractions({
      dom: this.dom,
      store: this.store,
      renderer: this.slideRenderer,
      canvas: this.canvasRenderer,
      storage: this.storage,
      popup: this.globalPopup,
    });

    this.canvasInteractions = new CanvasInteractions({
      dom: this.dom,
      store: this.store,
      canvasRenderer: this.canvasRenderer,
      slideRenderer: this.slideRenderer,
      storage: this.storage,
      popup: this.globalPopup,
    });
  }

  mergeConfigParts(configParts) {
    const [
      coreConfig = {},
      layoutsConfig = {},
      themesConfig = {},
      audioConfig = {},
      questionTypesConfig = {},
      quizzesConfig = {},
    ] = configParts;

    return {
      common: {
        ...(coreConfig.common || {}),
        builder: {
          ...((coreConfig.common || {}).builder || {}),
          ...(layoutsConfig.builder || {}),
        },
      },
      assets: {
        themes: Array.isArray(themesConfig.themes) ? themesConfig.themes : [],
        themeImageLibrary: Array.isArray(themesConfig.themeImageLibrary) ? themesConfig.themeImageLibrary : [],
        audioLibrary: Array.isArray(audioConfig.audioLibrary) ? audioConfig.audioLibrary : [],
      },
      questionTypes: Array.isArray(questionTypesConfig.questionTypes) ? questionTypesConfig.questionTypes : [],
      quizzes: Array.isArray(quizzesConfig.quizzes) ? quizzesConfig.quizzes : [],
    };
  }

  async loadJsonConfig(url) {
    const cacheBustedUrl = `${url}${url.includes('?') ? '&' : '?'}_ts=${Date.now()}`;
    const response = await fetch(cacheBustedUrl, {
      credentials: 'same-origin',
      cache: 'no-store',
    });

    if (!response.ok) {
      throw new Error(`Config load failed: ${response.status} for ${url}`);
    }

    return response.json();
  }

  /**
   * Biblioteca de muzică: fișierele încărcate de super-admin pe server, pe categorii
   * (așteptare, intro, început, gong start/final, întrebare, corect, greșit).
   */
  async loadAudioLibraryFromServer() {
    try {
      const response = await fetch(`${CONFIG_PATHS.CONFIG_BUILDER_API}?action=list_assets&type=audio&_ts=${Date.now()}`, {
        credentials: 'same-origin',
        cache: 'no-store',
      });
      const json = await response.json();
      const items = Array.isArray(json.items) ? json.items : [];
      if (!items.length) return;
      const config = this.store.config || {};
      config.assets = config.assets || {};
      config.assets.audioLibrary = items.map((item) => ({
        id: item.id || item.name,
        name: item.label || item.name,
        category: item.category || 'question',
        url: item.url,
      }));
      this.store.setConfig(config);
    } catch (error) {
      console.warn('Biblioteca audio nu a putut fi încărcată:', error);
    }
  }

  /** Butoanele „Salvează” (manual) și „Lansează” (doar după salvare). */
  bindSaveAndLaunch() {
    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-action="open-quiz-settings"]');
      if (!trigger) return;
      event.preventDefault();
      const data = this.store.getData();
      data.settings = data.settings || {};
      const currentTitle = data.settings.title || '';
      const newTitle = window.prompt('Denumirea quiz-ului (apare în bibliotecă):', currentTitle);
      if (newTitle === null) return;
      data.settings.title = cleanText(newTitle).trim().slice(0, 120);
      this.storage.save();
    });

    document.addEventListener('click', async (event) => {
      const trigger = event.target.closest('[data-action="save"], [data-action="launch-quiz"]');
      if (!trigger) return;
      event.preventDefault();

      trigger.disabled = true;
      const saved = await this.storage.saveNow();
      trigger.disabled = false;

      if (!saved || !this.storage.getQuizId()) {
        window.alert('Quiz-ul nu a putut fi salvat pe server. Verifică conexiunea și încearcă din nou. Lansarea este posibilă doar după salvare.');
        return;
      }

      if (trigger.dataset.action === 'launch-quiz') {
        // Pagina quiz-ului are opțiunile de lansare: live, asincron, echipă, solo.
        window.location.href = `/public/desquizz?id=${encodeURIComponent(this.storage.getQuizId())}`;
      }
    });
  }

  async loadConfig() {
    try {
      const configParts = await Promise.all([
        this.loadJsonConfig(CONFIG_PATHS.BUILDER_CORE_JSON),
        this.loadJsonConfig(CONFIG_PATHS.BUILDER_LAYOUTS_JSON),
        this.loadJsonConfig(CONFIG_PATHS.BUILDER_THEMES_JSON),
        this.loadJsonConfig(CONFIG_PATHS.BUILDER_AUDIO_JSON),
        this.loadJsonConfig(CONFIG_PATHS.QUESTION_TYPES_JSON),
        this.loadJsonConfig(CONFIG_PATHS.QUIZZES_JSON),
      ]);

      const config = this.mergeConfigParts(configParts);
      this.store.setConfig(config);
    } catch (error) {
      try {
        const legacyConfig = await this.loadJsonConfig(CONFIG_PATHS.QUIZ_LIBRARY_JSON);
        this.store.setConfig(legacyConfig);
      } catch (legacyError) {
        console.warn('Quiz config not loaded:', error, legacyError);
      }
    }
  }

  async init() {
    await this.loadConfig();
    await this.loadAudioLibraryFromServer();

    // Continuă ultimul draft de pe cont (sau ?id=…), nu pornește un quiz gol.
    const loaded = await this.storage.load();

    this.store.ensureInit();
    if (!loaded) {
      this.storage.save();
    }
    this.storage.startAutosave();
    this.bindSaveAndLaunch();

    this.globalPopup.init();

    this.slideRenderer.renderSlides();
    this.canvasRenderer.render();

    this.popupInteractions.bind();
    this.slideInteractions.bind();
    this.canvasInteractions.bind();
  }
}
