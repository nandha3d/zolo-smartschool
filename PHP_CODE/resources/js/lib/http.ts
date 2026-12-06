export interface HttpErrorPayload {
  status: number;
  code: string;
  message: string;
  errors?: Record<string, string[]>;
  correlationId: string;
}

export class ZoloHttpError extends Error {
  public readonly status: number;
  public readonly code: string;
  public readonly errors?: Record<string, string[]>;
  public readonly correlationId: string;

  constructor(payload: HttpErrorPayload) {
    super(payload.message);
    this.name = 'ZoloHttpError';
    this.status = payload.status;
    this.code = payload.code;
    this.errors = payload.errors;
    this.correlationId = payload.correlationId;
  }
}

export interface RequestOptions extends Omit<RequestInit, 'body'> {
  body?: unknown;
  idempotencyKey?: string;
  timeoutMs?: number;
}

function getCsrfToken(): string {
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta?.getAttribute('content') ?? '';
}

export async function zoloRequest<T = unknown>(url: string, options: RequestOptions = {}): Promise<T> {
  const { body, idempotencyKey, timeoutMs = 15000, headers = {}, ...rest } = options;
  const correlationId = typeof crypto !== 'undefined' && crypto.randomUUID
    ? crypto.randomUUID()
    : `${Date.now()}-${Math.random().toString(16).slice(2)}`;

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);

  const mergedHeaders: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': getCsrfToken(),
    'X-Correlation-ID': correlationId,
    ...(headers as Record<string, string>),
  };

  if (idempotencyKey) {
    mergedHeaders['X-Idempotency-Key'] = idempotencyKey;
  }

  let serializedBody: BodyInit | undefined;
  if (body instanceof FormData) {
    serializedBody = body;
  } else if (body !== undefined) {
    mergedHeaders['Content-Type'] = 'application/json';
    serializedBody = JSON.stringify(body);
  }

  try {
    const response = await fetch(url, {
      ...rest,
      credentials: 'same-origin',
      headers: mergedHeaders,
      body: serializedBody,
      signal: controller.signal,
    });

    const contentType = response.headers.get('content-type') || '';
    const isJson = contentType.includes('application/json');
    const data = isJson ? await response.json().catch(() => null) : null;

    if (!response.ok) {
      let code = 'HTTP_ERROR';
      if (response.status === 401 || response.status === 419) code = 'AUTH_EXPIRED';
      else if (response.status === 403) code = 'FORBIDDEN';
      else if (response.status === 409) code = 'CONFLICT';
      else if (response.status === 422) code = 'VALIDATION_ERROR';
      else if (response.status === 429) code = 'RATE_LIMITED';
      else if (response.status >= 500) code = 'SERVER_ERROR';

      const firstFieldError = data?.errors
        ? Object.values(data.errors as Record<string, string[]>)[0]?.[0]
        : undefined;

      throw new ZoloHttpError({
        status: response.status,
        code,
        message: firstFieldError || data?.message || `Request failed (${response.status})`,
        errors: data?.errors,
        correlationId,
      });
    }

    return data as T;
  } catch (err) {
    if (err instanceof ZoloHttpError) throw err;
    if ((err as Error)?.name === 'AbortError') {
      throw new ZoloHttpError({
        status: 408,
        code: 'TIMEOUT',
        message: 'Request timed out. Please retry.',
        correlationId,
      });
    }
    throw new ZoloHttpError({
      status: 0,
      code: 'NETWORK_ERROR',
      message: 'Network error. Please check your connection.',
      correlationId,
    });
  } finally {
    clearTimeout(timer);
  }
}
