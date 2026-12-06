<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordSetupNotification extends Notification implements ShouldQueue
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
                'title' => 'Ative seu acesso',
                'greeting' => 'Olá, '.$notifiable->name.'!',
                'intro' => 'Seu acesso ao GymControl foi criado com sucesso. Defina sua senha para começar.',
                'actionText' => 'Definir minha senha',
                'url' => $url,
                'expires' => config('auth.passwords.users.expire'),
                'securityText' => 'Se você não esperava receber este convite, entre em contato com a administração da academia.',
            ])
            ->subject('Defina sua senha | GymControl')
            ->greeting('Olá, '.$notifiable->name.'!')
            ->line('Seu acesso ao GymControl foi criado com sucesso.')
            ->line('Para começar, clique no botão abaixo e defina sua senha pessoal. Este link expira em '.config('auth.passwords.users.expire').' minutos.')
            ->action('Definir minha senha', $url)
            ->line('Se você não esperava receber este convite, entre em contato com a administração da academia.')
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
