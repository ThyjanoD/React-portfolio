import { useEffect, useState } from "react";

import Hero from "../features/about/Hero";
import FullWidthText from "../features/about/FullWidthText";
import Motivation from "../features/about/Motivation";
import Experience from "../features/about/Experience";
import Contact from "../components/layout/Contact";

import { getAboutPage } from "../services/api/pages";
import type { AboutPage } from "../services/api/types";
import { getMedia } from "../services/api/media";

export default function About() {
    const [page, setPage] = useState<AboutPage | null>(null);
    const [heroImage, setHeroImage] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let active = true;

        async function fetchData() {
            try {
                const about = await getAboutPage();

                if (!active) return;

                setPage(about);

                const image = await getMedia(about.acf?.about_hero?.about_hero_image);

                if (active && image?.source_url) {
                    setHeroImage(image.source_url);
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

    if (!page) {
        return <p>Loading...</p>;
    }

    return (
        <main>
            <Hero hero={page.acf.about_hero} image={heroImage ?? ""} />
            <FullWidthText text={page.acf.full_width_text} />
            <Motivation motivation={page.acf.about_motivation} />
            <Experience experience={page.acf.about_experience} />
            <Contact />
        </main>
    );
}