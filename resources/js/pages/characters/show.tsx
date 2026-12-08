
import { lazy, Suspense } from 'react'
import { Head, Link } from '@inertiajs/react'
import { ArrowLeft, ArrowUpRight } from 'lucide-react'

import { Reveal } from '@/components/reveal'
import { SiteNav } from '@/components/welcome/site-nav'
import { Footer } from '@/components/welcome/final-cta'

const Figure3D = lazy(() =>
    import('@/components/figure-3d').then(({ Figure3D }) => ({
        default: Figure3D,
    })),
)

interface Drop {
    id: number
    name: string
    edition_size: number
    price: string | number
    sale_started_at: string | null
    sale_ended_at: string | null
    available_toys_count: number
    sold_toys_count: number
    status: string
}

interface Character {
    name: string
    slug: string
    description: string | null
    model_path: string | null
    preview_image_url: string | null
    primary_color: string | null
    secondary_color: string | null
    accent_color: string | null
    status: string
    drops: Drop[]
}

interface CharacterPageProps {
    character: Character
}

function formatPrice(price: string | number): string {
    return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        maximumFractionDigits: 0,
    }).format(Number(price))
}


function getMetaDescription(description: string | null, name: string): string {
    const fallback = `Познакомьтесь с ${name} — авторским персонажем из коллекции DropZeroStudio, вдохновлённой мифологией, религией и мистическими образами.`

    const value = (description || fallback).replace(/\s+/g, ' ').trim()

    return value.length > 160
        ? `${value.slice(0, 157).trimEnd()}...`
        : value
}


