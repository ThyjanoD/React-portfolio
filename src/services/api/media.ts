import { get } from "./client";

export interface Media {
    id: number;
    source_url: string;
    alt_text: string;
}

export async function getMedia(id: number | string | null | undefined): Promise<Media | null> {
    const numeric = typeof id === "number" ? id : Number(id);

    if (!Number.isFinite(numeric) || numeric <= 0) {
        return null;
    }

    try {
        const media = await get<Media>(`/media/${numeric}`);
        return media?.source_url ? media : null;
    } catch {
        return null;
    }
}