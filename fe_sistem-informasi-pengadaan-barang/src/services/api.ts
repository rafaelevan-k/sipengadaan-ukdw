const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL ?? '').replace(/\/$/, '')
const CSRF_COOKIE_PATH = '/api/v1/auth/csrf-cookie'

let csrfToken: string | null = null
let csrfRequest: Promise<void> | null = null

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly errors: Record<string, string[]> = {},
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

export interface DownloadedFile {
  blob: Blob
  filename: string | null
}

async function ensureCsrfToken(): Promise<void> {
  if (csrfToken) {
    return
  }

  if (!csrfRequest) {
    csrfRequest = (async () => {
      let response: Response

      try {
        response = await fetch(`${API_BASE_URL}${CSRF_COOKIE_PATH}`, {
          headers: { Accept: 'application/json' },
          credentials: 'include',
        })
      } catch {
        throw new ApiError('Backend tidak dapat dihubungi. Pastikan server Laravel sedang berjalan.', 0)
      }

      if (!response.ok) {
        throw new ApiError('Token keamanan tidak dapat dibuat.', response.status)
      }

      const body = (await response.json()) as { csrf_token?: string }
      csrfToken = body.csrf_token || null

      if (!csrfToken) {
        throw new ApiError('Token keamanan tidak tersedia dari backend.', 500)
      }
    })().finally(() => {
      csrfRequest = null
    })
  }

  await csrfRequest
}

async function requestJson<T>(path: string, init: RequestInit = {}, retryOnCsrfFailure = true): Promise<T> {
  let response: Response
  const method = (init.method ?? 'GET').toUpperCase()
  const headers = new Headers(init.headers)
  headers.set('Accept', 'application/json')

  if (init.body && !(init.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json')
  }

  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    await ensureCsrfToken()
    headers.set('X-CSRF-TOKEN', csrfToken ?? '')
  }

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      ...init,
      headers,
      credentials: 'include',
    })
  } catch {
    throw new ApiError('Backend tidak dapat dihubungi. Pastikan server Laravel sedang berjalan.', 0)
  }

  if (response.status === 419 && retryOnCsrfFailure && !['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    csrfToken = null
    await ensureCsrfToken()
    return requestJson<T>(path, init, false)
  }

  if (!response.ok) {
    let message = `Permintaan gagal dengan status ${response.status}.`
    let errors: Record<string, string[]> = {}

    try {
      const body = (await response.json()) as {
        message?: string
        errors?: Record<string, string[]>
      }
      message = body.message || message
      errors = body.errors || {}
    } catch {
      // Respons error non-JSON tetap menggunakan pesan status di atas.
    }

    throw new ApiError(message, response.status, errors)
  }

  return (await response.json()) as T
}

export function getJson<T>(path: string): Promise<T> {
  // Procurement data changes as soon as a requester resubmits a revision.
  // Never reuse an HTTP cache entry for authenticated API reads, otherwise a
  // newly opened detail modal can still show the pre-revision request.
  return requestJson<T>(path, { cache: 'no-store' })
}

export async function getFile(path: string): Promise<DownloadedFile> {
  let response: Response

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      headers: { Accept: 'text/csv, application/octet-stream' },
      credentials: 'include',
      cache: 'no-store',
    })
  } catch {
    throw new ApiError('Backend tidak dapat dihubungi. Pastikan server Laravel sedang berjalan.', 0)
  }

  if (!response.ok) {
    let message = `Permintaan gagal dengan status ${response.status}.`
    let errors: Record<string, string[]> = {}

    try {
      const body = (await response.json()) as {
        message?: string
        errors?: Record<string, string[]>
      }
      message = body.message || message
      errors = body.errors || {}
    } catch {
      // Respons error non-JSON tetap menggunakan pesan status di atas.
    }

    throw new ApiError(message, response.status, errors)
  }

  const contentDisposition = response.headers.get('content-disposition')
  const filenameMatch = contentDisposition?.match(/filename="?([^";]+)"?/i)

  return {
    blob: await response.blob(),
    filename: filenameMatch?.[1] ?? null,
  }
}

export function postJson<T>(path: string, payload: unknown): Promise<T> {
  return requestJson<T>(path, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function postFormData<T>(path: string, payload: FormData): Promise<T> {
  return requestJson<T>(path, {
    method: 'POST',
    body: payload,
  })
}

export function putJson<T>(path: string, payload: unknown): Promise<T> {
  return requestJson<T>(path, {
    method: 'PUT',
    body: JSON.stringify(payload),
  })
}

export function patchJson<T>(path: string, payload: unknown = {}): Promise<T> {
  return requestJson<T>(path, {
    method: 'PATCH',
    body: JSON.stringify(payload),
  })
}

export function putFormData<T>(path: string, payload: FormData): Promise<T> {
  payload.set('_method', 'PUT')

  return requestJson<T>(path, {
    method: 'POST',
    body: payload,
  })
}

export function deleteJson<T>(path: string): Promise<T> {
  return requestJson<T>(path, { method: 'DELETE' })
}
