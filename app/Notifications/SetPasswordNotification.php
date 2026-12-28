<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur kata sandi akun member Omakase Insight')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Akun member Omakase Insight kamu sudah dibuat. Atur kata sandi pertama lewat tombol di bawah, lalu masuk dengan email ini.')
            ->action('Atur kata sandi', $this->url($notifiable))
            ->line("Tautan berlaku {$minutes} menit. Kalau sudah lewat, minta owner mengirim ulang tautannya.")
            ->salutation('Salam, Omakase Insight');
    }

    public function url(object $notifiable): string
    {
        return route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
