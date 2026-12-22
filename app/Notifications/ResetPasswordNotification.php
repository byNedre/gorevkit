<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable)
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));

        return (new MailMessage)
            ->subject(__('Şifre sıfırlama'))
            ->greeting(__('Merhaba :n,', ['n' => $notifiable->name]))
            ->line(__('Hesabın için şifre sıfırlama isteği aldık.'))
            ->action(__('Şifremi sıfırla'), $url)
            ->line(__('Bu bağlantı :m dakika geçerlidir.', ['m' => config('auth.passwords.users.expire')]))
            ->line(__('Bu isteği sen yapmadıysan bir şey yapmana gerek yok.'))
            ->salutation(setting('site_name'));
    }
}
