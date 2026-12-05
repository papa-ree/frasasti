<?php

use Bale\Frasasti\FrasastiPermissions;

/**
 * Menu definisi untuk package bale/frasasti (Landlord Layout).
 *
 * Grup 'aduan-masuk' berisi fitur pengelolaan aduan masuk (incoming complaints).
 */
return [
    'type' => 'landlord',

    'groups' => [
        [
            'key' => 'aduan-masuk',
            'label' => 'Frasasti',
            'icon' => 'headset',
            'items' => [
                [
                    'label' => 'Aduan Masuk',
                    'url' => 'frasasti/aduan-masuk',
                    'icon' => 'inbox',
                    'permission' => FrasastiPermissions::READ_ADUAN,
                    'table' => 'frasasti_aduans',
                ],
                [
                    'label' => 'Inbox',
                    'url' => 'samvada/inbox',
                    'icon' => 'message-square',
                    'permission' => 'samvada.read',
                ],
                [
                    'label' => 'Notifikasi WA',
                    'url' => 'frasasti/notifications',
                    'icon' => 'bell',
                    'permission' => FrasastiPermissions::READ_NOTIFICATION,
                    'table' => 'frasasti_notification_destinations',
                ],
            ],
        ],
    ],
];
