<?php
namespace GoogleDriveStorage\Service\File\Thumbnailer;

use Interop\Container\ContainerInterface;
use GoogleDriveStorage\File\Thumbnailer\Gd;
use Laminas\ServiceManager\Factory\FactoryInterface;

class GdFactory implements FactoryInterface
{
    /**
     * Create the GD thumbnailer service.
     *
     * @return Gd
     */
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new Gd($services->get('GoogleDriveStorage\File\TempFileFactory'));
    }
}
