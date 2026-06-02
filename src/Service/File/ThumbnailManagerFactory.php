<?php
namespace GoogleDriveStorage\Service\File;

use GoogleDriveStorage\File\ThumbnailManager;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class ThumbnailManagerFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new ThumbnailManager($services);
    }
}
