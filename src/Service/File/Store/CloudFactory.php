<?php
namespace GoogleDriveStorage\Service\File\Store;

use GoogleDriveStorage\File\Store\Cloud;
use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;

/**
 * Service factory for the Cloud file store.
 */
class CloudFactory implements FactoryInterface
{
    /**
     * Create and return the Cloud file store
     *
     * @return Cloud
     */
    public function __invoke(ContainerInterface $services, $requestedName, array $options = null)
    {
        return new Cloud($services);
    }
}
