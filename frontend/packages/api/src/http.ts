import { z } from 'zod';

const errorBody = z.object({
    error: z.object({ code: z.string(), message: z.string(), fields: z.record(z.string(), z.string()) }),
});

/** The server answered with a refusal. */
export class ApiError extends Error {
    constructor(
        readonly status: number,
        readonly code: string,
        message: string,
        readonly fields: Record<string, string> = {},
    ) {
        super(message);
        this.name = 'ApiError';
    }
}

/** There was no answer: no connection, a timeout, or something unreadable instead of our API. */
export class NetworkError extends Error {
    constructor() {
        super('Немає зв’язку з сервером');
        this.name = 'NetworkError';
    }
}

const TIMEOUT_MS = 20_000;

export interface RequestOptions {
    method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
    body?: unknown;
    headers?: Record<string, string>;
}

/** Every answer is checked against a schema at this border, so the rest of the app can trust the types. */
export async function request<T>(url: string, schema: z.ZodType<T>, options: RequestOptions = {}): Promise<T> {
    const isForm = options.body instanceof FormData;
    const headers: Record<string, string> = { Accept: 'application/json', ...options.headers };
    if (options.body !== undefined && !isForm) headers['Content-Type'] = 'application/json';

    let response: Response;
    let text: string;
    try {
        response = await fetch(url, {
            method: options.method ?? 'GET',
            headers,
            body: options.body === undefined ? null : isForm ? (options.body as FormData) : JSON.stringify(options.body),
            credentials: 'same-origin',
            signal: AbortSignal.timeout(TIMEOUT_MS),
        });
        text = await response.text();
    } catch {
        throw new NetworkError();
    }

    const data = parse(text);
    if (!response.ok) {
        const failure = errorBody.safeParse(data);
        if (failure.success) {
            const { code, message, fields } = failure.data.error;
            throw new ApiError(response.status, code, message, fields);
        }
        throw new ApiError(response.status, 'unknown', 'Сталася помилка, спробуйте ще раз');
    }

    const result = schema.safeParse(data);
    if (!result.success) {
        console.error('Unexpected answer', url, result.error.issues);
        throw new ApiError(response.status, 'bad_answer', 'Сервер відповів незрозуміло, оновіть сторінку');
    }
    return result.data;
}

function parse(text: string): unknown {
    if (text === '') return undefined;
    try {
        return JSON.parse(text);
    } catch {
        return undefined;
    }
}

export const nothing = z.undefined();

export function errorMessage(error: unknown): string {
    return error instanceof ApiError || error instanceof NetworkError ? error.message : 'Сталася помилка, спробуйте ще раз';
}
