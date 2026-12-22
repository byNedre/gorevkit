<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable)
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject(__('E-posta adresini doğrula'))
            ->greeting(__('Merhaba :n,', ['n' => $notifiable->name]))
            ->line(__(':s hesabını etkinleştirmek için aşağıdaki düğmeye tıkla.', ['s' => setting('site_name')]))
            ->action(__('E-postamı doğrula'), $url)
            ->line(__('Bu kaydı sen yapmadıysan bu e-postayı yok sayabilirsin.'))
            ->salutation(setting('site_name'));
    }
}
