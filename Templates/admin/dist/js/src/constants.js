export const CONFIG_PATHS = {
  BUILDER_CORE_JSON: new URL('../configs/builder-core.json', import.meta.url).href,
  BUILDER_LAYOUTS_JSON: new URL('../configs/builder-layouts.json', import.meta.url).href,
  BUILDER_THEMES_JSON: new URL('../configs/builder-themes.json', import.meta.url).href,
  BUILDER_AUDIO_JSON: new URL('../configs/builder-audio.json', import.meta.url).href,
  QUESTION_TYPES_JSON: new URL('../configs/question-types.json', import.meta.url).href,
  QUIZZES_JSON: new URL('../configs/quizzes.json', import.meta.url).href,
  CONFIG_BUILDER_API: new URL('../configs/config-builder-api.php', import.meta.url).href,
  QUIZ_LIBRARY_JSON: new URL('../configs/quiz-library.json', import.meta.url).href,
};

export const STOCK_IMAGES = [
  {
    id: 'img_1',
    name: 'Education 1',
    url: 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?q=80&w=1200'
  },
  {
    id: 'img_2',
    name: 'Technology 1',
    url: 'https://images.unsplash.com/photo-1518770660439-4636190af475?q=80&w=1200'
  },
  {
    id: 'img_3',
    name: 'Abstract 1',
    url: 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=1200'
  },
  {
    id: 'img_4',
    name: 'School 1',
    url: 'https://images.unsplash.com/photo-1434031215662-72ee337ec3b3?q=80&w=1200'
  }
];

export const THEMES = [
  {
    id: 'theme_1',
    name: 'Abstract Blue',
    url: 'https://images.unsplash.com/photo-1557683316-973673baf926?q=80&w=1200'
  },
  {
    id: 'theme_2',
    name: 'Education',
    url: 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?q=80&w=1200'
  },
  {
    id: 'theme_3',
    name: 'Technology',
    url: 'https://images.unsplash.com/photo-1518770660439-4636190af475?q=80&w=1200'
  },
  {
    id: 'theme_4',
    name: 'School',
    url: 'https://images.unsplash.com/photo-1434031215662-72ee337ec3b3?q=80&w=1200'
  }
];

// Culori proprii QuizDigo (nu setul roșu/albastru/galben/verde de la Kahoot).
// Numele vechi de clase rămân, dar CSS-ul din addquizz.php le dă nuanțele noi.
export const COLORS = ['purple', 'orange', 'green', 'yellow', 'blue', 'red'];

// Biblioteca audio vine de pe server (încărcată de super-admin, pe categorii).
export const STOCK_AUDIO = [];

/** Categoriile bibliotecii de muzică pentru jocul live (încărcate de super-admin). */
export const AUDIO_CATEGORIES = [
  { id: 'lobby', label: 'Pagina de așteptare' },
  { id: 'intro', label: 'Intro' },
  { id: 'gameStart', label: 'Început de joc' },
  { id: 'gongStart', label: 'Gong de start' },
  { id: 'gongEnd', label: 'Gong de final' },
  { id: 'question', label: 'Muzică întrebare' },
  { id: 'correct', label: 'Răspuns corect' },
  { id: 'wrong', label: 'Răspuns greșit' },
];

export const SUPPORTED_TIMERS = ['5s', '10s', '20s', '30s', '60s', '90s', '120s', '240s', '300s'];
// Variante de punctaj cerute: 100, 200, dublu, fără punctaj (vezi ScoringEngine.js).
export const SCORE_OPTIONS = [100, 200, 'double', 0];

export const DEFAULT_LIMITS = {
  questionTextMaxLength: 130,
  answerTextMaxLength: 130,
  minAnswers: 2,
  standardAnswers: 4,
  maxAnswers: 6,
  openAnswerMaxLength: 20,
  openAnswerMaxVariants: 5,
  matchPairsMax: 5,
  matchExtrasMax: 3,
  puzzleMinBlocks: 2,
  puzzleMaxBlocks: 5,
  fillBlankMaxWords: 5,
};

export const DEFAULT_TYPE_LABELS = {
  confirm: 'Confirmă răspunsul',
};

export const DEFAULT_AUDIO_SETTINGS = {
  masterEnabled: true,
  musicEnabled: false,
  musicTrackId: '',
  musicUrl: '',
  gongEnabled: false,
  gongStartUrl: '',
  gongEndUrl: '',
  answerSoundsEnabled: true,
  correctSoundId: '',
  correctSoundUrl: '',
  wrongSoundId: '',
  wrongSoundUrl: '',
};

export const DEFAULT_TIMER_SETTINGS = {
  enabled: true,
  selected: '20s',
  allowed: SUPPORTED_TIMERS,
};

export const DEFAULT_SCORING_SETTINGS = {
  mode: 'points_100',
  basePoints: 100,
  allowedBasePoints: SCORE_OPTIONS,
  doubleStandard: false,
  noPoints: false,
  speedBonus: {
    enabled: true,
    percent: 50,
    withinSeconds: 10,
  },
  wrongAnswerPenalty: {
    enabled: false,
    mode: 'equal_to_correct',
  },
};
export const DEFAULT_SLIDE = {
  id: null,
  type: 'quiz',
  title: '',
  description: '',
  background: '',
  imageCenter: '',
  media: null,

  answers: ['', '', '', ''],
  answerImages: ['', '', '', ''],
  correctAnswerIndex: null,
  correctAnswerIndexes: [],
  selectType: 'single',

  infoMode: false,
  linkUrl: '',
  linkLabel: '',
  mode: 'single',

  musicUrl: '',

  settings: {
    timer: {
      selected: '20s',
    },
    scoring: {
      mode: 'points_100',
      basePoints: 100,
    },
    audio: {
      musicEnabled: false,
      answerSoundsEnabled: false,
      gongEnabled: false,
      musicUrl: '',
      correctSoundUrl: '',
      wrongSoundUrl: '',
      gongStartUrl: '',
      gongEndUrl: '',
    },
    imageReveal: {
      mode: 'original',
    },
    limits: {
      questionTextMaxLength: 130,
      answerTextMaxLength: 130,
    }
  }
};

/**
 * Curăță textul venit din câmpuri editabile: &nbsp; / spațiu neseparabil → spațiu obișnuit,
 * fără spații duble. Astfel în joc nu mai apare „Care este numele&nbsp;”.
 */
export function cleanText(value) {
  return String(value ?? '')
    .replace(/&nbsp;|&#160;|&#xa0;/gi, ' ')
    .replace(/\u00a0/g, ' ')
    .replace(/[ \t]{2,}/g, ' ');
}

/** Aplică cleanText pe toate șirurile dintr-un quiz (titluri, răspunsuri, descrieri). */
export function cleanQuizStrings(node) {
  if (typeof node === 'string') return cleanText(node);
  if (Array.isArray(node)) return node.map(cleanQuizStrings);
  if (node && typeof node === 'object') {
    const out = {};
    for (const key of Object.keys(node)) {
      const value = node[key];
      // URL-urile și datele binare nu se ating
      out[key] = (typeof value === 'string' && /url|src|image|background|data/i.test(key)) ? value : cleanQuizStrings(value);
    }
    return out;
  }
  return node;
}
