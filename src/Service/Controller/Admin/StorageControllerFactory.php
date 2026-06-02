<?php
namespace GoogleDriveStorage\Service\Controller\Admin;

use GoogleDriveStorage\Controller\Admin\StorageController;
use Laminas\ServiceManager\Factory\FactoryInterface;

class StorageControllerFactory implements FactoryInterface
{
    public function __invoke($serviceLocator, $requestedName, ?array $options = null)
    {
        return new StorageController($serviceLocator, $requestedName, $options);
    }
}
