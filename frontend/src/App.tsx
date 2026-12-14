import { createContext, useContext, useEffect, useMemo, useState } from 'react'
import { Link, NavLink, Navigate, Route, Routes, useNavigate, useParams } from 'react-router-dom'
import { api, apiTimed, type EndpointInfo, type Match, type ProviderInfo, type SportInfo, type UserInfo } from './api'

const AuthCtx = createContext<{ user: UserInfo | null; loading: boolean; refresh: () => Promise<void> }>({ user: null, loading: true, refresh: async () => {} })
const useAuth = () => useContext(AuthCtx)

function useTheme() {
  const [theme, setTheme] = useState(() => localStorage.getItem('nex-theme') ?? 'dark')
  useEffect(() => {
    document.documentElement.dataset.theme = theme
    localStorage.setItem('nex-theme', theme)
  }, [theme])
  return { theme, toggle: () => setTheme(t => (t === 'dark' ? 'light' : 'dark')) }
}

function StatusPill({ status }: { status: string }) {
  const cls = ['LIVE', 'HALFTIME', 'IN_PROGRESS'].includes(status) ? 'live' : status === 'FINISHED' ? 'finished' : 'scheduled'
  return <span className={`pill ${cls}`}>{status}</span>
}

function MatchCard({ m }: { m: Match }) {
  const when = m.start_time ? new Date(m.start_time).toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : ''
  return (
    <div className="match">
      <div className="teams">
        <div className="t">{m.home_team?.badge && <img className="badge" src={m.home_team.badge} alt="" onError={e => { e.currentTarget.style.display = 'none' }} />}{m.home_team?.name ?? 'TBD'}</div>
        <div className="t">{m.away_team?.badge && <img className="badge" src={m.away_team.badge} alt="" onError={e => { e.currentTarget.style.display = 'none' }} />}{m.away_team?.name ?? 'TBD'}</div>
        <div className="meta">{m.competition?.name ?? ''} {when && `· ${when}`} {m.venue && `· ${m.venue}`}</div>
      </div>
      <div>
        <div className="score">{m.home_score ?? '–'} : {m.away_score ?? '–'}</div>
        <div style={{ textAlign: 'center' }}><StatusPill status={m.status} /></div>
      </div>
    </div>
  )
}

function useFetch<T>(path: string | null) {
  const [data, setData] = useState<T | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(true)
  useEffect(() => {
    if (!path) { setLoading(false); return }
    let alive = true
    setLoading(true); setError(null)
    api<T>(path).then(r => {
      if (!alive) return
      if (r.success) setData(r.data ?? null)
      else setError(r.error?.message ?? 'Request failed')
      setLoading(false)
    }).catch(e => { if (alive) { setError(String(e)); setLoading(false) } })
    return () => { alive = false }
  }, [path])
  return { data, error, loading }
}

