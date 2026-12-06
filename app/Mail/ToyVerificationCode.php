<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ToyVerificationCode extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Создаёт письмо с кодом подтверждения фигурки.
     *
     * @param string $code Код подтверждения, отправляемый пользователю.
     */
    public function __construct(
        public string $code,
    ) {
    }

    /**
     * Настраивает тему и шаблон электронного письма.
     */
    public function build(): static
    {
        return $this
            ->subject('Код подтверждения DropZero Studio')
            ->view('emails.toy-verification-code');
    }
}