
import type { ToyInfoPanelProps } from '@/types'

export function ToyInfoPanel({
    code,
    name,
    description,
    series,
    edition,
    purchaseDate,
    price,
    primaryColor,
    secondaryColor,
    accentColor,
}: ToyInfoPanelProps) {
    const formattedPrice = price != null
        ? new Intl.NumberFormat('ru-RU', {
            style: 'currency',
            currency: 'RUB',
            maximumFractionDigits: 0,
        }).format(Number(price))
        : null

    const palette = [
        { label: 'Основной', color: primaryColor },
        { label: 'Дополнительный', color: secondaryColor },
        { label: 'Акцентный', color: accentColor },
    ].filter(
        (item): item is { label: string; color: string } => Boolean(item.color),
    )

    return (
        <div className="flex flex-col gap-7 text-white">
            {/* Персонаж */}
            <div className="flex flex-col gap-5">
                <div className="flex items-center justify-between gap-3">
                    <span className="font-mono text-[10px] uppercase tracking-[0.22em] text-white/40">
                        Коллекция DropZeroStudio
                    </span>

                    <span className="flex shrink-0 items-center gap-2 font-mono text-[10px] uppercase tracking-wider text-green-400">
                        <span className="size-1.5 rounded-full bg-green-400" />
                        Подлинность подтверждена
                    </span>
                </div>

                <div className="flex flex-col gap-3">
                    <span className="w-fit border border-[var(--toy-accent)]/50 bg-[var(--toy-accent)]/10 px-3 py-1.5 font-mono text-[11px] tracking-wider text-[var(--toy-accent)]">
                        {code}
                    </span>

                    <h1 className="text-4xl font-semibold uppercase leading-[0.95] tracking-tight text-balance md:text-5xl">
                        {name}
                    </h1>

                    {description && (
                        <p className="max-w-lg text-sm leading-relaxed text-white/55">
                            {description}
                        </p>
                    )}
                </div>
            </div>

            {/* Номер экземпляра */}
            <div className="relative overflow-hidden border-y border-white/10 py-5">
                <div className="pointer-events-none absolute -right-4 -top-8 select-none font-mono text-8xl font-bold tracking-tighter text-white/[0.025]">
                    №
                </div>

                <div className="relative flex items-end justify-between gap-4">
                    <div className="flex flex-col gap-2">
                        <span className="font-mono text-[10px] uppercase tracking-[0.2em] text-white/40">
                            Экземпляр коллекции
                        </span>

                        <span className="font-mono text-3xl font-medium tracking-tight tabular-nums md:text-4xl">
                            {edition}
                        </span>
                    </div>

                    <span className="pb-1 font-mono text-[10px] uppercase tracking-wider text-white/35">
                        Ограниченный тираж
                    </span>
                </div>
            </div>

            {/* Информация о коллекции */}
            <div className="grid grid-cols-2 gap-x-6 gap-y-5">
                <div className="flex min-w-0 flex-col gap-2">
                    <span className="font-mono text-[10px] uppercase tracking-[0.18em] text-white/40">
                        Коллекция
                    </span>

                    <span className="break-words text-sm font-medium">
                        {series}
                    </span>
                </div>

                {formattedPrice && (
                    <div className="flex min-w-0 flex-col gap-2">
                        <span className="font-mono text-[10px] uppercase tracking-[0.18em] text-white/40">
                            Стоимость
                        </span>

                        <span className="text-sm font-medium">
                            {formattedPrice}
                        </span>
                    </div>
                )}

                <div className="flex min-w-0 flex-col gap-2">
                    <span className="font-mono text-[10px] uppercase tracking-[0.18em] text-white/40">
                        Зарегистрирован
                    </span>

                    <span className="text-sm font-medium">
                        {purchaseDate || 'Не указана'}
                    </span>
                </div>

                <div className="flex min-w-0 flex-col gap-2">
                    <span className="font-mono text-[10px] uppercase tracking-[0.18em] text-white/40">
                        Статус экземпляра
                    </span>

                    <span className="flex items-center gap-2 text-sm font-medium text-green-400">
                        <span className="size-1.5 rounded-full bg-green-400" />
                        Оригинал
                    </span>
                </div>
            </div>

            {/* Цветовая палитра */}
            {palette.length > 0 && (
                <div className="flex flex-col gap-4 border-t border-white/10 pt-5">
                    <span className="font-mono text-[10px] uppercase tracking-[0.22em] text-white/40">
                        Цветовая палитра персонажа
                    </span>

                    <div className="flex gap-3">
                        {palette.map((item) => (
                            <div
                                key={item.label}
                                className="flex min-w-0 flex-1 flex-col gap-2"
                            >
                                <div
                                    className="h-10 w-full border border-white/10"
                                    style={{ backgroundColor: item.color }}
                                    title={`${item.label}: ${item.color}`}
                                />

                                <div className="flex flex-col gap-0.5">
                                    <span className="truncate font-mono text-[9px] uppercase tracking-wider text-white/40">
                                        {item.label}
                                    </span>

                                    <span className="truncate font-mono text-[10px] text-white/75">
                                        {item.color}
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            )}
        </div>
    )
}
