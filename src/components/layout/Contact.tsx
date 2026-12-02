import { useEffect, useState } from "react";
import { getSiteOptions, type SiteOptions } from "../../services/api/options";

export default function Contact() {
    const [options, setOptions] = useState<SiteOptions | null>(null);

    useEffect(() => {
        async function fetchData() {
            try {
                const siteOptions = await getSiteOptions();
                setOptions(siteOptions);
            } catch {
                setOptions(null);
            }
        }
    
        fetchData();
    }, []);

    return (
        <section>
            <div className="mx-4 rounded-xl bg-[#131313] py-32 md:mx-10">
                <div className="text-center">
                    <span className="text-primary-500 block pb-6 text-center text-4xl max-md:px-1 md:text-[64px] italic font-extrathin">Looking for a front-end developer?</span>
                    <div className="flex items-center justify-center gap-4 md:flex text-center">
                        <a href={options?.email.url || undefined} target={options?.email.target || "_self"} rel={options?.email.target === "_blank" ? "noopener noreferrer" : undefined} className="text-primary underline hover:translate-x-1 duration-300">
                                    {options?.email.title}
                        </a>/
                        <a href={options?.phone_number.url || undefined} target={options?.phone_number.target || "_self"} rel={options?.phone_number.target === "_blank" ? "noopener noreferrer" : undefined} className="text-primary underline hover:-translate-x-1 duration-300">
                                    {options?.phone_number.title}
                        </a>
                    </div>
                </div>
            </div>
        </section>
    );
}
