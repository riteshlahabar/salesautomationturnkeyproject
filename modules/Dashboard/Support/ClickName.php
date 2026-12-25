<?php

namespace Modules\Dashboard\Support;

/** Names of the click events of the portal. */
final class ClickName
{
    private const array NAMES = [
        'cta_clicked' => 'Main button',
        'contact_clicked' => 'Contact',
        'whatsapp_clicked' => 'WhatsApp',
        'calendar_clicked' => 'Calendar',
        'email_clicked' => 'Email',
    ];

    public static function of(string $type): string
    {
        return self::NAMES[$type];
    }
}
