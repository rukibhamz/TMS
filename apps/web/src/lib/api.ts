const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export function apiUrl(path: string): string {
  return `${API_URL}${path.startsWith("/") ? path : `/${path}`}`;
}

export function microsoftLoginUrl(): string {
  return apiUrl("/auth/microsoft");
}

function readCookie(name: string): string | null {
  if (typeof document === "undefined") {
    return null;
  }

  const match = document.cookie
    .split("; ")
    .find((row) => row.startsWith(`${name}=`));

  return match ? decodeURIComponent(match.split("=").slice(1).join("=")) : null;
}

export async function ensureCsrfCookie(): Promise<void> {
  const response = await fetch(apiUrl("/sanctum/csrf-cookie"), {
    method: "GET",
    credentials: "include",
  });
  if (!response.ok)
    throw new Error("Could not start a session. Please try again.");
}

export async function apiFetch<T>(
  path: string,
  init: RequestInit = {},
): Promise<T> {
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");

  if (
    init.body &&
    !headers.has("Content-Type") &&
    !(init.body instanceof FormData)
  ) {
    headers.set("Content-Type", "application/json");
  }

  const xsrf = readCookie("XSRF-TOKEN");
  if (xsrf) {
    headers.set("X-XSRF-TOKEN", xsrf);
  }

  const response = await fetch(apiUrl(path), {
    ...init,
    credentials: "include",
    headers,
  });

  if (!response.ok) {
    const details =
      response.status === 422 ? await response.json().catch(() => null) : null;
    const messages: Record<number, string> = {
      401: "Sign in again to continue.",
      403: "You don’t have permission to do this.",
      404: "This item is no longer available.",
      419: "Your session expired. Refresh the page and try again.",
      422: "Check the values and try again.",
      429: "Too many requests. Wait a moment and try again.",
    };
    const error = new Error(
      details?.message ||
        messages[response.status] ||
        "Could not complete the request. Please try again.",
    ) as Error & {
      status?: number;
    };
    error.status = response.status;
    throw error;
  }

  if (response.status === 204) {
    return undefined as T;
  }

  return (await response.json()) as T;
}

/** Collect a Laravel resource collection without dropping filters on later pages. */
export async function allPages<T>(
  path: string,
  signal?: AbortSignal,
): Promise<{ data: T[] }> {
  type Page = { data: T[]; meta?: { last_page: number } };
  const first = await apiFetch<Page>(path, { signal });
  const data = [...first.data];
  for (let page = 2; page <= (first.meta?.last_page ?? 1); page++) {
    const next = await apiFetch<Page>(
      `${path}${path.includes("?") ? "&" : "?"}page=${page}`,
      { signal },
    );
    data.push(...next.data);
  }
  return { data };
}