function Home() {
  const live = useFetch<Match[]>('/universal/live')
  const sports = useFetch<SportInfo[]>('/sports')
  const providers = useFetch<ProviderInfo[]>('/providers')
  const fixtures = useFetch<Match[]>('/football/fixtures?limit=6')
  return (
    <div className="wrap">
      <section className="hero">
        <div className="eyebrow">Nex Technology · Free &amp; Open</div>
        <h1>One API for <span>every sport.</span></h1>
        <p>NEX SPORTS API unifies real data from TheSportsDB, OpenF1, Jolpica F1, the NHL and MLB into one clean REST API. No API keys. No subscriptions. No fake scores — ever.</p>
        <div className="row" style={{ marginTop: 18 }}>
          <Link className="btn" to="/docs">Read the docs</Link>
          <Link className="btn ghost" to="/playground">Try the playground</Link>
          <Link className="btn ghost" to="/register">Create free account</Link>
        </div>
        <pre style={{ marginTop: 22 }}>{`GET https://nex-sports-api.vercel.app/api/football/live\n\n{\n  "success": true,\n  "data": [ { "home_team": {"name": "Arsenal"}, "home_score": 2, "status": "LIVE", ... } ],\n  "meta": { "sport": "football", "last_updated": "2026-12-14T..." }\n}`}</pre>
      </section>
      <h2 className="section-title">Live now <small>real provider data</small></h2>
      {live.loading && <p>Loading live matches…</p>}
      {live.error && <div className="error">{live.error}</div>}
      {live.data && live.data.length === 0 && <div className="empty">No matches are live right now according to the configured providers. Check today's fixtures below.</div>}
      <div className="grid c2">{live.data?.slice(0, 8).map(m => <MatchCard key={m.id} m={m} />)}</div>
      <h2 className="section-title">Today's football</h2>
      {fixtures.data && fixtures.data.length === 0 && <div className="empty">No football fixtures returned for today yet.</div>}
      <div className="grid c2">{fixtures.data?.map(m => <MatchCard key={m.id} m={m} />)}</div>
      <h2 className="section-title">Supported sports</h2>
      <div className="grid c4">
        {sports.data?.map(s => (
          <Link key={s.slug} to={`/sports/${s.slug}`} className="card" style={{ color: 'inherit' }}>
            <h3>{s.name}</h3><p>{s.active ? 'Active' : 'Registered'} · {s.providers.join(', ') || 'no provider yet'}</p>
            <p style={{ marginTop: 6 }}>{s.capabilities.slice(0, 4).join(' · ')}</p>
          </Link>
        ))}
      </div>
      <h2 className="section-title">Data providers</h2>
      <div className="grid c3">
        {providers.data?.map(p => (
          <Link key={p.id} to={`/providers/${p.id}`} className="card" style={{ color: 'inherit' }}>
            <h3>{p.name} <span className={`pill ${p.status === 'active' ? 'on' : 'off'}`}>{p.status}</span></h3>
            <p>{p.capabilities.join(' · ')}</p><p style={{ marginTop: 6 }}>Live data: {p.live_data}</p>
          </Link>
        ))}
      </div>
    </div>
  )
}

function SportsList() {
  const { data } = useFetch<SportInfo[]>('/sports')
  return (
    <div className="wrap"><h1>Sports</h1>
      <p style={{ color: 'var(--muted)' }}>A sport is marked active only when a real provider supplies its data.</p>
      <div className="grid c3">{data?.map(s => (
        <Link key={s.slug} to={`/sports/${s.slug}`} className="card" style={{ color: 'inherit' }}>
          <h3>{s.name}</h3><p>Providers: {s.providers.join(', ') || 'none yet'}</p><p>{s.capabilities.join(' · ')}</p>
        </Link>))}</div>
    </div>
  )
}

function SportPage() {
  const { sport = 'football' } = useParams()
  const [tab, setTab] = useState<'live' | 'fixtures' | 'results' | 'standings' | 'teams'>('fixtures')
  const [date, setDate] = useState(() => new Date().toISOString().slice(0, 10))
  const [league, setLeague] = useState(sport === 'football' ? '4328' : '')
  const [search, setSearch] = useState('')
  const path = useMemo(() => {
    if (tab === 'standings') return `/${sport}/standings${league ? `?league=${league}` : ''}`
    if (tab === 'teams') return search ? `/${sport}/teams?search=${encodeURIComponent(search)}` : league ? `/${sport}/teams?league=${league}` : null
    if (tab === 'live') return `/${sport}/live`
    return `/${sport}/${tab}?date=${date}&limit=50`
  }, [sport, tab, date, league, search])
  const { data, error, loading } = useFetch<unknown[]>(path)
  return (
    <div className="wrap">
      <div className="eyebrow">{sport}</div>
      <h1 style={{ textTransform: 'capitalize' }}>{sport.replaceAll('-', ' ')}</h1>
      {sport === 'formula-1' ? <F1Panel /> : (
        <>
          <div className="tabs">{(['live', 'fixtures', 'results', 'standings', 'teams'] as const).map(t => <button key={t} className={`tab ${tab === t ? 'active' : ''}`} onClick={() => setTab(t)}>{t}</button>)}</div>
          <div className="row">
            {(tab === 'fixtures' || tab === 'results') && <input type="date" value={date} onChange={e => setDate(e.target.value)} style={{ width: 180 }} />}
            {(tab === 'standings' || tab === 'teams') && <input placeholder="League id (e.g. 4328)" value={league} onChange={e => setLeague(e.target.value)} style={{ width: 200 }} />}
            {tab === 'teams' && <input placeholder="Search teams…" value={search} onChange={e => setSearch(e.target.value)} style={{ width: 220 }} />}
          </div>
          {loading && <p>Loading…</p>}{error && <div className="error">{error}</div>}
          {tab === 'standings' && data && (
            <div className="card"><table><thead><tr><th>#</th><th>Team</th><th>P</th><th>W</th><th>D</th><th>L</th><th>GF</th><th>GA</th><th>Pts</th><th>Form</th></tr></thead>
              <tbody>{(data as Record<string, unknown>[]).map((r, i) => <tr key={i}><td>{String(r.rank ?? i + 1)}</td><td>{String((r.team as { name?: string })?.name ?? r.team ?? '')}</td><td>{String(r.played ?? '')}</td><td>{String(r.won ?? '')}</td><td>{String(r.drawn ?? '')}</td><td>{String(r.lost ?? '')}</td><td>{String(r.goals_for ?? '')}</td><td>{String(r.goals_against ?? '')}</td><td><b>{String(r.points ?? '')}</b></td><td>{String(r.form ?? '')}</td></tr>)}</tbody></table></div>
          )}
          {tab === 'teams' && data && <div className="grid c3">{(data as Record<string, unknown>[]).map((t, i) => <div className="card" key={i}><h3>{String(t.name ?? '')}</h3><p>{String(t.league ?? '')}{t.country ? ` · ${String(t.country)}` : ''}</p>{t.badge ? <img src={String(t.badge)} alt="" width={54} onError={e => { e.currentTarget.style.display = 'none' }} /> : null}</div>)}</div>}
          {['live', 'fixtures', 'results'].includes(tab) && data && (
            data.length === 0 ? <div className="empty">Nothing here for this selection — the providers returned no matches.</div> :
            <div className="grid c2">{(data as Match[]).map(m => <MatchCard key={m.id} m={m} />)}</div>
          )}
        </>
      )}
    </div>
  )
}

function F1Panel() {
  const [tab, setTab] = useState('races')
  const { data, error, loading } = useFetch<unknown[]>(`/motorsports/formula-1/${tab}`)
  return (
    <>
      <div className="tabs">{['races', 'standings', 'drivers', 'constructors', 'results', 'qualifying', 'circuits', 'sessions'].map(t => <button key={t} className={`tab ${tab === t ? 'active' : ''}`} onClick={() => setTab(t)}>{t}</button>)}</div>
      {loading && <p>Loading…</p>}{error && <div className="error">{error}</div>}
      {tab === 'races' && data && <div className="grid c3">{(data as Record<string, unknown>[]).map((r, i) => <div className="card" key={i}><div className="eyebrow">Round {String(r.round)}</div><h3>{String(r.name)}</h3><p>{String(r.circuit)} · {String(r.locality)}, {String(r.country)}</p><p>{String(r.date)}</p></div>)}</div>}
      {tab !== 'races' && data && <pre>{JSON.stringify(data.slice(0, 30), null, 2)}</pre>}
      <p style={{ color: 'var(--muted)' }}>Historical data: Jolpica F1 + OpenF1 (2023+). Live timing requires paid OpenF1 access and is never faked.</p>
    </>
  )
}

function ProvidersList() {
  const { data } = useFetch<ProviderInfo[]>('/providers')
  return (
    <div className="wrap"><h1>Providers</h1>
      <div className="grid c2">{data?.map(p => (
        <Link key={p.id} to={`/providers/${p.id}`} className="card" style={{ color: 'inherit' }}>
          <h3>{p.name} <span className={`pill ${p.status === 'active' ? 'on' : 'off'}`}>{p.status}</span></h3>
          <p>Sports: {p.sports.join(', ')}</p><p>Capabilities: {p.capabilities.join(' · ')}</p><p style={{ marginTop: 6 }}>{p.limitations}</p>
        </Link>))}</div>
    </div>
  )
}

function ProviderPage() {
  const { id = '' } = useParams()
  const { data } = useFetch<ProviderInfo[]>(`/providers/${id}`)
  const status = useFetch<{ status: string; detail: string; response_ms: number; checked_at: string }[]>(`/providers/${id}/status`)
  const p = data?.[0]
  if (!p) return <div className="wrap"><p>Loading…</p></div>
  return (
    <div className="wrap"><h1>{p.name}</h1>
      <div className="grid c2">
        <div className="card"><h3>Status</h3><p><span className={`pill ${p.status === 'active' ? 'on' : 'off'}`}>{p.status}</span></p>
          {status.data?.[0] && <p style={{ marginTop: 8 }}>Last live check: {status.data[0].status} · {status.data[0].response_ms}ms · {new Date(status.data[0].checked_at).toLocaleString()}</p>}
          <p style={{ marginTop: 8 }}>Live data: {p.live_data}</p>
          <p style={{ marginTop: 8 }}><a href={p.documentation} target="_blank" rel="noreferrer">Official documentation</a></p></div>
        <div className="card"><h3>Sports &amp; capabilities</h3><p>{p.sports.join(', ')}</p><p style={{ marginTop: 8 }}>{p.capabilities.join(' · ')}</p><p style={{ marginTop: 8 }}>{p.limitations}</p></div>
      </div>
    </div>
  )
}

function Docs() {
  const { data } = useFetch<EndpointInfo[]>('/public/endpoints')
  const [q, setQ] = useState(''); const [cat, setCat] = useState('all'); const [result, setResult] = useState('')
  const cats = useMemo(() => ['all', ...Array.from(new Set((data ?? []).map(e => e.category)))], [data])
  const filtered = (data ?? []).filter(e => (cat === 'all' || e.category === cat) && (e.endpoint.includes(q) || e.name.toLowerCase().includes(q.toLowerCase())))
  const tryIt = async (ep: EndpointInfo) => {
    const path = ep.endpoint.replace('/api', '').replace('{id}', 'tsdb:2482282').replace('{sport}', 'football').replace('{provider}', 'thesportsdb')
    const r = await apiTimed(path)
    setResult(`${ep.method} ${r.url}\nHTTP ${r.status} · ${r.ms}ms\n\n${JSON.stringify(r.envelope, null, 2).slice(0, 4000)}`)
  }
  return (
    <div className="wrap">
      <h1>API Documentation</h1>
      <p style={{ color: 'var(--muted)' }}>Generated automatically from discovered endpoint modules. Base URL: <code className="inline">https://nex-sports-api.vercel.app/api</code> · OpenAPI: <a href="/api/openapi.json">JSON</a> · <a href="/api/openapi.yaml">YAML</a>. Public endpoints need no key.</p>
      <div className="row"><input placeholder="Search endpoints…" value={q} onChange={e => setQ(e.target.value)} style={{ maxWidth: 340 }} />
        <select value={cat} onChange={e => setCat(e.target.value)} style={{ maxWidth: 220 }}>{cats.map(c => <option key={c}>{c}</option>)}</select></div>
      <p style={{ color: 'var(--muted)' }}>{filtered.length} endpoints</p>
      <div className="grid">
        {filtered.map(e => (
          <div className="card" key={e.method + e.endpoint}>
            <div className="row"><span className="method">{e.method}</span><span className="endpoint">{e.endpoint}</span>
              {e.auth_required && <span className="pill scheduled">auth</span>}{!e.enabled && <span className="pill off">disabled</span>}
              <span className="spacer" /><button className="btn small ghost" onClick={() => tryIt(e)}>Try it</button>
              <button className="btn small ghost" onClick={() => navigator.clipboard.writeText(`https://nex-sports-api.vercel.app${e.endpoint}`)}>Copy URL</button></div>
            <p style={{ marginTop: 6 }}><b>{e.name}</b> — {e.description}</p>
            {e.parameters && Object.keys(e.parameters).length > 0 && <p style={{ marginTop: 4 }}>Params: {Object.entries(e.parameters).map(([k, v]) => `${k} (${v})`).join(', ')}</p>}
          </div>
        ))}
      </div>
      {result && <><h2 className="section-title">Response</h2><pre>{result}</pre></>}
    </div>
  )
}

function Playground() {
  const { data } = useFetch<EndpointInfo[]>('/public/endpoints')
  const [endpoint, setEndpoint] = useState('/football/fixtures')
  const [params, setParams] = useState('date=2026-12-14&limit=5')
  const [out, setOut] = useState(''); const [meta, setMeta] = useState('')
  const run = async () => {
    const r = await apiTimed(`${endpoint}${params ? `?${params}` : ''}`)
    setMeta(`HTTP ${r.status} · ${r.ms}ms · ${r.url}`); setOut(JSON.stringify(r.envelope, null, 2))
  }
  const fullUrl = `https://nex-sports-api.vercel.app/api${endpoint}${params ? `?${params}` : ''}`
  return (
    <div className="wrap"><h1>API Playground</h1>
      <p style={{ color: 'var(--muted)' }}>Runs real public requests. No API key required.</p>
      <div className="card">
        <label>Endpoint</label>
        <select value={endpoint} onChange={e => setEndpoint(e.target.value)}>
          {(data ?? []).filter(e => e.method === 'GET' && !e.auth_required).map(e => <option key={e.endpoint} value={e.endpoint.replace('/api', '')}>{e.endpoint}</option>)}
        </select>
        <label>Query parameters</label>
        <input value={params} onChange={e => setParams(e.target.value)} placeholder="date=2026-12-14&limit=5" />
        <div className="row" style={{ marginTop: 14 }}>
          <button className="btn" onClick={run}>Execute request</button>
          <button className="btn ghost" onClick={() => navigator.clipboard.writeText(fullUrl)}>Copy URL</button>
          <button className="btn ghost" onClick={() => navigator.clipboard.writeText(`curl "${fullUrl}"`)}>Copy cURL</button>
        </div>
      </div>
      {meta && <div className="notice">{meta}</div>}{out && <pre>{out}</pre>}
    </div>
  )
}

function AuthForm({ mode }: { mode: 'login' | 'register' | 'forgot' }) {
  const [name, setName] = useState(''); const [email, setEmail] = useState(''); const [password, setPassword] = useState(''); const [confirm, setConfirm] = useState('')
  const [error, setError] = useState(''); const [notice, setNotice] = useState('')
  const nav = useNavigate(); const { refresh } = useAuth()
  const submit = async () => {
    setError(''); setNotice('')
    if (mode === 'register' && password !== confirm) { setError('Passwords do not match.'); return }
    const path = mode === 'login' ? '/auth/login' : mode === 'register' ? '/auth/register' : '/auth/forgot-password'
    const body = mode === 'register' ? { name, email, password, password_confirmation: confirm } : mode === 'login' ? { email, password } : { email }
    const r = await api(path, { method: 'POST', body: JSON.stringify(body) })
    if (!r.success) { setError(r.error?.message ?? 'Failed'); return }
    if (mode === 'forgot') { setNotice((r.data as { message: string }[])?.[0]?.message ?? 'Request recorded.'); return }
    await refresh(); nav('/dashboard')
  }
  return (
    <div className="wrap"><div className="card form">
      <h1>{mode === 'login' ? 'Log in' : mode === 'register' ? 'Create account' : 'Forgot password'}</h1>
      <p>{mode === 'forgot' ? 'Nex Sports API sends no email by design. Submit your email and the Super Admin will help you recover access.' : 'No email verification. No API keys. Just your account.'}</p>
      {error && <div className="error">{error}</div>}{notice && <div className="notice">{notice}</div>}
      {mode === 'register' && <><label>Name</label><input value={name} onChange={e => setName(e.target.value)} /></>}
      <label>Email</label><input type="email" value={email} onChange={e => setEmail(e.target.value)} />
      {mode !== 'forgot' && <><label>Password</label><input type="password" value={password} onChange={e => setPassword(e.target.value)} /></>}
      {mode === 'register' && <><label>Confirm password</label><input type="password" value={confirm} onChange={e => setConfirm(e.target.value)} /></>}
      <button className="btn" style={{ width: '100%', marginTop: 18 }} onClick={submit}>{mode === 'login' ? 'Log in' : mode === 'register' ? 'Create account' : 'Request recovery'}</button>
      <p style={{ marginTop: 14, textAlign: 'center' }}>
        {mode === 'login' && <><Link to="/register">Create account</Link> · <Link to="/forgot-password">Forgot password?</Link></>}
        {mode === 'register' && <Link to="/login">Already have an account? Log in</Link>}
      </p>
    </div></div>
  )
}

function Dashboard() {
  const { user, loading } = useAuth()
  const status = useFetch<{ endpoints_registered: number; database_connected: boolean }[]>('/status')
  const sports = useFetch<SportInfo[]>('/sports')
  const live = useFetch<Match[]>('/universal/live')
  const fixtures = useFetch<Match[]>('/football/fixtures?limit=6')
  const results = useFetch<Match[]>('/football/results?limit=6')
  if (loading) return <div className="wrap"><p>Loading…</p></div>
  if (!user) return <Navigate to="/login" />
  return (
    <div className="wrap">
      <h1>Dashboard</h1><p style={{ color: 'var(--muted)' }}>Welcome, {user.name}. Everything below is live platform data — no fake analytics.</p>
      <div className="grid c4">
        <div className="card"><div className="stat">{sports.data?.filter(s => s.active).length ?? '…'}</div><div className="stat-label">Active sports</div></div>
        <div className="card"><div className="stat">{status.data?.[0]?.endpoints_registered ?? '…'}</div><div className="stat-label">API endpoints</div></div>
        <div className="card"><div className="stat">{live.data?.length ?? '…'}</div><div className="stat-label">Live matches</div></div>
        <div className="card"><div className="stat">{status.data?.[0]?.database_connected ? 'Connected' : 'Pending'}</div><div className="stat-label">Supabase database</div></div>
      </div>
      <h2 className="section-title">Live matches</h2>
      {live.data?.length === 0 && <div className="empty">No matches are live right now.</div>}
      <div className="grid c2">{live.data?.slice(0, 6).map(m => <MatchCard key={m.id} m={m} />)}</div>
      <h2 className="section-title">Upcoming fixtures</h2>
      <div className="grid c2">{fixtures.data?.map(m => <MatchCard key={m.id} m={m} />)}</div>
      <h2 className="section-title">Recent results</h2>
      <div className="grid c2">{results.data?.map(m => <MatchCard key={m.id} m={m} />)}</div>
      <div className="row" style={{ marginTop: 22 }}><Link className="btn" to="/playground">Open playground</Link><Link className="btn ghost" to="/docs">API documentation</Link><Link className="btn ghost" to="/dashboard/account">Account settings</Link></div>
    </div>
  )
}

function Account() {
  const { user, loading, refresh } = useAuth()
  const [name, setName] = useState(''); const [current, setCurrent] = useState(''); const [next, setNext] = useState(''); const [msg, setMsg] = useState('')
  useEffect(() => { if (user) setName(user.name) }, [user])
  if (loading) return <div className="wrap"><p>Loading…</p></div>
  if (!user) return <Navigate to="/login" />
  const save = async () => {
    const body: Record<string, string> = { name }
    if (next) { body.current_password = current; body.new_password = next }
    const r = await api('/auth/account', { method: 'PATCH', body: JSON.stringify(body) })
    setMsg(r.success ? 'Saved.' : (r.error?.message ?? 'Failed'))
    if (r.success) await refresh()
  }
  return (
    <div className="wrap"><div className="card form">
      <h1>Account settings</h1><p>{user.email} · {user.role}</p>
      {msg && <div className="notice">{msg}</div>}
      <label>Name</label><input value={name} onChange={e => setName(e.target.value)} />
      <label>Current password (to change password)</label><input type="password" value={current} onChange={e => setCurrent(e.target.value)} />
      <label>New password</label><input type="password" value={next} onChange={e => setNext(e.target.value)} />
      <button className="btn" style={{ width: '100%', marginTop: 16 }} onClick={save}>Save changes</button>
    </div></div>
  )
}

function Admin() {
  const { user, loading } = useAuth()
  const [tab, setTab] = useState('overview')
  const overview = useFetch<Record<string, unknown>[]>('/admin/overview')
  const users = useFetch<Record<string, unknown>[]>('/admin/users')
  const providers = useFetch<(ProviderInfo & { health?: { status: string; response_ms: number } })[]>('/admin/providers')
  const endpoints = useFetch<EndpointInfo[]>('/admin/endpoints')
  const [msg, setMsg] = useState('')
  if (loading) return <div className="wrap"><p>Loading…</p></div>
  if (!user) return <Navigate to="/login" />
  if (user.role !== 'super_admin') return <div className="wrap"><div className="error">Super Admin access required.</div></div>
  const o = overview.data?.[0] ?? {}
  const toggleProvider = async (id: string, enabled: boolean) => {
    const r = await api(`/admin/providers/${id}`, { method: 'PATCH', body: JSON.stringify({ enabled }) })
    setMsg(r.success ? `${id} ${enabled ? 'enabled' : 'disabled'}.` : (r.error?.message ?? 'Failed'))
  }
  const toggleEndpoint = async (endpoint: string, enabled: boolean) => {
    const r = await api('/admin/endpoints/toggle', { method: 'POST', body: JSON.stringify({ endpoint, enabled }) })
    setMsg(r.success ? `${endpoint} ${enabled ? 'enabled' : 'disabled'} (next request).` : (r.error?.message ?? 'Failed'))
  }
  const sync = async (sport: string) => {
    const r = await api('/admin/sync', { method: 'POST', body: JSON.stringify({ sport }) })
    setMsg(r.success ? JSON.stringify(r.data) : (r.error?.message ?? 'Failed'))
  }
  const userAction = async (id: unknown, body: Record<string, string>) => {
    const r = await api(`/admin/users/${id}`, { method: 'PATCH', body: JSON.stringify(body) })
    setMsg(r.success ? 'User updated.' : (r.error?.message ?? 'Failed'))
  }
  return (
    <div className="wrap">
      <h1>Admin dashboard</h1>
      <div className="tabs">{['overview', 'users', 'providers', 'endpoints', 'sync'].map(t => <button key={t} className={`tab ${tab === t ? 'active' : ''}`} onClick={() => setTab(t)}>{t}</button>)}</div>
      {msg && <div className="notice">{msg}</div>}{overview.error && <div className="error">{overview.error}</div>}
      {tab === 'overview' && (
        <div className="grid c4">{['registered_users', 'active_sports', 'competitions', 'teams', 'players', 'stored_matches', 'live_matches', 'enabled_providers', 'active_endpoints'].map(k => (
          <div className="card" key={k}><div className="stat">{String(o[k] ?? '…')}</div><div className="stat-label">{k.replaceAll('_', ' ')}</div></div>))}
        </div>
      )}
      {tab === 'users' && <div className="card"><table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        {users.data?.map(u => <tr key={String(u.id)}><td>{String(u.id)}</td><td>{String(u.name)}</td><td>{String(u.email)}</td><td>{String(u.role)}</td><td>{String(u.status)}</td>
          <td><div className="row"><button className="btn small ghost" onClick={() => userAction(u.id, { status: u.status === 'active' ? 'suspended' : 'active' })}>{u.status === 'active' ? 'Suspend' : 'Restore'}</button>
          <button className="btn small ghost" onClick={() => userAction(u.id, { role: u.role === 'super_admin' ? 'user' : 'super_admin' })}>Toggle admin</button></div></td></tr>)}
      </tbody></table></div>}
      {tab === 'providers' && <div className="grid">{providers.data?.map(p => (
        <div className="card" key={p.id}><div className="row"><h3>{p.name}</h3><span className={`pill ${p.health?.status === 'active' ? 'on' : 'off'}`}>{p.health?.status ?? p.status}</span><span style={{ color: 'var(--muted)' }}>{p.health?.response_ms}ms</span><span className="spacer" />
          <button className="btn small ghost" onClick={() => toggleProvider(p.id, p.status !== 'active')}>{p.status === 'active' ? 'Disable' : 'Enable'}</button></div>
          <p>{p.sports.join(', ')} · {p.capabilities.join(' · ')}</p><p style={{ marginTop: 6 }}>{p.limitations}</p>
          <p style={{ marginTop: 6 }}>Credentials are set via backend environment variables (e.g. API_FOOTBALL_API_KEY), never in the browser.</p></div>))}</div>}
      {tab === 'endpoints' && <div className="card"><p style={{ marginBottom: 10 }}>{endpoints.data?.length ?? 0} discovered endpoints. New PHP modules appear here automatically after deployment.</p>
        <table><thead><tr><th>Method</th><th>Endpoint</th><th>Category</th><th>Enabled</th><th /></tr></thead><tbody>
          {endpoints.data?.slice(0, 120).map(e => <tr key={e.method + e.endpoint}><td className="method">{e.method}</td><td className="endpoint">{e.endpoint}</td><td>{e.category}</td><td>{e.enabled ? 'yes' : 'no'}</td>
            <td><button className="btn small ghost" onClick={() => toggleEndpoint(e.endpoint, !e.enabled)}>{e.enabled ? 'Disable' : 'Enable'}</button></td></tr>)}
        </tbody></table></div>}
      {tab === 'sync' && <div className="card"><h3>Trigger synchronization</h3><p>Fetches real provider data, normalizes it, and persists to Supabase when connected.</p>
        <div className="row" style={{ marginTop: 12 }}>{['football', 'basketball', 'cricket', 'hockey', 'baseball', 'tennis'].map(s => <button key={s} className="btn ghost" onClick={() => sync(s)}>Sync {s}</button>)}</div>
        <pre style={{ marginTop: 14 }}>{JSON.stringify((o.recent_syncs as unknown) ?? [], null, 2)}</pre></div>}
    </div>
  )
}

function Layout() {
  const { user, refresh } = useAuth()
  const { theme, toggle } = useTheme()
  const nav = useNavigate()
  const logout = async () => { await api('/auth/logout', { method: 'POST', body: '{}' }); await refresh(); nav('/') }
  return (
    <>
      <header className="topbar">
        <Link className="logo" to="/"><span className="mark">N</span>NEX <b>SPORTS API</b></Link>
        <nav className="nav">
          <NavLink to="/sports">Sports</NavLink><NavLink to="/providers">Providers</NavLink><NavLink to="/docs">Docs</NavLink><NavLink to="/playground">Playground</NavLink>
          {user && <NavLink to="/dashboard" className="keep">Dashboard</NavLink>}
          {user?.role === 'super_admin' && <NavLink to="/admin" className="keep">Admin</NavLink>}
          <button className="btn small ghost keep" onClick={toggle}>{theme === 'dark' ? '☀ Light' : '● Dark'}</button>
          {user ? <button className="btn small ghost keep" onClick={logout}>Log out</button> : <><NavLink to="/login" className="keep">Log in</NavLink><Link className="btn small keep" to="/register">Register</Link></>}
        </nav>
      </header>
      <Routes>
        <Route path="/" element={<Home />} />
        <Route path="/sports" element={<SportsList />} />
        <Route path="/sports/:sport" element={<SportPage />} />
        <Route path="/providers" element={<ProvidersList />} />
        <Route path="/providers/:id" element={<ProviderPage />} />
        <Route path="/docs" element={<Docs />} />
        <Route path="/playground" element={<Playground />} />
        <Route path="/login" element={<AuthForm mode="login" />} />
        <Route path="/register" element={<AuthForm mode="register" />} />
        <Route path="/forgot-password" element={<AuthForm mode="forgot" />} />
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/dashboard/account" element={<Account />} />
        <Route path="/admin" element={<Admin />} />
        <Route path="*" element={<div className="wrap"><h1>Not found</h1></div>} />
      </Routes>
      <footer className="footer">NEX SPORTS API by Nex Technology · Free &amp; open · Data: TheSportsDB, OpenF1, Jolpica F1, NHL, MLB · <Link to="/docs">API docs</Link></footer>
    </>
  )
}

export default function App() {
  const [user, setUser] = useState<UserInfo | null>(null)
  const [loading, setLoading] = useState(true)
  const refresh = async () => {
    const r = await api<UserInfo[]>('/auth/me')
    setUser(r.success ? (r.data?.[0] ?? null) : null)
    setLoading(false)
  }
  useEffect(() => { refresh() }, [])
  return <AuthCtx.Provider value={{ user, loading, refresh }}><Layout /></AuthCtx.Provider>
}
