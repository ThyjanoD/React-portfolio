const WORDPRESS_API = import.meta.env.VITE_WORDPRESS_API;
const CUSTOM_API = import.meta.env.VITE_CUSTOM_API;

export function absoluteUrl(url: string | null | undefined): string {
    if (!url) return "";
    if (/^(https?:|mailto:|tel:|#)/i.test(url)) return url;

    if (url.startsWith("/")) {
        try {
            return new URL(CUSTOM_API).origin + url;
        } catch {
            return url;
        }
    }

    return url;
}

export async function get<T>(endpoint: string): Promise<T> {
    const response = await fetch(`${WORDPRESS_API}${endpoint}`);

    if (!response.ok) {
        throw new Error(`Request failed (${response.status})`);
    }

    return response.json();
}

export async function getCustom<T>(endpoint: string): Promise<T> {
    const response = await fetch(`${CUSTOM_API}${endpoint}`);

    if (!response.ok) {
        throw new Error(`Request failed (${response.status})`);
    }

    return response.json();
}