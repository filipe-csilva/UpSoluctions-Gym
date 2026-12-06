<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public readonly string $token)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $resetPath = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false);
        $url = rtrim((string) config('app.url'), '/').'/'.ltrim($resetPath, '/');

        return (new MailMessage)
            ->view('emails.password-action', [
                'title' => 'Redefinir sua senha',
                'greeting' => 'Olá, '.$notifiable->name.'!',
                'intro' => 'Recebemos uma solicitação para redefinir a senha da sua conta GymControl.',
                'actionText' => 'Redefinir minha senha',
                'url' => $url,
                'expires' => config('auth.passwords.users.expire'),
                'securityText' => 'Se você não solicitou essa alteração, ignore este e-mail. Sua senha permanecerá a mesma.',
            ])
            ->subject('Redefinição de senha | GymControl')
            ->greeting('Olá, '.$notifiable->name.'!')
            ->line('Recebemos uma solicitação para redefinir a senha da sua conta GymControl.')
            ->line('Clique no botão abaixo para criar uma nova senha. Este link expira em '.config('auth.passwords.users.expire').' minutos.')
            ->action('Redefinir minha senha', $url)
            ->line('Se você não solicitou essa alteração, ignore este e-mail. Sua senha permanecerá a mesma.')
            ->salutation('Atenciosamente, equipe GymControl.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
