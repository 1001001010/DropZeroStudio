
import { useEffect, type ReactNode } from 'react'
import { usePage } from '@inertiajs/react'

// import { Toaster } from '@/components/ui/sonner'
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
    const { msg } = usePage<MainLayoutPageProps>().props
    console.log('msg', msg)


    /**
     * Обрабатываем flash-уведомления, переданные Laravel.
     */
    useEffect(() => {
        if (msg) {
            toast.add({
                title: msg.title,
            })
        }
    }, [msg])


    return (
        <>
            {children}

            {/* <Toaster /> */}
        </>
    )
}
