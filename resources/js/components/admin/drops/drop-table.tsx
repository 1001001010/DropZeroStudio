
import { useEffect, useRef, useState } from 'react'
import { Link, router } from '@inertiajs/react'

import {
    CalendarDays,
    MoreHorizontal,
    Package,
} from 'lucide-react'

import { EditDropDialog } from '@/components/admin/drops/update-drop-dialog'

import { Button } from '@/components/ui/button'
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card'
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'

import type { Drop, Skin } from '@/types'

type PaginationLink = {
    url: string | null
    label: string
    active: boolean
}

type PaginatedDrops = {
    data: Drop[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
    links: PaginationLink[]
}

type DropTableProps = {
    drops: PaginatedDrops
    skins: Skin[]
    filters: {
        search: string
        status: string
    }
}

export function DropTable({
    drops,
    skins,
    filters,
}: DropTableProps) {
    const [search, setSearch] = useState(filters.search ?? '')
    const [statusFilter, setStatusFilter] = useState(
        filters.status ?? 'all',
    )

    const isInitialRender = useRef(true)

    /**
     * Отправляет параметры поиска и фильтрации на сервер.
     */
    useEffect(() => {
        if (isInitialRender.current) {
            isInitialRender.current = false

            return
        }

        const timeout = window.setTimeout(() => {
            router.get(
                route('admin.drops.index'),
                {
                    search,
                    status: statusFilter,
                    page: 1,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            )
        }, 300)

        return () => window.clearTimeout(timeout)
    }, [search, statusFilter])

    const hasFilters =
        search.trim() !== '' || statusFilter !== 'all'

    return (
        <Card className="overflow-hidden">
            <CardHeader className="border-b bg-muted/20 px-6 py-5">
                <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <CardTitle className="text-lg">
                            Все дропы
                        </CardTitle>

                        <p className="mt-1 text-sm text-muted-foreground">
                            {drops.from ?? 0}–{drops.to ?? 0} из {drops.total}
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 sm:flex-row">
                        <input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Поиск дропа..."
                            className="h-9 rounded-md border bg-background px-3 text-sm outline-none focus:ring-2 focus:ring-ring"
                        />

                        <select
                            value={statusFilter}
                            onChange={(event) =>
                                setStatusFilter(event.target.value)
                            }
                            className="h-9 rounded-md border bg-background px-3 text-sm outline-none"
                        >
                            <option value="all">Все дропы</option>
                            <option value="active">В продаже</option>
                            <option value="upcoming">Ожидаются</option>
                            <option value="completed">Завершённые</option>
                            <option value="deleted">Удалённые</option>
                        </select>
                    </div>
                </div>
            </CardHeader>

            <CardContent className="p-0">
                <div className="overflow-x-auto">
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted/20 hover:bg-muted/20">
                                <TableHead className="h-11 pl-6">
                                    Дроп
                                </TableHead>

                                <TableHead className="h-11">
                                    Скин
                                </TableHead>

                                <TableHead className="h-11">
                                    Тираж
                                </TableHead>

                                <TableHead className="h-11">
                                    Цена
                                </TableHead>

                                <TableHead className="h-11">
                                    Период шитья
                                </TableHead>

                                <TableHead className="h-11">
                                    Период продаж
                                </TableHead>

                                <TableHead className="h-11">
                                    Статус
                                </TableHead>

                                <TableHead className="h-11">
                                    Действия
                                </TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {drops.data.length > 0 ? (
                                drops.data.map((drop) => (
                                    <DropRow
                                        key={drop.id}
                                        drop={drop}
                                        skins={skins}
                                    />
                                ))
                            ) : (
                                <TableRow>
                                    <TableCell
                                        colSpan={8}
                                        className="h-56"
                                    >
                                        <div className="flex flex-col items-center justify-center text-center">
                                            <div className="mb-4 flex size-12 items-center justify-center rounded-full bg-muted">
                                                <Package className="size-5 text-muted-foreground" />
                                            </div>

                                            <p className="font-medium">
                                                Дропы не найдены
                                            </p>

                                            <p className="mt-1 text-sm text-muted-foreground">
                                                {hasFilters
                                                    ? 'Попробуйте изменить параметры поиска или фильтра'
                                                    : 'Создайте свой первый дроп'}
                                            </p>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>

                {drops.last_page > 1 && (
                    <div className="flex flex-col gap-3 border-t px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-sm text-muted-foreground">
                            Страница {drops.current_page} из {drops.last_page}
                        </p>

                        <div className="flex flex-wrap items-center gap-1">
                            {drops.links.map((link, index) => {
                                const label = link.label
                                    .replace('&laquo;', '‹')
                                    .replace('&raquo;', '›')

                                if (!link.url) {
                                    return (
                                        <Button
                                            key={index}
                                            variant="outline"
                                            size="sm"
                                            disabled
                                            className="min-w-9"
                                        >
                                            <span
                                                dangerouslySetInnerHTML={{
                                                    __html: label,
                                                }}
                                            />
                                        </Button>
                                    )
                                }

                                return (
                                    <Button
                                        key={index}
                                        asChild
                                        variant={link.active ? 'default' : 'outline'}
                                        size="sm"
                                        className="min-w-9"
                                    >
                                        <Link
                                            href={link.url}
                                            preserveState
                                            preserveScroll
                                            replace
                                        >
                                            <span
                                                dangerouslySetInnerHTML={{
                                                    __html: label,
                                                }}
                                            />
                                        </Link>
                                    </Button>
                                )
                            })}
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    )
}

function DropRow({
    drop,
    skins,
}: {
    drop: Drop
    skins: Skin[]
}) {
    const isDeleted = Boolean(drop.deleted_at)
    const status = getDropStatus(drop)

    const formatDate = (date: string | null) => {
        if (!date) return 'Не указана'

        return new Date(date).toLocaleDateString('ru-RU', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        })
    }

    return (
        <TableRow
            className={`group transition-colors ${isDeleted
                ? 'bg-destructive/[0.03] hover:bg-destructive/[0.06]'
                : 'hover:bg-muted/40'
                }`}
        >
            <TableCell className="min-w-[180px]">
                <div className="flex min-w-0 items-center gap-3">
                    <div className="min-w-0">
                        <p
                            className={`truncate font-medium ${isDeleted ? 'text-muted-foreground' : ''
                                }`}
                        >
                            {drop.name || 'Без названия'}
                        </p>

                        <p className="mt-1 whitespace-nowrap text-xs text-muted-foreground">
                            DROP #{drop.id}
                        </p>
                    </div>
                </div>
            </TableCell>

            <TableCell className="min-w-[170px]">
                <div className="flex min-w-0 items-center gap-3">
                    {drop.skin?.preview_image ? (
                        <img
                            src={`/storage/${drop.skin.preview_image}`}
                            alt={drop.skin.name}
                            className="size-9 shrink-0 rounded-lg border object-cover"
                        />
                    ) : (
                        <div className="flex size-9 shrink-0 items-center justify-center rounded-lg border bg-muted">
                            <Package className="size-4 text-muted-foreground" />
                        </div>
                    )}

                    <span className="truncate font-medium">
                        {drop.skin?.name ?? 'Неизвестный скин'}
                    </span>
                </div>
            </TableCell>

            <TableCell className="whitespace-nowrap">
                <span className="font-medium tabular-nums">
                    {new Intl.NumberFormat('ru-RU').format(drop.edition_size)} шт.
                </span>
            </TableCell>

            <TableCell className="whitespace-nowrap">
                <span className="font-medium tabular-nums">
                    {formatCurrency(Number(drop.price))}
                </span>
            </TableCell>

            <TableCell className="min-w-[155px]">
                <div className="flex flex-col gap-1 text-xs">
                    <div className="flex items-center gap-1.5 whitespace-nowrap">
                        <CalendarDays className="size-3.5 shrink-0 text-muted-foreground" />
                        <span>{formatDate(drop.production_started_at)}</span>
                    </div>

                    <span className="whitespace-nowrap pl-5 text-muted-foreground">
                        до {formatDate(drop.production_completed_at)}
                    </span>
                </div>
            </TableCell>

            <TableCell className="min-w-[155px]">
                <div className="flex flex-col gap-1 text-xs">
                    <div className="flex items-center gap-1.5 whitespace-nowrap">
                        <CalendarDays className="size-3.5 shrink-0 text-muted-foreground" />
                        <span>{formatDate(drop.sale_started_at)}</span>
                    </div>

                    <span className="whitespace-nowrap pl-5 text-muted-foreground">
                        до {formatDate(drop.sale_ended_at)}
                    </span>
                </div>
            </TableCell>

            <TableCell className="whitespace-nowrap">
                <DropStatusBadge status={status} />
            </TableCell>


            <TableCell className="w-12 whitespace-nowrap pr-6">
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 opacity-60 transition-opacity hover:opacity-100 group-hover:opacity-100"
                        >
                            <MoreHorizontal className="size-4" />
                        </Button>
                    </DropdownMenuTrigger>

                    <DropdownMenuContent align="end" className="w-52">
                        {!isDeleted && (
                            <>
                                <EditDropDialog
                                    drop={drop}
                                    skins={skins}
                                />

                                <DropdownMenuSeparator />
                            </>
                        )}
                    </DropdownMenuContent>
                </DropdownMenu>
            </TableCell>
        </TableRow>
    )
}

type DropStatus =
    | 'active'
    | 'upcoming'
    | 'completed'
    | 'draft'
    | 'deleted'

function getDropStatus(drop: Drop): DropStatus {
    if (drop.deleted_at) return 'deleted'

    if (!drop.sale_started_at) return 'draft'

    const today = new Date()
    today.setHours(0, 0, 0, 0)

    const start = new Date(`${drop.sale_started_at}T00:00:00`)

    if (start > today) return 'upcoming'

    if (drop.sale_ended_at) {
        const end = new Date(`${drop.sale_ended_at}T23:59:59`)

        if (end < new Date()) return 'completed'
    }

    return 'active'
}

function DropStatusBadge({
    status,
}: {
    status: DropStatus
}) {
    const variants: Record<
        DropStatus,
        { label: string; className: string }
    > = {
        active: {
            label: 'В продаже',
            className: 'bg-emerald-500/10 text-emerald-500',
        },
        upcoming: {
            label: 'Ожидается',
            className: 'bg-blue-500/10 text-blue-500',
        },
        completed: {
            label: 'Завершён',
            className: 'bg-orange-500/10 text-orange-500',
        },
        draft: {
            label: 'Не запущен',
            className: 'bg-muted text-muted-foreground',
        },
        deleted: {
            label: 'Удалён',
            className: 'bg-destructive/10 text-destructive',
        },
    }

    const variant = variants[status]

    return (
        <span
            className={`inline-flex items-center rounded-md px-2.5 py-1 text-xs font-medium ${variant.className}`}
        >
            {variant.label}
        </span>
    )
}

function formatCurrency(value: number) {
    return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        maximumFractionDigits: 0,
    }).format(value)
}
