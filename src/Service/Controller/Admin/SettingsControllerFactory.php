<?php
namespace GoogleDriveStorage\Service\Controller\Admin;

use GoogleDriveStorage\Controller\Admin\SettingsController;
use Laminas\ServiceManager\Factory\FactoryInterface;

class SettingsControllerFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new SettingsController($serviceLocator, $requestedName, $options);
    }
}
