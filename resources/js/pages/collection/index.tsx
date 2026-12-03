
import { Head, Link } from '@inertiajs/react'
import { ArrowUpRight } from 'lucide-react'

import { Reveal } from '@/components/reveal'
import { SiteNav } from '@/components/welcome/site-nav'
import { Footer } from '@/components/welcome/final-cta'
import { Moodboard } from '@/components/collection/moodboard'

interface Character {
    name: string
    slug: string
    description: string | null
    preview_image: string | null
    drops_count: number
    available_toys_count: number
    status: 'В продаже' | 'Продажи завершены' | 'Скоро'
}

interface CollectionProps {
    characters: Character[]
}


export default function Collection({ characters }: CollectionProps) {

    function getDropLabel(count: number): string {
        const lastTwoDigits = count % 100

        if (lastTwoDigits >= 11 && lastTwoDigits <= 14) {
            return 'выпусков'
        }

        switch (count % 10) {
            case 1:
                return 'выпуск'
            case 2:
            case 3:
            case 4:
                return 'выпуска'
            default:
                return 'выпусков'
        }
    }

    const structuredData = {
        '@context': 'https://schema.org',
        '@type': 'CollectionPage',
        name: 'Каталог персонажей — DropZeroStudio',
        description:
            'Каталог авторских коллекционных персонажей DropZeroStudio, вдохновлённых мифологией, религией и мистическими представлениями человечества.',
        inLanguage: 'ru-RU',
        mainEntity: {
            '@type': 'ItemList',
            name: 'Коллекция персонажей DropZeroStudio',
            numberOfItems: characters.length,
            itemListOrder: 'https://schema.org/ItemListUnordered',
            itemListElement: characters.map((character, index) => ({
                '@type': 'ListItem',
                position: index + 1,
                item: {
                    '@type': 'Thing',
                    name: character.name,
                    description: character.description || undefined,
                    url: `/characters/${character.slug}`,
                    image: character.preview_image
                        ? `/storage/${character.preview_image}`
                        : undefined,
                },
            })),
        },
    }


    return (
        <>

            <Head>
                <title>Каталог персонажей — DropZeroStudio</title>

                <meta
                    head-key="description"
                    name="description"
                    content="Исследуйте коллекцию DropZeroStudio: авторские персонажи, вдохновлённые мифологией, религией и мистическими представлениями человечества. Уникальные образы и ограниченные выпуски."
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
                    head-key="og:locale"
                    property="og:locale"
                    content="ru_RU"
                />

                <meta
                    head-key="og:site_name"
                    property="og:site_name"
                    content="DropZeroStudio"
                />

                <meta
                    head-key="og:title"
                    property="og:title"
                    content="Каталог персонажей — DropZeroStudio"
                />

                <meta
                    head-key="og:description"
                    property="og:description"
                    content="Коллекция авторских персонажей, рождённых мифологией, религией и мистическими представлениями человечества."
                />

                <meta
                    head-key="twitter:card"
                    name="twitter:card"
                    content="summary_large_image"
                />

                <meta
                    head-key="twitter:title"
                    name="twitter:title"
                    content="Каталог персонажей — DropZeroStudio"
                />

                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content="Исследуйте коллекцию авторских персонажей DropZeroStudio."
                />

                <script type="application/ld+json">
                    {JSON.stringify(structuredData)}
                </script>
            </Head>


            <div className="min-h-screen overflow-hidden bg-background text-foreground">
                <SiteNav />

                <main>
                    {/* Hero */}
                    <section className="relative border-b border-border">
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute -right-40 top-0 h-[500px] w-[500px] rounded-full bg-primary/10 blur-[150px]"
                        />

                        <div className="relative mx-auto max-w-7xl px-6 pb-20 pt-36 sm:pb-28 sm:pt-44">
                            <Reveal>
                                <div className="flex items-center gap-3">
                                    <span className="h-px w-8 bg-primary" />

                                    <p className="font-mono text-[10px] uppercase tracking-[0.25em] text-primary sm:text-xs">
                                        DropZeroStudio / Archive
                                    </p>
                                </div>
                            </Reveal>

                            <div className="mt-8 grid gap-10 lg:grid-cols-[1fr_320px] lg:items-end">
                                <Reveal delay={100}>
                                    <h1 className="max-w-4xl text-6xl font-bold leading-[0.9] tracking-[-0.06em] sm:text-7xl lg:text-8xl">
                                        Коллекция
                                        <span className="text-primary">.</span>
                                    </h1>
                                </Reveal>

                                <Reveal delay={200}>
                                    <p className="max-w-sm text-sm leading-7 text-muted-foreground lg:pb-2">
                                        Коллекция авторских персонажей DropZeroStudio,
                                        вдохновлённых мифологией, религией и мистическими
                                        представлениями человечества. Каждый образ —
                                        самостоятельная интерпретация, воплощённая
                                        в коллекционной фигурке.
                                    </p>
                                </Reveal>
                            </div>

                            <Reveal delay={300}>
                                <div className="mt-16 flex items-center justify-between border-t border-border pt-5">
                                    <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground">
                                        Все персонажи
                                    </span>

                                    <span className="font-mono text-xs tabular-nums text-muted-foreground">
                                        {String(characters.length).padStart(2, '0')} / COLLECTION
                                    </span>
                                </div>
                            </Reveal>
                        </div>
                    </section>

                    {/* Collection */}
                    <section
                        aria-label="Коллекция персонажей"
                        className="mx-auto max-w-7xl px-6 py-20 sm:py-28"
                    >
                        {characters.length > 0 ? (
                            <div className="grid grid-cols-1 gap-x-8 gap-y-16 sm:grid-cols-2 lg:grid-cols-3 lg:gap-y-20">
                                {characters.map((character, index) => (
                                    <Reveal
                                        key={character.slug}
                                        delay={(index % 3) * 100}
                                    >
                                        <article className="group">
                                            <Link
                                                href={`/characters/${character.slug}`}
                                                aria-label={`Подробнее о персонаже ${character.name}`}
                                                className="block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-4 focus-visible:ring-offset-background"
                                            >
                                                {/* Image */}
                                                <div className="relative aspect-[4/5] overflow-hidden bg-muted">
                                                    {character.preview_image ? (
                                                        <img
                                                            src={`/storage/${character.preview_image}`}
                                                            alt={`${character.name} — авторский коллекционный персонаж DropZeroStudio`}
                                                            loading={index < 3 ? 'eager' : 'lazy'}
                                                            decoding="async"
                                                            className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.035] motion-reduce:transition-none"
                                                        />
                                                    ) : (
                                                        <div className="flex h-full items-center justify-center">
                                                            <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-muted-foreground">
                                                                Image unavailable
                                                            </span>
                                                        </div>
                                                    )}

                                                    <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-80" />

                                                    <div className="absolute inset-x-0 bottom-0 flex items-end justify-between p-5 sm:p-6">
                                                        <div className="flex items-center gap-2">
                                                            <span
                                                                className={`h-1.5 w-1.5 rounded-full ${character.status === 'В продаже'
                                                                    ? 'bg-primary'
                                                                    : 'bg-white/50'
                                                                    }`}
                                                            />

                                                            <span className="font-mono text-[10px] uppercase tracking-[0.16em] text-white">
                                                                {character.status}
                                                            </span>
                                                        </div>

                                                        <span className="flex h-10 w-10 items-center justify-center rounded-full border border-white/40 text-white transition-all duration-300 group-hover:border-primary group-hover:bg-primary">
                                                            <ArrowUpRight
                                                                size={17}
                                                                strokeWidth={1.5}
                                                            />
                                                        </span>
                                                    </div>
                                                </div>

                                                {/* Information */}
                                                <div className="mt-5">
                                                    <div className="flex items-start justify-between gap-4">
                                                        <h2 className="text-2xl font-semibold tracking-tight transition-colors duration-300 group-hover:text-primary sm:text-3xl">
                                                            {character.name}
                                                        </h2>

                                                        <span className="pt-1 font-mono text-xs tabular-nums text-muted-foreground">
                                                            {String(index + 1).padStart(2, '0')}
                                                        </span>
                                                    </div>

                                                    {character.description && (
                                                        <p className="mt-3 line-clamp-2 max-w-md text-sm leading-6 text-muted-foreground">
                                                            {character.description}
                                                        </p>
                                                    )}

                                                    <div className="mt-5 flex items-center justify-between border-t border-border pt-4">
                                                        <span className="font-mono text-[10px] uppercase tracking-[0.15em] text-muted-foreground">
                                                            {character.drops_count}{' '}
                                                            {character.drops_count} {getDropLabel(character.drops_count)}
                                                        </span>

                                                        <span className="font-mono text-[10px] uppercase tracking-[0.15em] text-muted-foreground transition-colors group-hover:text-primary">
                                                            Исследовать
                                                        </span>
                                                    </div>
                                                </div>
                                            </Link>
                                        </article>
                                    </Reveal>
                                ))}
                            </div>
                        ) : (
                            <div className="border-y border-border py-24 text-center">
                                <p className="text-2xl font-semibold tracking-tight">
                                    Коллекция формируется.
                                </p>

                                <p className="mt-3 text-sm text-muted-foreground">
                                    Новые персонажи появятся здесь позже.
                                </p>
                            </div>
                        )}
                    </section>
                    <Moodboard />
                </main>

                <Footer />
            </div>
        </>
    )
}
