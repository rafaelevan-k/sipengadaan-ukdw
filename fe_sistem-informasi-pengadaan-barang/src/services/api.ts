const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL ?? '').replace(/\/$/, '')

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

async function requestJson<T>(path: string, init: RequestInit = {}): Promise<T> {
  let response: Response
  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(init.headers as Record<string, string> | undefined),
  }

  if (init.body && !(init.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json'
  }

  try {
    response = await fetch(`${API_BASE_URL}${path}`, {
      ...init,
      headers,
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

  return (await response.json()) as T
}

export function getJson<T>(path: string): Promise<T> {
  return requestJson<T>(path)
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
