import { useEffect, useState } from "react";

import Hero from "../features/work/Hero";
import Portfolio from "../components/layout/Work";
import About from "../features/work/About";
import Contact from "../components/layout/Contact";

import { getWorkPage } from "../services/api/pages";
import type { WorkPage } from "../services/api/types";
import { getMedia } from "../services/api/media";

import { getSiteOptions } from "../services/api/options";
import type { SiteOptions } from "../services/api/options";

export default function Work() {
    const [page, setPage] = useState<WorkPage | null>(null);
    const [options, setOptions] = useState<SiteOptions | null>(null);
    const [aboutImage, setAboutImage] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let active = true;

        async function fetchData() {
            try {
                const [work, siteOptions] = await Promise.all([
                    getWorkPage(),
                    getSiteOptions(),
                ]);

                if (!active) return;

                setPage(work);
                setOptions(siteOptions);

                const image = await getMedia(work.acf?.work_about?.work_about_image);

                if (active && image?.source_url) {
                    setAboutImage(image.source_url);
                }
            } catch {
                if (active) setFailed(true);
            }
        }

        fetchData();

        return () => {
            active = false;
        };
    }, []);

    if (failed) {
        return <p>This page could not be loaded.</p>;
    }

    if (!page || !options) {
        return <p>Loading...</p>;
    }

    return (
        <main>
            <Hero hero={page.acf.work_hero} />
            <Portfolio jobs={options?.job ?? []} />
            <About about={page.acf.work_about} image={aboutImage ?? ""} />
            <Contact />
        </main>
    );
}