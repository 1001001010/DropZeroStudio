
import { ToyNav } from '@/components/toy-nav'
import { CharacterCarousel } from '@/components/profile/character-carousel'
// import { CollectionMap } from '@/components/profile/collect  on-map'
import MainLayout from '@/layouts/MainLayout'
import { Footer } from '@/components/welcome/final-cta'
import { CollectorActivity } from '@/components/profile/collector-activity'
import { CollectorHistoryEvent } from '@/types'
import { Head } from '@inertiajs/react'

interface Skin {
    name: string
    description: string | null
    model_path: string | null
    primary_color: string | null
    secondary_color: string | null
    accent_color: string | null
}

interface Drop {
    name: string
    edition_size: number
    price: string | number
    skin: Skin
}

interface Toy {
    id: number
    code: string
    number: number
    claimed_at: string | null
    drop: Drop
}

interface Props {
    toys: Toy[]
    activeToyCode: string
    history: CollectorHistoryEvent[]
}

export default function ToyPage({ toys, activeToyCode, history }: Props) {
    return (
        <MainLayout>
            <Head title="Моя коллекция | DropZeroStudio">
                <meta
                    head-key="description"
                    name="description"
                    content="Личная коллекция DropZeroStudio. Управляй своими коллекционными фигурками, проверяй подлинность экземпляров и отслеживай историю коллекции."
                />

                <meta
                    head-key="robots"
                    name="robots"
                    content="noindex, nofollow, noarchive"
                />
            </Head>
            <main className="min-h-dvh bg-[#050505] text-white">
                <ToyNav />

                <div className="w-full px-2 md:px-2">
                    <CharacterCarousel
                        toys={toys}
                        activeToyCode={activeToyCode}
                    />
                </div>


                <CollectorActivity history={history} />

                {/* <CollectionMap /> */}
                <Footer />
            </main>
        </MainLayout>
    )
}
