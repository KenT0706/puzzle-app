import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../api.js';
import { colorFor } from '../utils/brandColor.js';

const ago = (iso) => {
  if (!iso) return '—';
  const s = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000));
  if (s < 10) return 'just now';
  if (s < 60) return `${s}s ago`;
  if (s < 3600) return `${Math.floor(s / 60)}m ago`;
  if (s < 86400) return `${Math.floor(s / 3600)}h ago`;
  return `${Math.floor(s / 86400)}d ago`;
};

const RANGES = [
  { hours: 12, label: 'Last 12 hours' },
  { hours: 24, label: 'Last 24 hours' },
  { hours: 72, label: 'Last 3 days' },
  { hours: 168, label: 'Last 7 days' },
];

// Host-only live view: who has joined, how far they are, whether they're still active.
// Also where finished or abandoned games can be deleted.
export default function Dashboard() {
  const [params, setParams] = useSearchParams();
  const puzzleId = params.get('puzzle') || '';
  const hours = Number(params.get('hours')) || 12;
  const rangeLabel = (RANGES.find((r) => r.hours === hours) || RANGES[0]).label.toLowerCase();

  const [puzzles, setPuzzles] = useState([]);
  const [data, setData] = useState(null);
  const [error, setError] = useState(null);
  const [tick, setTick] = useState(0); // bump to force a reload

  const setFilter = (next) => {
    const merged = { puzzle: puzzleId, hours: String(hours), ...next };
    const clean = {};
    if (merged.puzzle) clean.puzzle = merged.puzzle;
    if (String(merged.hours) !== '12') clean.hours = String(merged.hours);
    setParams(clean);
  };

  useEffect(() => {
    api.get('/puzzles').then((r) => setPuzzles(r.data)).catch(() => {});
  }, []);

  useEffect(() => {
    let alive = true;
    const load = () =>
      api
        .get('/dashboard', { params: { hours, ...(puzzleId ? { puzzle_id: puzzleId } : {}) } })
        .then((r) => {
          if (alive) {
            setData(r.data);
            setError(null);
          }
        })
        .catch(() => alive && setError('Could not load the dashboard.'));
    load();
    const t = setInterval(load, 3000);
    return () => {
      alive = false;
      clearInterval(t);
    };
  }, [puzzleId, hours, tick]);

  const deleteSession = async (s) => {
    const who = s.participants.map((p) => p.name).join(', ') || 'this game';
    if (!window.confirm(`Delete this game (${who}, ${s.score} pts)? Anyone still playing it will lose their progress. This can't be undone.`)) {
      return;
    }
    try {
      await api.delete(`/sessions/${s.id}`);
      setData((d) => ({ ...d, sessions: d.sessions.filter((x) => x.id !== s.id) }));
    } catch {
      setError('Could not delete that game.');
    }
  };

  const deleteAllForPuzzle = async () => {
    const title = puzzles.find((p) => String(p.id) === String(puzzleId))?.title || 'this puzzle';
    if (!window.confirm(`Delete EVERY game ever played on "${title}", including ones older than the range shown here? This can't be undone.`)) {
      return;
    }
    try {
      await api.delete(`/puzzles/${puzzleId}/sessions`);
      setTick((t) => t + 1);
    } catch {
      setError('Could not delete the games.');
    }
  };

  return (
    <div className="dashboard">
      <div className="dash-head">
        <h1>Live dashboard</h1>
        <div className="dash-filters">
          <select value={puzzleId} onChange={(e) => setFilter({ puzzle: e.target.value })}>
            <option value="">All puzzles</option>
            {puzzles.map((p) => (
              <option key={p.id} value={p.id}>{p.title}</option>
            ))}
          </select>
          <select value={hours} onChange={(e) => setFilter({ hours: e.target.value })}>
            {RANGES.map((r) => (
              <option key={r.hours} value={r.hours}>{r.label}</option>
            ))}
          </select>
        </div>
      </div>

      {error && <p className="error">{error}</p>}
      {!data ? (
        <p>Loading…</p>
      ) : (
        <>
          <div className="dash-stats">
            <div className="stat"><strong>{data.online_now}</strong><span>online now</span></div>
            <div className="stat"><strong>{data.sessions.length}</strong><span>games ({rangeLabel})</span></div>
            <div className="stat">
              <strong>{data.sessions.filter((s) => s.status === 'completed').length}</strong>
              <span>completed</span>
            </div>
          </div>

          {puzzleId && (
            <div className="dash-actions">
              <button className="btn-pill red" onClick={deleteAllForPuzzle}>
                🗑 Delete all games for this puzzle
              </button>
            </div>
          )}

          {data.sessions.length === 0 && (
            <div className="empty-state">
              <p>No games in this range. Share a puzzle’s QR code to get started, or try a longer range.</p>
            </div>
          )}

          <div className="dash-sessions">
            {data.sessions.map((s) => {
              const pct = s.total ? Math.round((s.filled / s.total) * 100) : 0;
              return (
                <div key={s.id} className="dash-card">
                  <div className="dash-card-top">
                    <div>
                      <h3>{s.puzzle_title}</h3>
                      <span className={`badge ${s.mode}`}>
                        {s.mode === 'group' ? `Group · PIN ${s.join_code}` : 'Solo'}
                      </span>
                    </div>
                    <div className="status-col">
                      <span className={`status ${s.status}`}>
                        {s.status === 'completed' ? '✅ Completed' : 'In progress'}
                      </span>
                      <button className="dash-delete" onClick={() => deleteSession(s)}>🗑 Delete</button>
                    </div>
                  </div>
                  <div className="progress"><div className="progress-bar" style={{ width: `${pct}%` }} /></div>
                  <p className="dash-meta">
                    ⭐ {s.score} pts · {s.filled}/{s.total} cells filled ({pct}%) · last activity {ago(s.updated_at)}
                  </p>
                  <div className="participant-chips">
                    {s.participants.map((p) => {
                      const c = colorFor(p.name);
                      return (
                        <span key={p.id} className={`participant-chip ${p.active ? '' : 'idle'}`}>
                          <span className="avatar-dot" style={{ background: c.bg, color: c.on }}>
                            {p.name.slice(0, 1).toUpperCase()}
                          </span>
                          {p.name}
                          <span className={`dot ${p.active ? 'on' : ''}`} />
                        </span>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        </>
      )}
    </div>
  );
}
