
import { Reveal } from '@/components/reveal'

const images = [
    {
        src: 'https://i.pinimg.com/736x/92/12/2d/92122de4ce1f14b19373160350b728e1.jpg',
        alt: 'Атмосферный образ персонажа',
        className: 'col-span-1 row-span-2',
    },
    {
        src: 'https://i.pinimg.com/1200x/e2/5c/9b/e25c9b4122ee996d061a893b8435ffed.jpg',
        alt: 'Детали и визуальные элементы',
        className: 'col-span-1 row-span-1',
    },
    {
        src: 'https://i.pinimg.com/736x/92/12/2d/92122de4ce1f14b19373160350b728e1.jpg',
        alt: 'Мистический образ',
        className: 'col-span-1 row-span-2',
    },
    {
        src: 'https://i.pinimg.com/1200x/8e/ec/be/8eecbefec759f4af4f1841bd8c7ddfff.jpg',
        alt: 'Эскиз и художественная концепция',
        className: 'col-span-1 row-span-1',
    },
    {
        src: 'https://i.pinimg.com/1200x/8e/ec/be/8eecbefec759f4af4f1841bd8c7ddfff.jpg',
        alt: 'Материалы и текстуры',
        className: 'col-span-1 row-span-1',
    },
    {
        src: 'https://i.pinimg.com/736x/92/12/2d/92122de4ce1f14b19373160350b728e1.jpg',
        alt: 'Авторский персонаж',
        className: 'col-span-1 row-span-2',
    },
    {
        src: 'https://i.pinimg.com/1200x/8e/ec/be/8eecbefec759f4af4f1841bd8c7ddfff.jpg',
        alt: 'Атмосфера коллекции',
        className: 'col-span-1 row-span-1',
    },
    {
        src: 'https://i.pinimg.com/1200x/8e/ec/be/8eecbefec759f4af4f1841bd8c7ddfff.jpg',
        alt: 'Художественный референс',
        className: 'col-span-1 row-span-1',
    },
    {
        src: 'https://i.pinimg.com/1200x/8e/ec/be/8eecbefec759f4af4f1841bd8c7ddfff.jpg',
        alt: 'Художественный референс',
        className: 'col-span-1 row-span-1',
    },
]

export function Moodboard() {
    return (
        <section
            aria-labelledby="moodboard-title"
            className="border-t border-border"
        >
            <div className="mx-auto max-w-7xl px-6 py-24 sm:py-32">
                <Reveal>
                    <div className="flex items-center gap-3">
                        <span className="h-px w-8 bg-primary" />
                        <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-primary sm:text-xs">
                            Визуальный архив / 001
                        </p>
                    </div>
                </Reveal>

                <div className="mt-8 grid gap-8 md:grid-cols-[1fr_280px] md:items-end">
                    <Reveal delay={100}>
                        <h2
                            id="moodboard-title"
                            className="text-4xl font-bold leading-[0.95] tracking-[-0.05em] sm:text-6xl lg:text-7xl"
                        >
                            За пределами
                            <br />
                            <span className="text-muted-foreground">
                                образов
                            </span>
                            <span className="text-primary">.</span>
                        </h2>
                    </Reveal>

                    <Reveal delay={200}>
                        <p className="max-w-sm text-sm leading-7 text-muted-foreground">
                            Визуальные мотивы, детали, символы и эстетика,
                            которые формируют художественный язык
                            DropZeroStudio.
                        </p>
                    </Reveal>
                </div>

                <div className="mt-14 grid auto-rows-[115px] grid-cols-2 gap-3 sm:auto-rows-[150px] sm:grid-cols-3 sm:gap-4 lg:auto-rows-[180px] lg:grid-cols-4">
                    {images.map((image, index) => (
                        <Reveal
                            key={index}
                            delay={(index % 4) * 70}
                            className={image.className}
                        >
                            <div className="group relative h-full w-full overflow-hidden bg-muted">
                                <img
                                    src={image.src}
                                    alt={image.alt}
                                    loading="lazy"
                                    decoding="async"
                                    className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 motion-reduce:transition-none"
                                />

                                <div className="pointer-events-none absolute inset-0 bg-black/10 transition-colors duration-500 group-hover:bg-black/0" />
                            </div>
                        </Reveal>
                    ))}
                </div>

                <Reveal delay={150}>
                    <div className="mt-8 flex items-center justify-between border-t border-border pt-5">
                        <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground">
                            DropZeroStudio / Визуальный архив
                        </span>

                        <span className="font-mono text-xs tabular-nums text-muted-foreground">
                            {images.length} FRAMES
                        </span>
                    </div>
                </Reveal>
            </div>
        </section>
    )
}
