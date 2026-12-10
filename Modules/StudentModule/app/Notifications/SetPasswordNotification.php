<?php

namespace Modules\StudentModule\app\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

// the email of a student added by an admin: the password reset link (same broker, token and page), worded as "Set your password"
class SetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('messages.students.set_password_mail.subject'))
            ->greeting(__('messages.students.set_password_mail.greeting', ['name' => $notifiable->displayName()]))
            ->line(__('messages.students.set_password_mail.intro', ['phone' => $notifiable->userable?->phone]))
            ->action(__('messages.students.set_password_mail.action'), $this->resetUrl($notifiable))
            ->line(__('messages.students.set_password_mail.expires', [
                'minutes' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire'),
                'forgot' => __('messages.auth.forgot'),
            ]));
    }
}
