<?php
namespace ItemsReview\Service\Form;

use Laminas\ServiceManager\Factory\FactoryInterface;
use Interop\Container\ContainerInterface;
use ItemsReview\Form\ContractsForm;

class ContractsFormFactory implements FactoryInterface
{
    public function __invoke(ContainerInterface $services, $requestedName, ?array $options = null)
    {
        return new ContractsForm($services);
    }
}
