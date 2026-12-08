
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type ClipboardEvent,
    type KeyboardEvent,
} from 'react'

import type { EmailVerificationCode } from '@/types'

const CODE_LENGTH = 6
const INITIAL_SECONDS = 300

const EMPTY_CODE: EmailVerificationCode = ['', '', '', '', '', '']

interface UseEmailCodeOptions {
    enabled: boolean
}

export function useEmailCode({ enabled }: UseEmailCodeOptions) {
    const [code, setCode] = useState<EmailVerificationCode>([
        ...EMPTY_CODE,
    ])

    const [seconds, setSeconds] = useState(INITIAL_SECONDS)

    const inputRefs = useRef<(HTMLInputElement | null)[]>([])

    const codeValue = code.join('')
    const isComplete = code.every(Boolean)

    const formattedTime = `${Math.floor(seconds / 60)
        .toString()
        .padStart(2, '0')}:${(seconds % 60)
            .toString()
            .padStart(2, '0')}`

    const setInputRef = useCallback(
        (index: number, element: HTMLInputElement | null) => {
            inputRefs.current[index] = element
        },
        [],
    )

    const focusInput = useCallback((index: number) => {
        inputRefs.current[index]?.focus()
    }, [])

    /**
     * Очищает введённый код и запускает новый
     * пятиминутный период действия.
     */
    const resetCode = useCallback(() => {
        setCode([...EMPTY_CODE])
        setSeconds(INITIAL_SECONDS)
    }, [])

    /**
     * Завершает текущий период действия кода.
     * Используется, когда сервер сообщил, что код удалён
     * или попытки подтверждения исчерпаны.
     */
    const expireCode = useCallback(() => {
        setCode([...EMPTY_CODE])
        setSeconds(0)
    }, [])

    /**
     * Перезапускает только таймер.
     */
    const restartTimer = useCallback(() => {
        setSeconds(INITIAL_SECONDS)
    }, [])

    const handleChange = useCallback(
        (index: number, value: string) => {
            const digit = value.replace(/\D/g, '').slice(-1)

            setCode((current) => {
                const next = [...current] as EmailVerificationCode

                next[index] = digit

                return next
            })

            if (digit && index < CODE_LENGTH - 1) {
                focusInput(index + 1)
            }
        },
        [focusInput],
    )

    const handleKeyDown = useCallback(
        (
            event: KeyboardEvent<HTMLInputElement>,
            index: number,
        ) => {
            if (event.key === 'ArrowLeft' && index > 0) {
                event.preventDefault()
                focusInput(index - 1)
                return
            }

            if (event.key === 'ArrowRight' && index < CODE_LENGTH - 1) {
                event.preventDefault()
                focusInput(index + 1)
                return
            }

            if (
                event.key === 'Backspace' &&
                !event.currentTarget.value &&
                index > 0
            ) {
                event.preventDefault()
                focusInput(index - 1)
            }
        },
        [focusInput],
    )

    const handlePaste = useCallback(
        (event: ClipboardEvent<HTMLInputElement>) => {
            event.preventDefault()

            const digits = event.clipboardData
                .getData('text')
                .replace(/\D/g, '')
                .slice(0, CODE_LENGTH)

            if (!digits) {
                return
            }

            const next = [...EMPTY_CODE] as EmailVerificationCode

            digits.split('').forEach((digit, index) => {
                next[index] = digit
            })

            setCode(next)

            focusInput(Math.min(digits.length, CODE_LENGTH - 1))
        },
        [focusInput],
    )

    // Обратный отсчёт активен только на открытом шаге подтверждения.
    useEffect(() => {
        if (!enabled || seconds <= 0) {
            return
        }

        const timer = window.setInterval(() => {
            setSeconds((current) => Math.max(0, current - 1))
        }, 1000)

        return () => {
            window.clearInterval(timer)
        }
    }, [enabled, seconds > 0])

    // Фокусируем первое поле при открытии шага подтверждения.
    useEffect(() => {
        if (!enabled) {
            return
        }

        const timer = window.setTimeout(() => {
            focusInput(0)
        }, 100)

        return () => {
            window.clearTimeout(timer)
        }
    }, [enabled, focusInput])

    return {
        code,
        codeValue,
        isComplete,
        seconds,
        formattedTime,
        setInputRef,
        handleChange,
        handleKeyDown,
        handlePaste,
        resetCode,
        expireCode,
        restartTimer,
    }
}
