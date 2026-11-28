/**
 * QuizDigo – utilitare media (YouTube cu fragment, timp m:ss).
 * Folosite în editor și în joc, ca să se redea exact același fragment.
 */

/** "1:28" / "88" / "01:01:28" → secunde (număr) sau null dacă e gol/invalid. */
export function parseClock(value) {
  const text = String(value ?? '').trim();
  if (text === '') return null;
  if (/^\d+(\.\d+)?$/.test(text)) return Math.floor(Number(text));
  const parts = text.split(':').map((part) => part.trim());
  if (parts.some((part) => !/^\d+$/.test(part)) || parts.length > 3) return null;
  return parts.reduce((total, part) => total * 60 + Number(part), 0);
}

/** secunde → "m:ss" (gol pentru null). */
export function formatClock(seconds) {
  if (seconds === null || seconds === undefined || seconds === '' || !Number.isFinite(Number(seconds))) return '';
  const total = Math.max(0, Math.floor(Number(seconds)));
  const hours = Math.floor(total / 3600);
  const minutes = Math.floor((total % 3600) / 60);
  const secs = String(total % 60).padStart(2, '0');
  return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${secs}` : `${minutes}:${secs}`;
}

/** Extrage ID-ul unui clip din orice format de link YouTube. */
export function getYoutubeId(url) {
  const text = String(url ?? '').trim();
  const patterns = [
    /youtu\.be\/([A-Za-z0-9_-]{11})/,
    /[?&]v=([A-Za-z0-9_-]{11})/,
    /youtube(?:-nocookie)?\.com\/(?:embed|shorts|live|v)\/([A-Za-z0-9_-]{11})/,
  ];
  for (const pattern of patterns) {
    const match = text.match(pattern);
    if (match) return match[1];
  }
  return /^[A-Za-z0-9_-]{11}$/.test(text) ? text : '';
}

/** Citește începutul din link (t=88, t=1m28s, start=88) dacă există. */
export function getYoutubeStartFromUrl(url) {
  const match = String(url ?? '').match(/[?&#](?:t|start)=([0-9hms]+)/);
  if (!match) return null;
  const raw = match[1];
  if (/^\d+$/.test(raw)) return Number(raw);
  const h = Number((raw.match(/(\d+)h/) || [])[1] || 0);
  const m = Number((raw.match(/(\d+)m/) || [])[1] || 0);
  const s = Number((raw.match(/(\d+)s/) || [])[1] || 0);
  return h * 3600 + m * 60 + s;
}

/**
 * Link de încorporare cu fragment: youtube-nocookie, start/end, fără clipuri sugerate la final.
 * În joc se folosește autoplay=1; în editor 0.
 */
export function buildYoutubeEmbedUrl(url, { start = null, end = null, autoplay = false } = {}) {
  const videoId = getYoutubeId(url);
  if (!videoId) return '';
  const params = new URLSearchParams({ rel: '0', modestbranding: '1', playsinline: '1', autoplay: autoplay ? '1' : '0' });
  const startSeconds = start ?? getYoutubeStartFromUrl(url);
  if (Number.isFinite(Number(startSeconds)) && startSeconds !== null) params.set('start', String(Math.max(0, Math.floor(startSeconds))));
  if (Number.isFinite(Number(end)) && end !== null && Number(end) > Number(startSeconds || 0)) params.set('end', String(Math.floor(end)));
  return `https://www.youtube-nocookie.com/embed/${videoId}?${params.toString()}`;
}
