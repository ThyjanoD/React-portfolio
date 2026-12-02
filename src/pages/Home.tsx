import { useEffect, useState } from "react";

import { getSiteOptions, type SiteOptions } from "../services/api/options";
import Hero from "../features/home/Hero";
import About from "../features/home/About";
import Skills from "../features/home/Skills";
import Portfolio from "../components/layout/Work";
import Contact from "../components/layout/Contact";

import { getHomePage } from "../services/api/pages";
import type { HomePage } from "../services/api/types";
import { getMedia } from "../services/api/media";
import { absoluteUrl } from "../services/api/client";
import { homeFallback } from "../content/homeFallback";

function textOr(value: unknown, fallback: string): string {
    return typeof value === "string" && value.trim() !== "" ? value : fallback;
}

function linkOr(
    link: { title?: string; url?: string; target?: string } | null | undefined,
    fallback: { title: string; url: string; target: string },
) {
    const url = absoluteUrl(link?.url);
    if (!url) return fallback;

    return {
        title: textOr(link?.title, fallback.title),
        url,
        target: link?.target || fallback.target,
    };
}

export default function Home() {
    const [page, setPage] = useState<HomePage | null>(null);
    const [heroImage, setHeroImage] = useState(homeFallback.hero.image);
    const [aboutImage, setAboutImage] = useState(homeFallback.about.image);
    const [options, setOptions] = useState<SiteOptions | null>(null);
    const [ready, setReady] = useState(false);

    useEffect(() => {
        let active = true;

        async function fetchData() {
            try {
                const [home, siteOptions] = await Promise.all([
                    getHomePage(),
                    getSiteOptions(),
                ]);

                if (!active) return;

                setPage(home);
                setOptions(siteOptions);

                const [heroMedia, aboutMedia] = await Promise.all([
                    getMedia(home.acf?.hero?.hero_image),
                    getMedia(home.acf?.about?.image),
                ]);

                if (!active) return;

                if (heroMedia?.source_url) setHeroImage(heroMedia.source_url);
                if (aboutMedia?.source_url) setAboutImage(aboutMedia.source_url);
            } catch {
                // Empty CMS fields keep the built-in copy.
            } finally {
                if (active) setReady(true);
            }
        }

        fetchData();

        return () => {
            active = false;
        };
    }, []);

    if (!ready) {
        return <p>Loading...</p>;
    }

    const cmsSkills = page?.acf?.skills;
    const skills = {
        skills_title: textOr(cmsSkills?.skills_title, homeFallback.skills.skills_title),
        skills_content: textOr(cmsSkills?.skills_content, homeFallback.skills.skills_content),
        skills_outro: textOr(cmsSkills?.skills_outro, homeFallback.skills.skills_outro),
        skills_cv_download: linkOr(
            cmsSkills?.skills_cv_download?.url ? cmsSkills.skills_cv_download : options?.download_cv,
            homeFallback.skills.skills_cv_download,
        ),
        skill:
            Array.isArray(cmsSkills?.skill) && cmsSkills.skill.some((item) => item?.skill_title)
                ? cmsSkills.skill
                : homeFallback.skills.skill,
    };

    return (
        <main>
            <Hero
                hero={{ hero_title: textOr(page?.acf?.hero?.hero_title, homeFallback.hero.hero_title) }}
                image={heroImage}
            />
            <About
                about={{
                    title: textOr(page?.acf?.about?.title, homeFallback.about.title),
                    content: textOr(page?.acf?.about?.content, homeFallback.about.content),
                }}
                image={aboutImage}
            />
            <Skills skills={skills} />
            <Portfolio jobs={options?.job ?? []} />
            <Contact />
        </main>
    );
}
