<?php
namespace GoogleDriveStorage\Service\File;

use GoogleDriveStorage\File\Uploader;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class UploaderFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new Uploader($services->get('GoogleDriveStorage\File\TempFileFactory'));
    }
}
