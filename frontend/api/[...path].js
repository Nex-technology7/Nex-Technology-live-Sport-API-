// Vercel reverse proxy: forwards /api/* to the Render PHP backend.
// The backend origin lives ONLY in the server-side API_BACKEND_URL env var
// and is never exposed in frontend code, docs, or responses.
export default async function handler(req, res) {
  const backend = process.env.API_BACKEND_URL
  if (!backend) {
    res.status(503).json({ success: false, error: { code: 'BACKEND_NOT_CONFIGURED', message: 'API_BACKEND_URL is not set on Vercel.' } })
    return
  }
  const path = Array.isArray(req.query.path) ? req.query.path.join('/') : req.query.path ?? ''
  const qs = new URLSearchParams()
  for (const [k, v] of Object.entries(req.query)) {
    if (k === 'path') continue
    if (Array.isArray(v)) v.forEach(x => qs.append(k, x))
    else if (v !== undefined) qs.append(k, v)
  }
  const url = `${backend.replace(/\/$/, '')}/api/${path}${qs.toString() ? `?${qs}` : ''}`
  const headers = {}
  for (const h of ['content-type', 'x-csrf-token', 'cookie']) {
    if (req.headers[h]) headers[h] = req.headers[h]
  }
  headers['x-forwarded-proto'] = 'https'
  const init = { method: req.method, headers }
  if (!['GET', 'HEAD'].includes(req.method) && req.body !== undefined) {
    init.body = typeof req.body === 'string' ? req.body : JSON.stringify(req.body)
  }
  try {
    const upstream = await fetch(url, init)
    const body = await upstream.text()
    const setCookie = upstream.headers.get('set-cookie')
    if (setCookie) res.setHeader('set-cookie', setCookie)
    res.status(upstream.status)
    res.setHeader('content-type', upstream.headers.get('content-type') ?? 'application/json')
    res.send(body)
  } catch (e) {
    res.status(502).json({ success: false, error: { code: 'BACKEND_UNREACHABLE', message: 'The API backend could not be reached.' } })
  }
}
