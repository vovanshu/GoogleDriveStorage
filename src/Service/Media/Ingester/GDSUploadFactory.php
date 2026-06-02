<?php declare(strict_types=1);

namespace GoogleDriveStorage\Service\Media\Ingester;

use GoogleDriveStorage\Media\Ingester\GDSUpload;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class GDSUploadFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $serviceLocator, $requestedName, ?array $options = null)
    {
        return new GDSUpload($serviceLocator);
    }
}
