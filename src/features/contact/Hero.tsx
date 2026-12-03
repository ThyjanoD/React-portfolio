export default function Hero() {
    return (
        <section className="pb-16 pt-28 lg:pb-28 lg:pt-36">
            <div className="mx-4 flex items-end justify-between gap-6 lg:mx-10">
                <h1 className="leading-[0.92]">
                    Let’s start<br />
                    something<br />
                    New
                </h1>
                <img
                    src="/img/image-3.webp"
                    alt=""
                    className="mb-1 h-24 w-20 shrink-0 rounded-xl object-cover object-top sm:h-40 sm:w-32 md:h-52 md:w-44"
                />
            </div>
        </section>
    );
}
