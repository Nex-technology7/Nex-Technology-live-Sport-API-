const BASE = import.meta.env.VITE_API_BASE_URL ?? '/api'

export interface Envelope<T = unknown> {
  success: boolean
  data?: T
  meta?: Record<string, unknown>
  error?: { code: string; message: string }
}

let csrfToken: string | null = null

export async function getCsrf(): Promise<string> {
  const r = await api<{ csrf_token: string }[]>('/auth/csrf')
  csrfToken = r.data?.[0]?.csrf_token ?? null
  return csrfToken ?? ''
}

export async function api<T = unknown>(path: string, init: RequestInit = {}): Promise<Envelope<T>> {
  const method = (init.method ?? 'GET').toUpperCase()
  const headers: Record<string, string> = { 'Content-Type': 'application/json' }
  if (method !== 'GET') {
    if (!csrfToken) await getCsrf()
    if (csrfToken) headers['X-CSRF-Token'] = csrfToken
  }
  const res = await fetch(`${BASE}${path}`, { ...init, headers, credentials: 'include' })
  const text = await res.text()
  try {
    return JSON.parse(text) as Envelope<T>
  } catch {
    return { success: false, error: { code: 'BAD_RESPONSE', message: text.slice(0, 200) || `HTTP ${res.status}` } }
  }
}

export async function apiTimed(path: string): Promise<{ envelope: Envelope; status: number; ms: number; url: string }> {
  const url = `${BASE}${path}`
  const started = performance.now()
  const res = await fetch(url, { credentials: 'include' })
  const ms = Math.round(performance.now() - started)
  const envelope = (await res.json().catch(() => ({ success: false, error: { code: 'BAD_RESPONSE', message: 'Non-JSON response' } }))) as Envelope
  return { envelope, status: res.status, ms, url: new URL(url, window.location.origin).href }
}

export interface Match {
  id: string
  sport: string
  competition?: { name?: string; badge?: string }
  home_team?: { name?: string; badge?: string }
  away_team?: { name?: string; badge?: string }
  home_score?: number | null
  away_score?: number | null
  status: string
  status_detail?: string | null
  start_time?: string | null
  venue?: string | null
  source?: string
  last_synced_at?: string
}

export interface SportInfo { slug: string; name: string; active: boolean; providers: string[]; capabilities: string[] }
export interface ProviderInfo { id: string; name: string; status: string; sports: string[]; capabilities: string[]; live_data: string; limitations: string; documentation: string }
export interface EndpointInfo { name: string; description: string; category: string; endpoint: string; method: string; auth_required: boolean; enabled: boolean; availability: string; parameters?: Record<string, string> }
export interface UserInfo { id: number; name: string; email: string; role: string; status: string; csrf_token?: string }
