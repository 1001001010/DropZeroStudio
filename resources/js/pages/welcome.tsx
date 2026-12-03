
import { Head, usePage } from '@inertiajs/react'

import { Collection } from '@/components/welcome/collection'
import { FinalCta, Footer } from '@/components/welcome/final-cta'
import { Hero } from '@/components/welcome/hero'
import { Limited } from '@/components/welcome/limited'
import { Philosophy } from '@/components/welcome/philosophy'
import { SectionProgress } from '@/components/welcome/section-progress'
import { SiteNav } from '@/components/welcome/site-nav'
import { Specs } from '@/components/welcome/specs'

import MainLayout from '@/layouts/MainLayout'

import type { WelcomePageProps } from '@/types'

/**
 * Главная страница.
 *
 * Собирает секции лендинга и передаёт статистику из Laravel.
 */
export default function Page() {
    const { stats, latestDrop, characters } = usePage<WelcomePageProps>().props

    const siteDescription =
        'DropZeroStudio — авторские коллекционные персонажи, вдохновлённые мифологией, религией и мистическими образами. Уникальный дизайн и лимитированные коллекционные выпуски.'

    const structuredData = {
        '@context': 'https://schema.org',
        '@graph': [
            {
                '@type': 'Organization',
                '@id': '#organization',
                name: 'DropZeroStudio',
                description:
                    'Бренд авторских коллекционных персонажей, вдохновлённых мифологией, религией и мистическими представлениями человечества.',
            },
            {
                '@type': 'WebSite',
                '@id': '#website',
                name: 'DropZeroStudio',
                description:
                    'Пространство авторских коллекционных персонажей, объединяющее образы из мифологии, религии и мистических представлений человечества.',
                inLanguage: 'ru-RU',
                publisher: {
                    '@id': '#organization',
                },
            },
        ],
    }


    return (
        <MainLayout>
            <Head>
                <title>
                    DropZeroStudio — коллекционные персонажи и авторский дизайн
                </title>

                <meta
                    head-key="description"
                    name="description"
                    content={siteDescription}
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
                    content="DropZeroStudio — коллекционные персонажи и авторский дизайн"
                />
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={siteDescription}
                />

                <meta
                    head-key="twitter:card"
                    name="twitter:card"
                    content="summary_large_image"
                />
                <meta
                    head-key="twitter:title"
                    name="twitter:title"
                    content="DropZeroStudio — коллекционные персонажи"
                />
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={siteDescription}
                />

                <script type="application/ld+json">
                    {JSON.stringify(structuredData)}
                </script>
            </Head>

            <main className="relative min-h-screen overflow-hidden bg-background text-foreground">
                <SiteNav />
                <SectionProgress />

                <Hero />
                <Philosophy />
                <Limited drop={latestDrop} />
                <Collection characters={characters} />
                <Specs stats={stats} />

                <FinalCta />
                <Footer />
            </main>
        </MainLayout>
    )
}
