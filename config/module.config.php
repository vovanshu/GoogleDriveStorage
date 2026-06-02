<?php declare(strict_types=1);

/**
 */
namespace GoogleDriveStorage;

return [
    'permissions' => [
        'labels' => [
            'googlesrivestorage_allow' => 'Google Drive Storage allow actions',  // @translate
            'googlesrivestorage_settings' => 'Google Drive Storage Settings',  // @translate
        ],
        'rules' => [
            'modules' => [
                'GoogleDriveStorage\Controller\Admin\SettingsController' => [
                    'googlesrivestorage_settings' => [
                        'edit', 'info-about', 'details', 'delete-confirm', 'delete', 'backups', 'backuping', 'restore-confirm', 'restore'
                    ],
                ],
                'GoogleDriveStorage\Controller\Admin\StorageController' => [
                    'googlesrivestorage_allow' => [
                        'move-togds', 'move-tohost'
                    ],
                ],
            ],
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [
            dirname(__DIR__) . '/view',
        ],
    ],
    'view_helpers' => [
        'factories' => [
            // 'GoogleDriveStorageCommon' => Service\ControllerPlugin\CommonPluginFactory::class,
            'GoogleDriveStorage' => Service\ControllerPlugin\GeneralPluginFactory::class,
        ],
    ],
    'controllers' => [
        'factories' => [
            Controller\Admin\StorageController::class => Service\Controller\Admin\StorageControllerFactory::class,
            Controller\Admin\SettingsController::class => Service\Controller\Admin\SettingsControllerFactory::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            //  'GoogleDriveStorage\Common' => Service\ControllerPlugin\CommonPluginFactory::class,
             'GoogleDriveStorage' => Service\ControllerPlugin\GeneralPluginFactory::class,
        ],
    ],
    'media_ingesters' => [
        'factories' => [
            'gds-upload' => Service\Media\Ingester\GDSUploadFactory::class,
        ],
    ],
    'media_renderers' => [
        'factories' => [
            'gds-media' => Service\Media\Renderer\GDSMediaFactory::class,
        ],
    ],
    'router' => [
        'routes' => [
            'admin' => [
                'child_routes' => [
                    'google-drive-storage' => [
                        'type' => \Laminas\Router\Http\Segment::class,
                        'options' => [
                            'route' => '/google-drive-storage[/:action][/:id][/:request]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'id' => '\d+',
                                'request' => '[a-zA-Z][a-zA-Z0-9_-]*'
                            ],
                            'defaults' => [
                                '__NAMESPACE__' => 'GoogleDriveStorage\Controller\Admin',
                                'controller' => Controller\Admin\StorageController::class,
                                'action' => 'browse',
                            ],
                        ],
                    ],
                    'google-drive-storage-settings' => [
                        'type' => \Laminas\Router\Http\Segment::class,
                        'options' => [
                            'route' => '/google-drive-storage-settings[/:action][/:name]',
                            'constraints' => [
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'name' => '[.a-zA-Z0-9_-]*',
                            ],
                            'defaults' => [
                                '__NAMESPACE__' => 'GoogleDriveStorage\Controller\Admin',
                                'controller' => Controller\Admin\SettingsController::class,
                                'action' => 'edit',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'translator' => [
        'translation_file_patterns' => [
            [
                'type' => 'gettext',
                'base_dir' => dirname(__DIR__) . '/language',
                'pattern' => '%s.mo',
                'text_domain' => null,
            ],
        ],
    ],
    'archiverepertory' => [
        'ingesters' => [
            'gds-upload' => [],
        ]
    ],
    'GoogleDriveStorage' => [
        'backups' => OMEKA_PATH.'/files/backup/GoogleDriveStorage/',
        'EncryptionKey' => filectime(__FILE__),
        'compatible_ingesters' => [
            'gds-upload',
            // An empty array means that the thumbnail types / paths in config
            // and the default extension ("jpg") will be used.
            // See the module Image Server for a full example.
            'upload',
            'url',
            // Module EasyAdmin.
            'bulk_upload',
            'bulk_uploaded',
            // Module FileSideload.
            'sideload',
            'sideload_dir',
        ],
        'settings' => [
            'google_drive_storage_service_credentials' => '',
            'google_drive_storage_id_driver' => '',
            'google_drive_storage_id_parent_folder' => '',
            'google_drive_storage_put_job_enabled' => 'false',
            'google_drive_storage_ingester_lable' => 'Upload to Google Drive Storage', // @translate
            'google_drive_storage_may_preview' => 'true',
            'google_drive_storage_use_path_storage' => 'false',
            'google_drive_storage_depth_path_in_storage' => 3,
            'google_drive_storage_name_length_folder_in_storage' => 1,
        ],
    ]
];
