<?php
namespace GoogleDriveStorage\Service\File\Thumbnailer;

use Interop\Container\ContainerInterface;
use GoogleDriveStorage\File\Thumbnailer\ImageMagick;
use Laminas\ServiceManager\Factory\FactoryInterface;

class ImageMagickFactory implements FactoryInterface
{
    /**
     * Create the ImageMagick thumbnailer service.
     *
     * @return ImageMagick
     */
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new ImageMagick(
            $services->get('Omeka\Cli'),
            $services->get('GoogleDriveStorage\File\TempFileFactory')
        );
    }
}
