import { Head } from '@inertiajs/react'

import { AdminNav } from '@/components/admin/admin-nav'
import { SkinHeader } from '@/components/admin/skins/skin-header'
import { SkinStats } from '@/components/admin/skins/skin-stats'
import { SkinTable } from '@/components/admin/skins/skin-table'

import MainLayout from '@/layouts/MainLayout'

import type {
    PageProps,
    PaginatedData,
    Skin,
    SkinStats as SkinStatsType,
} from '@/types/index'

interface SkinFilters {
    search: string
    status: 'all' | 'active' | 'inactive' | 'deleted'
}

export default function CollectionsPage({
    skins,
    stats,
    filters,
}: PageProps<{
    skins: PaginatedData<Skin>
    stats: SkinStatsType
    filters: SkinFilters
}>) {
    return (
        <MainLayout>
            <Head title="Скины" />

            <main className="min-h-screen bg-background">
                <AdminNav />

                <div className="space-y-8 p-6 lg:p-8">
                    <SkinHeader />

                    <SkinStats
                        total={stats.total}
                        active={stats.active}
                        inactive={stats.inactive}
                        deleted={stats.deleted}
                    />

                    <SkinTable
                        skins={skins}
                        filters={filters}
                    />
                </div>
            </main>
        </MainLayout>
    )
}
