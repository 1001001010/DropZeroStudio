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
 * Главная страница DropZeroStudio.
 *
 * Собирает секции лендинга и передаёт статистику из Laravel.
 */
export default function Page() {
    const { stats } = usePage<WelcomePageProps>().props

    return (
        <MainLayout>
            <Head title="Авторские коллекционные фигурки">
                <meta
                    head-key="description"
                    name="description"
                    content="DropZeroStudio — авторские коллекционные фигурки с уникальными персонажами, вдохновлёнными мифологией, религией и мистическими образами. Оригинальный дизайн и ограниченные коллекции."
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
                    content="DropZeroStudio — авторские коллекционные фигурки"
                />
                <meta
                    head-key="og:description"
                    property="og:description"
                    content="Уникальные коллекционные персонажи, вдохновлённые мифологией, религией и мистическими образами."
                />

                <meta
                    head-key="twitter:card"
                    name="twitter:card"
                    content="summary_large_image"
                />
                <meta
                    head-key="twitter:title"
                    name="twitter:title"
                    content="DropZeroStudio — авторские коллекционные фигурки"
                />
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content="Открой мир авторских коллекционных персонажей DropZeroStudio."
                />
            </Head>
            <main className="relative min-h-screen overflow-hidden bg-background text-foreground">
                <SiteNav />
                <SectionProgress />

                <Hero />
                <Philosophy />
                <Limited />
                <Collection />
                <Specs stats={stats} />

                <FinalCta />
                <Footer />
            </main>
        </MainLayout>
    )
}
