/**
 * QuizDigo – motor de punctaj (același calcul în editor, joc live, asincron și solo).
 *
 * Regula cerută de client:
 *  1. Variante de punctaj per întrebare: 100, 200, „dublu” (x2), „fără punctaj”.
 *  2. Răspuns corect în PRIMA secundă = punctajul maxim.
 *     După prima secundă, punctele scad după raportul dintre secunda în care s-a răspuns
 *     și timpul ales pentru întrebare:   puncte = bază × (1 − secunde / timp)
 *  3. Bonus de viteză (separat): dacă răspunde în primele N secunde (implicit 10),
 *     se adaugă P% din bază (implicit 50%: la 100 puncte → +50).
 *  4. Penalizare (doar dacă e bifată): răspunsul greșit SCADE puncte
 *     (implicit cât valoarea de bază a întrebării; „half” = jumătate).
 *  5. „Dublu” înmulțește cu 2 tot rezultatul întrebării (bază + bonus, sau penalizarea).
 *
 * Toate valorile sunt numere întregi. Formula e un singur loc: dacă clientul confirmă alte
 * cifre, se schimbă doar aici (și în oglinda PHP: src/Services/ScoringEngine.php).
 */

export const SCORE_MODES = [
  { id: 'points_100', label: '100 puncte', basePoints: 100, multiplier: 1 },
  { id: 'points_200', label: '200 puncte', basePoints: 200, multiplier: 1 },
  { id: 'double', label: 'Punctaj dublu', basePoints: 100, multiplier: 2 },
  { id: 'none', label: 'Fără punctaj', basePoints: 0, multiplier: 0 },
];

export const DEFAULT_SCORE_MODE = 'points_100';

export function getScoreMode(modeId) {
  return SCORE_MODES.find((mode) => mode.id === modeId) || SCORE_MODES[0];
}

/**
 * Deduce modul din setările vechi (basePoints 1000, doubleStandard, noPoints).
 */
export function resolveScoreModeId(scoring = {}) {
  if (scoring.mode && SCORE_MODES.some((mode) => mode.id === scoring.mode)) return scoring.mode;
  if (scoring.noPoints || Number(scoring.basePoints) === 0) return 'none';
  if (scoring.doubleStandard) return 'double';
  if (Number(scoring.basePoints) === 200) return 'points_200';
  return DEFAULT_SCORE_MODE;
}

/** "20s" → 20, "1m" → 60, "1m 30s" → 90, "90" → 90. */
export function parseTimerSeconds(timerValue, fallback = 20) {
  const text = String(timerValue ?? '').toLowerCase().trim();
  if (!text) return fallback;
  const minutes = Number((text.match(/(\d+)\s*m/) || [])[1] || 0);
  const seconds = Number((text.match(/(\d+)\s*s/) || [])[1] || 0);
  let total = minutes * 60 + seconds;
  if (!total && /^\d+$/.test(text)) total = Number(text);
  return total > 0 ? total : fallback;
}

/**
 * @param {object} input
 * @param {boolean} input.correct           răspunsul e corect?
 * @param {boolean} [input.answered=true]   a răspuns (false = nu a răspuns la timp → 0)
 * @param {number}  input.secondsElapsed    secunde de la afișarea întrebării până la răspuns
 * @param {number}  input.timeLimitSeconds  timpul ales pentru întrebare
 * @param {object}  [input.scoring]         setările întrebării (mode, speedBonus, wrongAnswerPenalty)
 * @returns {{points:number, base:number, timePoints:number, speedBonus:number, penalty:number, multiplier:number, modeId:string}}
 */
export function computeQuestionScore({
  correct,
  answered = true,
  secondsElapsed,
  timeLimitSeconds,
  scoring = {},
}) {
  const modeId = resolveScoreModeId(scoring);
  const mode = getScoreMode(modeId);
  const base = mode.basePoints;
  const multiplier = mode.multiplier;
  const limit = Math.max(1, Number(timeLimitSeconds) || 20);
  const elapsed = Math.max(0, Math.min(limit, Number(secondsElapsed) || 0));

  const result = { points: 0, base, timePoints: 0, speedBonus: 0, penalty: 0, multiplier, modeId };

  if (multiplier === 0 || !answered) {
    return result;
  }

  if (correct) {
    const timePoints = elapsed <= 1 ? base : Math.round(base * (1 - elapsed / limit));
    result.timePoints = Math.max(0, timePoints);

    const bonusConfig = scoring.speedBonus || {};
    const bonusEnabled = bonusConfig.enabled !== false;
    const withinSeconds = Number(bonusConfig.withinSeconds ?? 10);
    const percent = Number(bonusConfig.percent ?? 50);
    if (bonusEnabled && elapsed <= withinSeconds) {
      result.speedBonus = Math.round(base * percent / 100);
    }

    result.points = (result.timePoints + result.speedBonus) * multiplier;
    return result;
  }

  const penaltyConfig = scoring.wrongAnswerPenalty || {};
  if (penaltyConfig.enabled) {
    const penaltyBase = penaltyConfig.mode === 'half' ? Math.round(base / 2) : base;
    result.penalty = penaltyBase * multiplier;
    result.points = -result.penalty;
  }

  return result;
}

/**
 * Text scurt pentru editor, cu exemple calculate de motor (nu cifre scrise de mână).
 */
export function describeScoring(scoring = {}, timeLimitSeconds = 20) {
  const mode = getScoreMode(resolveScoreModeId(scoring));
  if (mode.multiplier === 0) {
    return 'Fără punctaj: întrebarea nu adaugă și nu scade puncte.';
  }

  const limit = Math.max(1, Number(timeLimitSeconds) || 20);
  const sample = (seconds) => computeQuestionScore({ correct: true, secondsElapsed: seconds, timeLimitSeconds: limit, scoring }).points;
  const wrong = computeQuestionScore({ correct: false, secondsElapsed: 1, timeLimitSeconds: limit, scoring }).points;
  const half = Math.max(1, Math.round(limit / 2));
  const bonus = scoring.speedBonus || {};
  const bonusText = bonus.enabled === false
    ? 'fără bonus de viteză'
    : `bonus +${Number(bonus.percent ?? 50)}% în primele ${Number(bonus.withinSeconds ?? 10)} s`;

  return `${mode.label}${mode.multiplier > 1 ? ' (x2)' : ''}, ${bonusText}. ` +
    `Exemple (${limit} s): în prima secundă = ${sample(1)} p, la ${half} s = ${sample(half)} p, la ${limit} s = ${sample(limit)} p` +
    (scoring.wrongAnswerPenalty?.enabled ? `, greșit = ${wrong} p.` : ', greșit = 0 p.');
}
