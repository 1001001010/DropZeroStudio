/**
 * Получает CSRF-токен Laravel из cookie.
 */
export function getCsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((item) => item.startsWith('XSRF-TOKEN='))

    if (!cookie) {
        return ''
    }

    return decodeURIComponent(
        cookie.substring('XSRF-TOKEN='.length),
    )
}
