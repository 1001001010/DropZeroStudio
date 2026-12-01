
import { useEffect, type ReactNode } from 'react'
import { usePage } from '@inertiajs/react'

import { Toaster } from '@/components/ui/sonner'
import { toast } from "@/components/ui/toast"

import type { MainLayoutPageProps } from '@/types'

interface MainLayoutProps {
    children: ReactNode
}

/**
 * Основной layout приложения.
 *
 * Не задаёт глобальных стилей, размеров, отступов или оформления.
 * Используется только для отображения содержимого страницы
 * и глобальных уведомлений Laravel.
 */
export default function MainLayout({ children }: MainLayoutProps) {
    const { flash } = usePage<MainLayoutPageProps>().props

    /**
     * Обрабатываем flash-уведомления, переданные Laravel.
     */
    useEffect(() => {
        if (flash?.success) {
            toast.add({
                title: "Успешно",
                description: `${flash?.success}`,
            })
        }

        if (flash?.error) {
            toast.add({
                title: "Ошибка",
                description: `${flash?.error}`,
            })
        }
    }, [flash?.success, flash?.error])

    return (
        <>
            {children}

            <Toaster />
        </>
    )
}
