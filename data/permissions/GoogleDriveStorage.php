<?php

return [
    'classes' => [
        'GoogleDriveStorage' => 'Google Drive Storage'
    ],
    'permissions' => [
        'GoogleDriveStorage' => [
            'GoogleDriveStorage\Controller\Admin\Queries' => [
                'Move Media' => [
                    'move-togds', 'move-tohost'
                ]
            ]
        ]
    ]
];