export default function CharacterShow({ character }: CharacterPageProps) {

    const metaDescription = getMetaDescription(
        character.description,
        character.name,
    )

    const structuredData = {
        '@context': 'https://schema.org',
        '@type': 'CreativeWork',
        name: character.name,
        description: metaDescription,
        image: character.preview_image_url || undefined,
        url: `/characters/${character.slug}`,
        publisher: {
            '@type': 'Organization',
            name: 'DropZeroStudio',
        },
        inLanguage: 'ru-RU',
    }


    return (
        <>

            <Head>
                <title>{`${character.name} — авторский персонаж | DropZeroStudio`}</title>

                <meta
                    head-key="description"
                    name="description"
                    content={metaDescription}
                />

                <meta
                    head-key="robots"
                    name="robots"
                    content="index, follow, max-image-preview:large"
                />

                <meta
                    head-key="og:type"
                    property="og:type"
                    content="website"
                />
                <meta
                    head-key="og:site_name"
                    property="og:site_name"
                    content="DropZeroStudio"
                />
                <meta
                    head-key="og:locale"
                    property="og:locale"
                    content="ru_RU"
                />
                <meta
                    head-key="og:title"
                    property="og:title"
                    content={`${character.name} — DropZeroStudio`}
                />
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={metaDescription}
                />

                {character.preview_image_url && (
                    <meta
                        head-key="og:image"
                        property="og:image"
                        content={character.preview_image_url}
                    />
                )}

                {character.preview_image_url && (
                    <meta
                        head-key="og:image:alt"
                        property="og:image:alt"
                        content={`${character.name} — персонаж DropZeroStudio`}
                    />
                )}

                <meta
                    head-key="twitter:card"
                    name="twitter:card"
                    content="summary_large_image"
                />
                <meta
                    head-key="twitter:title"
                    name="twitter:title"
                    content={`${character.name} — DropZeroStudio`}
                />
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={metaDescription}
                />

                {character.preview_image_url && (
                    <meta
                        head-key="twitter:image"
                        name="twitter:image"
                        content={character.preview_image_url}
                    />
                )}

                {character.preview_image_url && (
                    <meta
                        head-key="twitter:image:alt"
                        name="twitter:image:alt"
                        content={`${character.name} — персонаж DropZeroStudio`}
                    />
                )}

                <script type="application/ld+json">
                    {JSON.stringify(structuredData)}
                </script>
            </Head>


            <div className="min-h-screen overflow-hidden bg-background text-foreground">
                <SiteNav />

                <main>
                    {/* Character hero */}
                    <section className="relative min-h-screen border-b border-border">
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute right-[-15%] top-1/4 h-[500px] w-[500px] rounded-full bg-primary/10 blur-[150px]"
                        />

                        <div className="relative mx-auto grid min-h-screen max-w-7xl items-center gap-8 px-6 pb-16 pt-28 lg:grid-cols-2 lg:gap-16 lg:pt-24">
                            <div className="relative z-10 order-2 py-8 lg:order-1 lg:py-0">
                                <Reveal>
                                    <Link
                                        href="/collection"
                                        className="group inline-flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground transition-colors hover:text-primary"
                                    >
                                        <ArrowLeft
                                            size={14}
                                            className="transition-transform group-hover:-translate-x-1"
                                        />

                                        Коллекция
                                    </Link>

                                    <p className="mt-12 font-mono text-xs uppercase tracking-[0.25em] text-primary">
                                        DropZeroStudio / Character
                                    </p>

                                    <h1 className="mt-6 text-6xl font-bold leading-[0.9] tracking-[-0.06em] sm:text-7xl lg:text-8xl">
                                        {character.name}
                                        <span className="text-primary">.</span>
                                    </h1>

                                    <div className="mt-8 flex items-center gap-3">
                                        <span
                                            className={`h-2 w-2 rounded-full ${character.status === 'В продаже'
                                                ? 'bg-primary'
                                                : 'bg-muted-foreground'
                                                }`}
                                        />

                                        <span className="font-mono text-xs uppercase tracking-[0.15em] text-muted-foreground">
                                            {character.status}
                                        </span>
                                    </div>

                                    {character.description && (
                                        <p className="mt-8 max-w-lg text-base leading-8 text-muted-foreground">
                                            {character.description}
                                        </p>
                                    )}


                                    <div className="mt-10 flex flex-col items-start gap-5 sm:mt-12 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4">
                                        {character.drops.length > 0 && (
                                            <a
                                                href="#drops"
                                                className="group inline-flex w-full items-center justify-center gap-2 rounded-full bg-primary px-5 py-3.5 text-xs font-medium text-primary-foreground transition-transform hover:-translate-y-0.5 sm:w-auto sm:gap-3 sm:px-7 sm:py-4 sm:text-sm"
                                            >
                                                Смотреть выпуски

                                                <ArrowUpRight
                                                    size={17}
                                                    className="shrink-0 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                                />
                                            </a>
                                        )}

                                        <span className="font-mono text-[9px] uppercase tracking-[0.15em] text-muted-foreground sm:text-[10px] sm:tracking-widest">
                                            Авторский персонаж
                                        </span>
                                    </div>

                                </Reveal>
                            </div>

                            {/* 3D model */}
                            <Reveal
                                delay={150}
                                className="relative order-1 flex min-h-[420px] items-center justify-center lg:order-2 lg:min-h-[650px]"
                            >
                                <div
                                    aria-hidden="true"
                                    className="pointer-events-none absolute left-1/2 top-1/2 aspect-square w-[85%] -translate-x-1/2 -translate-y-1/2 rounded-full border border-border/70"
                                />

                                <div
                                    aria-hidden="true"
                                    className="pointer-events-none absolute left-1/2 top-1/2 aspect-square w-[65%] -translate-x-1/2 -translate-y-1/2 rounded-full border border-border/40"
                                />

                                <div className="relative z-10 h-[460px] w-full sm:h-[560px] lg:h-[680px]">
                                    <Suspense
                                        fallback={
                                            <div className="flex h-full items-center justify-center">
                                                <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground">
                                                    Loading model...
                                                </span>
                                            </div>
                                        }
                                    >
                                        <Figure3D modelPath={character.model_path} />
                                    </Suspense>
                                </div>

                                <span className="absolute bottom-4 right-0 font-mono text-[9px] uppercase tracking-[0.2em] text-muted-foreground">
                                    3D / Interactive object
                                </span>
                            </Reveal>
                        </div>
                    </section>

                    {/* Character information */}
                    <section className="border-b border-border py-24 sm:py-32">
                        <div className="mx-auto grid max-w-7xl gap-12 px-6 lg:grid-cols-2 lg:gap-24">
                            <Reveal>
                                <p className="font-mono text-xs uppercase tracking-[0.2em] text-primary">
                                    / О персонаже
                                </p>

                                <h2 className="mt-6 text-4xl font-bold tracking-tight sm:text-5xl">
                                    Образ. Символ. Интерпретация.
                                </h2>
                            </Reveal>

                            <Reveal delay={150}>
                                {character.preview_image_url ? (
                                    <div className="relative aspect-[4/5] overflow-hidden bg-muted">
                                        <img
                                            src={character.preview_image_url}
                                            alt={`${character.name} — авторский коллекционный персонаж DropZeroStudio`}
                                            loading="lazy"
                                            decoding="async"
                                            className="h-full w-full object-cover"
                                        />
                                    </div>
                                ) : (
                                    <div className="flex aspect-[4/5] items-center justify-center border border-border">
                                        <span className="font-mono text-xs uppercase tracking-widest text-muted-foreground">
                                            {character.name}
                                        </span>
                                    </div>
                                )}
                            </Reveal>
                        </div>
                    </section>

                    {/* Drops */}
                    <section
                        id="drops"
                        className="scroll-mt-24 py-24 sm:py-32"
                    >
                        <div className="mx-auto max-w-7xl px-6">
                            <Reveal>
                                <p className="font-mono text-xs uppercase tracking-[0.2em] text-primary">
                                    / Релизы
                                </p>

                                <div className="mt-5 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                                    <h2 className="text-4xl font-bold tracking-tight sm:text-5xl">
                                        Выпуски персонажа
                                    </h2>

                                    <span className="font-mono text-xs uppercase tracking-widest text-muted-foreground">
                                        {String(character.drops.length).padStart(2, '0')} / Релиз
                                    </span>
                                </div>
                            </Reveal>

                            {character.drops.length > 0 ? (
                                <div className="mt-14 border-t border-border">
                                    {character.drops.map((drop, index) => (
                                        <Reveal key={drop.id} delay={index * 100}>
                                            <article className="grid gap-6 border-b border-border py-8 sm:grid-cols-[1fr_auto] sm:items-center">
                                                <div>
                                                    <div className="flex flex-wrap items-center gap-3">
                                                        <span className="font-mono text-xs text-primary">
                                                            {String(index + 1).padStart(2, '0')}
                                                        </span>

                                                        <span className="font-mono text-[10px] uppercase tracking-[0.15em] text-muted-foreground">
                                                            {drop.status}
                                                        </span>
                                                    </div>

                                                    <h3 className="mt-4 text-2xl font-semibold tracking-tight">
                                                        {drop.name}
                                                    </h3>

                                                    <div className="mt-4 flex flex-wrap gap-x-6 gap-y-2 font-mono text-[10px] uppercase tracking-widest text-muted-foreground">
                                                        <span>
                                                            Тираж: {drop.edition_size}
                                                        </span>

                                                        <span>
                                                            Доступно: {drop.available_toys_count}
                                                        </span>

                                                        <span>
                                                            Продано: {drop.sold_toys_count}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div className="flex items-center justify-between gap-6 sm:justify-end">
                                                    <span className="text-xl font-semibold tabular-nums">
                                                        {formatPrice(drop.price)}
                                                    </span>

                                                    <span className="flex h-10 w-10 items-center justify-center rounded-full border border-border text-muted-foreground">
                                                        <ArrowUpRight size={17} />
                                                    </span>
                                                </div>
                                            </article>
                                        </Reveal>
                                    ))}
                                </div>
                            ) : (
                                <div className="mt-14 border-y border-border py-20 text-center">
                                    <p className="text-xl font-semibold">
                                        Выпуски пока не представлены.
                                    </p>

                                    <p className="mt-3 text-sm text-muted-foreground">
                                        Следите за обновлениями коллекции.
                                    </p>
                                </div>
                            )}
                        </div>
                    </section>

                    {/* Back to collection */}
                    <section className="border-t border-border py-16">
                        <div className="mx-auto flex max-w-7xl flex-col gap-6 px-6 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p className="font-mono text-xs uppercase tracking-[0.2em] text-primary">
                                    DropZeroStudio
                                </p>

                                <h2 className="mt-3 text-2xl font-semibold tracking-tight">
                                    Открой другие образы
                                </h2>
                            </div>

                            <Link
                                href="/collection"
                                className="group inline-flex items-center gap-3 self-start rounded-full border border-border px-7 py-4 text-sm transition-colors hover:border-primary hover:text-primary sm:self-auto"
                            >
                                Вся коллекция

                                <ArrowUpRight
                                    size={17}
                                    className="transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                />
                            </Link>
                        </div>
                    </section>
                </main>

                <Footer />
            </div>
        </>
    )
}
