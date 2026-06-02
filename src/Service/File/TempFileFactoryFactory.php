<?php
namespace GoogleDriveStorage\Service\File;

use GoogleDriveStorage\File\TempFileFactory;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class TempFileFactoryFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new TempFileFactory($services);
    }
}
