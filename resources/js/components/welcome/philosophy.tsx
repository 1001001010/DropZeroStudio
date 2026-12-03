
import { Award, Package, Star } from 'lucide-react'

import { Reveal } from '@/components/reveal'
import type { PhilosophyFeature } from '@/types'

// Данные преимуществ отделены от представления компонента.
const features: PhilosophyFeature[] = [
    {
        icon: Star,
        title: 'Переосмысление образов',
        description:
            'Мифология, религиозные традиции и мистические представления становятся основой для самостоятельных авторских интерпретаций.',
    },
    {
        icon: Award,
        title: 'Характер каждого героя',
        description:
            'Внешность, цветовая палитра и детали исполнения формируют индивидуальный облик каждого персонажа.',
    },
    {
        icon: Package,
        title: 'Продуманный дизайн',
        description:
            'Внимание к пропорциям, фактурам и деталям помогает перенести авторскую задумку в физическое коллекционное изделие.',
    },
]

const labels = ['Собственная интерпретация', 'Внимание к деталям'] as const

export function Philosophy() {
    return (
        <section
            id="philosophy"
            aria-labelledby="philosophy-title"
            className="relative scroll-mt-20 border-t border-border py-28"
        >
            <div className="mx-auto max-w-7xl px-6">
                <div className="grid grid-cols-1 gap-16 lg:grid-cols-[0.9fr_1.1fr]">
                    {/* Вводная часть секции */}
                    <Reveal>
                        <div>
                            <p className="font-mono text-xs uppercase tracking-[0.2em] text-primary">
                                / Философия
                            </p>

                            <h2
                                id="philosophy-title"
                                className="mt-5 text-balance text-4xl font-bold leading-tight tracking-tight sm:text-5xl"
                            >
                                Мифология, религия и мистика в авторских образах.
                            </h2>

                            <div className="mt-8 flex flex-wrap gap-3">
                                {labels.map((label) => (
                                    <span
                                        key={label}
                                        className="rounded-full border border-border bg-card px-4 py-2 font-mono text-xs uppercase tracking-widest text-muted-foreground"
                                    >
                                        {label}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </Reveal>

                    {/* Особенности бренда */}
                    <ul className="flex flex-col divide-y divide-border border-y border-border">
                        {features.map((feature, index) => {
                            const Icon = feature.icon

                            return (
                                <Reveal
                                    as="li"
                                    key={feature.title}
                                    delay={index * 90}
                                >
                                    <div className="flex items-start gap-6 py-7">
                                        <span
                                            aria-hidden="true"
                                            className="mt-1 flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-border text-primary"
                                        >
                                            <Icon className="h-5 w-5" />
                                        </span>

                                        <div className="min-w-0">
                                            <h3 className="text-xl font-medium">
                                                {feature.title}
                                            </h3>

                                            <p className="mt-1.5 max-w-md leading-relaxed text-muted-foreground">
                                                {feature.description}
                                            </p>
                                        </div>

                                        <span
                                            aria-hidden="true"
                                            className="ml-auto shrink-0 font-mono text-xs text-muted-foreground"
                                        >
                                            0{index + 1}
                                        </span>
                                    </div>
                                </Reveal>
                            )
                        })}
                    </ul>
                </div>
            </div>
        </section>
    )
}
