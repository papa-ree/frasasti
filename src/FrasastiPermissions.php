<?php

namespace Bale\Frasasti;

/**
 * Permission constants untuk package bale/frasasti.
 */
class FrasastiPermissions
{
    const READ_ADUAN = 'aduan.read';

    const UPDATE_ADUAN = 'aduan.update';

    const READ_NOTIFICATION = 'frasasti.notification.read';

    const UPDATE_NOTIFICATION = 'frasasti.notification.update';

    const ALL = [
        self::READ_ADUAN,
        self::UPDATE_ADUAN,
        self::READ_NOTIFICATION,
        self::UPDATE_NOTIFICATION,
    ];
}
