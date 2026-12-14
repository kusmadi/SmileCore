/**
 * Typed client for SmileCore's `/api/v1` envelope.
 *
 * Framework-agnostic (plain fetch), so it works in Svelte components, load functions,
 * or a separate frontend. Same-origin calls send the session cookie and the CSRF header;
 * a Bearer token is used instead when the client targets a separate frontend.
 */

export interface ApiErrorPayload {
  error?: {
    code?: string;
    message?: string;
    details?: Record<string, unknown>;
    request_id?: string;
  };
}

export class ApiClientError extends Error {
  readonly status: number;
  readonly code: string;
  readonly details: Record<string, unknown>;
  readonly requestId?: string;

  constructor(status: number, code: string, message: string, details: Record<string, unknown> = {}, requestId?: string) {
    super(message);
    this.name = 'ApiClientError';
    this.status = status;
    this.code = code;
    this.details = details;
    this.requestId = requestId;
  }
}

export type ApiQueryValue = string | number | boolean | null | undefined | Array<string | number>;

export interface ApiRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  query?: Record<string, ApiQueryValue>;
  body?: unknown;
  headers?: Record<string, string>;
  signal?: AbortSignal;
  credentials?: RequestCredentials;
}

export interface ApiClientOptions {
  baseUrl?: string;
  fetch?: typeof fetch;
  /** Returns the CSRF token for state-changing requests. */
  csrf?: () => string | null | undefined;
  /**
   * Bearer token for a separate frontend. A function is called per request, so a rotated
   * token is picked up without recreating the client. When set, cookies are omitted by
   * default and CSRF is not sent.
   */
  token?: string | (() => string | null | undefined);
  timeoutMs?: number;
  headers?: Record<string, string>;
  credentials?: RequestCredentials;
}

export interface ApiClient {
  request<T>(path: string, options?: ApiRequestOptions): Promise<T>;
  get<T>(path: string, options?: Omit<ApiRequestOptions, 'method' | 'body'>): Promise<T>;
  post<T>(path: string, body?: unknown, options?: Omit<ApiRequestOptions, 'method' | 'body'>): Promise<T>;
  put<T>(path: string, body?: unknown, options?: Omit<ApiRequestOptions, 'method' | 'body'>): Promise<T>;
  patch<T>(path: string, body?: unknown, options?: Omit<ApiRequestOptions, 'method' | 'body'>): Promise<T>;
  delete<T>(path: string, options?: Omit<ApiRequestOptions, 'method' | 'body'>): Promise<T>;
  url(path: string, query?: Record<string, ApiQueryValue>): string;
}

export function createApiClient(options: ApiClientOptions = {}): ApiClient {
  const baseUrl = (options.baseUrl ?? '/api/v1').replace(/\/+$/, '');
  const fetchImpl = options.fetch ?? globalThis.fetch.bind(globalThis);
  const defaultHeaders = options.headers ?? {};
  const tokenSource = options.token;
  const credentials = options.credentials ?? (tokenSource === undefined ? 'same-origin' : 'omit');
  const timeoutMs = options.timeoutMs ?? 15_000;

  function url(path: string, query?: Record<string, ApiQueryValue>): string {
    const target = path.startsWith('http://') || path.startsWith('https://')
      ? path
      : `${baseUrl}${path.startsWith('/') ? path : `/${path}`}`;

    if (!query) {
      return target;
    }

    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(query)) {
      if (value === null || value === undefined || value === '') {
        continue;
      }

      params.set(key, Array.isArray(value) ? value.join(',') : String(value));
    }

    const queryString = params.toString();

    if (queryString === '') {
      return target;
    }

    return `${target}${target.includes('?') ? '&' : '?'}${queryString}`;
  }

  async function request<T>(path: string, requestOptions: ApiRequestOptions = {}): Promise<T> {
    const method = requestOptions.method ?? 'GET';
    const headers = new Headers({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' });

    for (const [name, value] of Object.entries({ ...defaultHeaders, ...(requestOptions.headers ?? {}) })) {
      headers.set(name, value);
    }

    const bearer = typeof tokenSource === 'function' ? tokenSource() : tokenSource;

    if (bearer) {
      headers.set('Authorization', `Bearer ${bearer}`);
    } else if (method !== 'GET') {
      const token = options.csrf?.();

      if (token) {
        headers.set('X-CSRF-TOKEN', token);
      }
    }

    const init: RequestInit = {
      method,
      headers,
      credentials: requestOptions.credentials ?? credentials,
    };

    if (requestOptions.body !== undefined) {
      headers.set('Content-Type', 'application/json');
      init.body = JSON.stringify(requestOptions.body);
    }

    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), timeoutMs);
    const external = requestOptions.signal;

    if (external) {
      if (external.aborted) {
        controller.abort();
      } else {
        external.addEventListener('abort', () => controller.abort(), { once: true });
      }
    }

    init.signal = controller.signal;

    try {
      const response = await fetchImpl(url(path, requestOptions.query), init);

      if (response.status === 204) {
        return undefined as T;
      }

      const text = await response.text();
      let payload: unknown = null;

      if (text !== '') {
        try {
          payload = JSON.parse(text) as unknown;
        } catch {
          payload = null;
        }
      }

      if (!response.ok) {
        throw toError(response.status, payload);
      }

      return payload as T;
    } catch (error) {
      if (error instanceof ApiClientError) {
        throw error;
      }

      if (error instanceof DOMException && error.name === 'AbortError') {
        throw new ApiClientError(0, 'aborted', 'Permintaan dibatalkan atau melebihi batas waktu.');
      }

      throw new ApiClientError(0, 'network_error', error instanceof Error ? error.message : 'Permintaan gagal.');
    } finally {
      clearTimeout(timeout);
    }
  }

  return {
    request,
    url,
    get: <T>(path: string, requestOptions?: Omit<ApiRequestOptions, 'method' | 'body'>) =>
      request<T>(path, { ...requestOptions, method: 'GET' }),
    post: <T>(path: string, body?: unknown, requestOptions?: Omit<ApiRequestOptions, 'method' | 'body'>) =>
      request<T>(path, { ...requestOptions, method: 'POST', body }),
    put: <T>(path: string, body?: unknown, requestOptions?: Omit<ApiRequestOptions, 'method' | 'body'>) =>
      request<T>(path, { ...requestOptions, method: 'PUT', body }),
    patch: <T>(path: string, body?: unknown, requestOptions?: Omit<ApiRequestOptions, 'method' | 'body'>) =>
      request<T>(path, { ...requestOptions, method: 'PATCH', body }),
    delete: <T>(path: string, requestOptions?: Omit<ApiRequestOptions, 'method' | 'body'>) =>
      request<T>(path, { ...requestOptions, method: 'DELETE' }),
  };
}

function toError(status: number, payload: unknown): ApiClientError {
  const body = payload as ApiErrorPayload | null;
  const error = body?.error;
  const message = typeof error?.message === 'string' && error.message !== ''
    ? error.message
    : `Permintaan gagal (HTTP ${status}).`;

  return new ApiClientError(
    status,
    typeof error?.code === 'string' ? error.code : 'http_error',
    message,
    error?.details ?? {},
    error?.request_id,
  );
}
