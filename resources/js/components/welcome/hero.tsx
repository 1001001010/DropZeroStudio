
import { Link } from '@inertiajs/react'
import { ArrowUpRight } from 'lucide-react'
import { Suspense, lazy, useEffect, useRef, useState } from 'react'

const Figure3D = lazy(() =>
    import('@/components/figure-3d').then(({ Figure3D }) => ({
        default: Figure3D,
    })),
)

// Путь к публичной 3D-модели.
const HERO_MODEL_PATH = 'skins/models/Model.glb'

const heroDetails = [
    {
        label: 'Материал',
        value: 'Плюш',
    },
    {
        label: 'Тираж',
        value: 'Ограниченный',
    },
    {
        label: 'Паспорт',
        value: 'В комплекте',
    },
] as const

/**
 * Клиентская загрузка 3D-сцены.
 * Не допускает её рендеринга до монтирования React-компонента.
 */
function HeroScene() {
    const containerRef = useRef<HTMLDivElement>(null)
    const [shouldLoad, setShouldLoad] = useState(false)

    useEffect(() => {
        const element = containerRef.current

        if (!element) return

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    setShouldLoad(true)
                    observer.disconnect()
                }
            },
            {
                rootMargin: '200px',
                threshold: 0,
            },
        )

        observer.observe(element)

        return () => observer.disconnect()
    }, [])

    return (
        <div ref={containerRef} className="h-full w-full">
            {shouldLoad ? (
                <Suspense fallback={<HeroSceneFallback />}>
                    <Figure3D modelPath={HERO_MODEL_PATH} />
                </Suspense>
            ) : (
                <HeroSceneFallback />
            )}
        </div>
    )
}

/**
 * Заглушка сохраняет визуальную композицию,
 * пока загружается 3D-модель.
 */
function HeroSceneFallback() {
    return (
        <div
            aria-hidden="true"
            className="flex h-full w-full items-center justify-center"
        >
            <div className="h-48 w-48 rounded-full bg-primary/10 blur-[100px]" />
        </div>
    )
}


function HeroDetails() {
    return (
        <dl className="mt-10 grid grid-cols-2 gap-x-5 gap-y-5 border-t border-border pt-5 sm:mt-12 sm:grid-cols-3 sm:gap-6">
            {heroDetails.map(({ label, value }) => (
                <div key={label} className="min-w-0">
                    <dt className="font-mono text-[10px] uppercase tracking-widest text-muted-foreground sm:text-[11px]">
                        {label}
                    </dt>

                    <dd className="mt-1 text-sm font-medium leading-snug sm:text-base">
                        {value}
                    </dd>
                </div>
            ))}
        </dl>
    )
}


function HeroContent() {
    return (
        <div className="order-2 lg:order-1">
            <div className="inline-flex items-center gap-2 rounded-full border border-border bg-card/50 px-4 py-1.5">
                <span
                    aria-hidden="true"
                    className="h-1.5 w-1.5 rounded-full bg-primary"
                />

                <span className="font-mono text-[11px] uppercase tracking-[0.2em] text-muted-foreground">
                    Авторская серия
                </span>
            </div>

            <h1
                id="hero-title"
                className="mt-6 text-balance text-5xl font-bold leading-[0.92] tracking-tight sm:text-7xl xl:text-8xl"
            >
                Авторские
                <span className="block text-primary">персонажи</span>
                <span className="mt-3 block text-2xl tracking-tight sm:text-3xl">
                    DROPZERO STUDIO
                </span>
            </h1>

            <p className="mt-6 max-w-md text-pretty text-lg leading-relaxed text-muted-foreground">
                DropZeroStudio — коллекция авторских персонажей, вдохновлённых
                мифологией, религией и мистическими представлениями человечества.
                Каждый образ получает собственную интерпретацию, характер и
                визуальное воплощение.
            </p>

            <div className="mt-8 flex flex-col items-stretch gap-5 sm:mt-9 sm:flex-row sm:flex-wrap sm:items-center sm:gap-6">
                <Link
                    href={route('collection.index')}
                    className="group inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary px-7 py-3.5 text-sm font-medium text-primary-foreground transition-transform hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                >
                    Смотреть коллекцию

                    <ArrowUpRight
                        aria-hidden="true"
                        className="h-4 w-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                    />
                </Link>

                <a
                    href="#philosophy"
                    className="inline-flex min-h-10 items-center justify-center font-mono text-xs uppercase tracking-widest text-muted-foreground underline-offset-8 transition-colors hover:text-foreground hover:underline focus-visible:text-foreground focus-visible:underline focus-visible:outline-none"
                >
                    Философия бренда
                </a>
            </div>

            <HeroDetails />
        </div>
    )
}

export function Hero() {
    return (
        <section
            id="home"
            aria-labelledby="hero-title"
            className="relative min-h-screen scroll-mt-20 overflow-hidden pt-20 pb-20 lg:flex lg:items-center lg:py-16"
        >
            {/* Основное декоративное освещение. */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute left-1/2 top-1/2 h-100 w-180 -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary/12 blur-[160px]"
            />

            {/* Фоновый логотип. */}
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-[-4%] select-none text-center text-[26vw] font-bold leading-none tracking-tighter text-foreground/3"
            >
                DROPZERO
            </span>

            <div className="relative z-10 mx-auto grid w-full max-w-7xl grid-cols-1 items-center gap-6 px-4 sm:px-6 lg:grid-cols-[1.05fr_1fr] lg:gap-8">
                <HeroContent />

                {/* 3D-фигурка и подсказка о вращении. */}
                <div className="order-1 flex w-full flex-col lg:order-2">
                    <div className="h-[46vh] min-h-85 w-full lg:h-[76vh]">
                        <HeroScene />
                    </div>

                    <span className="mt-2 text-center font-mono text-[10px] uppercase tracking-widest text-muted-foreground lg:text-right lg:text-[11px]">
                        Вращайте фигурку жестом или мышью
                    </span>
                </div>
            </div>
        </section>
    )
}
