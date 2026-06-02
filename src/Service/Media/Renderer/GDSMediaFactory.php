<?php
namespace GoogleDriveStorage\Service\Media\Renderer;

use GoogleDriveStorage\Media\Renderer\GDSMedia;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

class GDSMediaFactory implements FactoryInterface
{
    /**
     * Create the File media renderer thumbnailer service.
     *
     * @return GDSMedia
     */
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new GDSMedia($services);
    }
}
