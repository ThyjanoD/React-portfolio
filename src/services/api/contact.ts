import { getCustom } from "./client";

const CUSTOM_API = import.meta.env.VITE_CUSTOM_API;

export interface ContactPayload {
    name: string;
    email: string;
    organization: string;
    message: string;
    website: string;
    started: number;
    token: string;
}

interface ContactToken {
    started: number;
    token: string;
}

export function getContactToken(): Promise<ContactToken> {
    return getCustom<ContactToken>("/portfolio/v1/contact");
}

export async function sendContact(payload: ContactPayload): Promise<void> {
    const response = await fetch(`${CUSTOM_API}/portfolio/v1/contact`, {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
    });

    if (response.ok) return;

    let message = "The message could not be sent.";

    try {
        const data = await response.json() as { message?: string };
        if (data.message) message = data.message;
    } catch {
        // The status is enough when the body is empty.
    }

    throw new Error(message);
}
