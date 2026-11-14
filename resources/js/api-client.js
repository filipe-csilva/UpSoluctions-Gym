const API_BASE_URL = '/api/v1'
const TOKEN_KEY = 'gymcontrol.jwt'

function readToken() {
  try {
    return window.localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

function writeToken(token) {
  try {
    if (token) {
      window.localStorage.setItem(TOKEN_KEY, token)
    } else {
      window.localStorage.removeItem(TOKEN_KEY)
    }
  } catch {
    // Storage can be unavailable in private browsing contexts.
  }
}

async function request(path, options = {}) {
  const headers = new Headers(options.headers || {})
  headers.set('Accept', 'application/json')

  const token = readToken()
  if (token) {
    headers.set('Authorization', `Bearer ${token}`)
  }

  if (options.body && !(options.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json')
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers,
  })

  if (response.status === 401) {
    writeToken(null)
    window.dispatchEvent(new CustomEvent('gymcontrol:api-unauthorized'))
  }

  const contentType = response.headers.get('content-type') || ''
  const payload = contentType.includes('application/json')
    ? await response.json()
    : await response.text()

  if (!response.ok) {
    const message = typeof payload === 'object' && payload?.message
      ? payload.message
      : 'Não foi possível concluir a solicitação.'
    const error = new Error(message)
    error.status = response.status
    error.payload = payload
    throw error
  }

  return payload
}

async function login(credentials) {
  const payload = await request('/auth/login', {
    method: 'POST',
    body: JSON.stringify(credentials),
  })

  writeToken(payload.token)
  return payload
}

function logout() {
  writeToken(null)
}

if (window.gymControlSessionToken) {
  writeToken(window.gymControlSessionToken)
}

const api = {
  request,
  login,
  logout,
  setToken: writeToken,
  get token() {
    return readToken()
  },
}

window.GymControlApi = api

window.addEventListener('gymcontrol:api-unauthorized', () => {
  if (window.location.pathname !== '/login') {
    window.location.assign('/login')
  }
})

export default api
