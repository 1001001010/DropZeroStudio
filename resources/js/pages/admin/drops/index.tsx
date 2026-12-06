
import { Head } from '@inertiajs/react'

import { AdminNav } from '@/components/admin/admin-nav'
import { DropHeader } from '@/components/admin/drops/drop-header'
import { DropStats } from '@/components/admin/drops/drop-stats'
import { DropTable } from '@/components/admin/drops/drop-table'
import MainLayout from '@/layouts/MainLayout'

import type {
    Drop,
    Skin,
    PageProps,
    DropStats as DropStatsType,
} from '@/types'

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

type DropPageProps = PageProps<{
    drops: PaginatedDrops
    skins: Skin[]
    stats: DropStatsType
    filters: {
        search: string
        status: string
    }
}>

export default function DropPage({
    drops,
    skins,
    stats,
    filters,
}: DropPageProps) {
    return (
        <MainLayout>
            <Head title="Дропы" />

            <main className="min-h-screen bg-background">
                <AdminNav />

                <div className="space-y-8 p-6 lg:p-8">
                    <DropHeader skins={skins} />

                    <DropStats
                        total={stats.total}
                        active={stats.active}
                        totalQuantity={stats.totalQuantity}
                        potentialRevenue={stats.potentialRevenue}
                    />

                    <DropTable
                        drops={drops}
                        skins={skins}
                        filters={filters}
                    />
                </div>
            </main>
        </MainLayout>
    )
}
