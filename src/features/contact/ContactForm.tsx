import { useEffect, useState, type FormEvent } from "react";
import { getContactToken, sendContact } from "../../services/api/contact";

const fieldClass = "w-full border-b border-primary-500/35 bg-transparent py-3 text-2xl text-primary-500 outline-none placeholder:text-primary-500/75 md:text-[28px]";
const labelClass = "text-primary-500/40 mt-8 block text-sm italic first:mt-0";

export default function ContactForm() {
    const [name, setName] = useState("");
    const [email, setEmail] = useState("");
    const [organization, setOrganization] = useState("");
    const [message, setMessage] = useState("");
    const [website, setWebsite] = useState("");
    const [started, setStarted] = useState(0);
    const [token, setToken] = useState("");
    const [status, setStatus] = useState<"idle" | "sending" | "sent" | "error">("idle");
    const [error, setError] = useState("");

    useEffect(() => {
        if (status === "sending") return;

        let active = true;

        getContactToken()
            .then((challenge) => {
                if (!active) return;
                setStarted(challenge.started);
                setToken(challenge.token);
            })
            .catch(() => {
                if (active) setToken("");
            });

        return () => {
            active = false;
        };
    }, [status]);

    async function onSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!token) {
            setStatus("error");
            setError("This form expired. Refresh the page and try again.");
            return;
        }

        setStatus("sending");
        setError("");

        try {
            await sendContact({
                name,
                email,
                organization,
                message,
                website,
                started,
                token,
            });
            setName("");
            setEmail("");
            setOrganization("");
            setMessage("");
            setWebsite("");
            setStatus("sent");
        } catch (caught) {
            setStatus("error");
            setError(caught instanceof Error ? caught.message : "The message could not be sent.");
        }
    }

    return (
        <form onSubmit={onSubmit} noValidate={false}>
            <p className="absolute -left-[10000px] h-px w-px overflow-hidden">
                <label>
                    Website
                    <input
                        tabIndex={-1}
                        autoComplete="off"
                        value={website}
                        onChange={(event) => setWebsite(event.target.value)}
                    />
                </label>
            </p>

            <label className={labelClass}>
                _001. WHAT'S YOUR NAME?
                <input
                    required
                    name="name"
                    autoComplete="name"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    placeholder="John Doe *"
                    className={fieldClass}
                />
            </label>

            <label className={labelClass}>
                _002. WHAT'S YOUR EMAIL?
                <input
                    required
                    type="email"
                    name="email"
                    autoComplete="email"
                    value={email}
                    onChange={(event) => setEmail(event.target.value)}
                    placeholder="john@doe.com *"
                    className={fieldClass}
                />
            </label>

            <label className={labelClass}>
                _003. WHAT'S THE NAME OF YOUR ORGANIZATION?
                <input
                    name="organization"
                    autoComplete="organization"
                    value={organization}
                    onChange={(event) => setOrganization(event.target.value)}
                    placeholder="Agency & Co."
                    className={fieldClass}
                />
            </label>

            <label className={labelClass}>
                _004. YOUR MESSAGE
                <textarea required
                    name="message"
                    rows={2}
                    value={message}
                    onChange={(event) => setMessage(event.target.value)}
                    placeholder="Hello Curator, I'm looking for... *"
                    className={`${fieldClass} resize-none`}
                />
            </label>

            <button
                type="submit"
                disabled={status === "sending"}
                className="bg-primary-500 mt-10 rounded-full px-7 py-3 text-lg text-[#131313] disabled:opacity-60 cursor-pointer hover:scale-105 duration-300"
            >
                {status === "sending" ? "Sending..." : "Send message"}
            </button>

            {status === "sent" ? <p className="mt-6">Message sent.</p> : null}
            {status === "error" ? <p className="mt-6">{error}</p> : null}
        </form>
    );
}
