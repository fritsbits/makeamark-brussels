<?php

namespace App\Support;

/** The pre-event planning meeting time slots a Maker can offer. Stored by key. */
class MeetingSlots
{
    /** @return array<string, string> label by key, in the order shown */
    public static function options(): array
    {
        return [
            '1830-1930' => '18:30–19:30',
            '2000-2100' => '20:00–21:00',
        ];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::options());
    }
}
