<?php
namespace GoogleDriveStorage\Service\File\Thumbnailer;

use Interop\Container\ContainerInterface;
use GoogleDriveStorage\File\Thumbnailer\Imagick;
use Laminas\ServiceManager\Factory\FactoryInterface;

class ImagickFactory implements FactoryInterface
{
    /**
     * Create the Imagick thumbnailer service.
     *
     * @return Imagick
     */
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new Imagick($services->get('GoogleDriveStorage\File\TempFileFactory'));
    }
}
