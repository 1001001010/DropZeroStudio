
import { Link } from '@inertiajs/react'
import { ArrowUpRight } from 'lucide-react'

import { Reveal } from '@/components/reveal'
import type { CollectionItem } from '@/types'

interface CollectionProps {
    characters: CollectionItem[]
}

export function Collection({ characters }: CollectionProps) {
    return (
        <section
            id="collections"
            aria-labelledby="collection-title"
            className="relative scroll-mt-20 border-t border-border py-28"
        >
            <div className="mx-auto max-w-7xl px-6">
                <Reveal className="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="font-mono text-xs uppercase tracking-[0.2em] text-primary">
                            / Персонажи
                        </p>

                        <h2
                            id="collection-title"
                            className="mt-5 text-balance text-4xl font-bold tracking-tight sm:text-5xl"
                        >
                            Персонажи DropZeroStudio
                        </h2>
                    </div>

                    <div className="flex flex-col items-start gap-4 sm:items-end">
                        <p className="font-mono text-xs uppercase tracking-widest text-muted-foreground sm:text-right">
                            Разные истоки. Единое пространство для коллекционирования.
                        </p>

                        <Link
                            href="/collection"
                            className="group inline-flex items-center gap-2 text-sm font-medium transition-colors hover:text-primary"
                        >
                            Вся коллекция

                            <ArrowUpRight
                                size={16}
                                className="transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                            />
                        </Link>
                    </div>
                </Reveal>

                <div className="mt-14 flex flex-wrap justify-center gap-5">
                    {characters.map((item, index) => (
                        <Reveal
                            key={item.slug}
                            delay={index * 100}
                            className="w-full sm:w-[calc(50%-10px)] lg:w-[calc(33.333%-14px)]"
                        >
                            <Link
                                href={route('characters.show', { skin: item.slug })}
                                aria-label={`Подробнее о персонаже ${item.name}`}
                                className="group block h-full rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-4 focus-visible:ring-offset-background"
                            >
                                <article className="relative flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-card transition-colors duration-300 group-hover:border-primary/60">
                                    <div className="relative aspect-[4/5] overflow-hidden">
                                        <img
                                            src={item.image}
                                            alt={`${item.name} — авторская коллекционная фигурка DropZeroStudio`}
                                            loading="lazy"
                                            decoding="async"
                                            draggable={false}
                                            className="absolute inset-0 h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105 motion-reduce:transition-none"
                                        />

                                        <span className="absolute bottom-4 right-4 flex h-10 w-10 items-center justify-center rounded-full border border-white/30 bg-black/20 text-white opacity-0 backdrop-blur-sm transition-all duration-300 group-hover:opacity-100">
                                            <ArrowUpRight size={18} />
                                        </span>
                                    </div>

                                    <div className="flex flex-1 flex-col p-6">
                                        <h3 className="text-2xl font-semibold tracking-tight transition-colors group-hover:text-primary">
                                            {item.name}
                                        </h3>

                                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                            {item.description}
                                        </p>
                                    </div>
                                </article>
                            </Link>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    )
}
