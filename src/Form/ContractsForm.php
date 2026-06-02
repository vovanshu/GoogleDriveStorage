<?php declare(strict_types=1);

namespace ItemsReview\Form;

use Laminas\Form\Element;
use Laminas\Form\Form;
// use Omeka\Form\Element;
use Interop\Container\ContainerInterface;
use Laminas\EventManager\EventManagerAwareTrait;
use Laminas\EventManager\Event;
use Omeka\Permissions\Acl;

class ContractsForm extends Form
{
    use EventManagerAwareTrait;

    /**
     * @var array
     */
    protected $options = [];


    /**
     * @var Connection
     */
    protected $connection;

    /**
     * @var ApiManager
     */
    protected $apiManager;

    /**
     * @var Acl
     */
    protected $acl;

    /**
     * @var Settings
     */
    protected $settings;

    /**
     * @var Config
     */
    protected $config;
    protected $configs;
    protected $common;

    /**
     * @param Acl $acl
     */
    public function setAcl(Acl $acl)
    {
        $this->acl = $acl;
    }

    /**
     * @return Acl
     */
    public function getAcl()
    {
        return $this->acl;
    }

    public function __construct($services)
    {

        $this->connection = $services->get('Omeka\Connection');
        $this->apiManager = $services->get('Omeka\ApiManager');
        $this->acl = $services->get('Omeka\Acl');
        // $this->common = $services->get('ItemsReview\Common');
        $this->settings = $services->get('Omeka\Settings');
        $this->config = $services->get('Config');
        $this->configs = $this->config['ItemsReview']['config'];
        $this->options = $this->configs['options'];

        parent::__construct();

    }

    public function init(): void
    {

        $roles = $this->acl->getRoleLabels();

        $this
            ->setAttribute('id', 'contracts-form');
        $this
            ->add([
                'name' => 'audience',
                'type' => 'select',
                'options' => [
                    'label' => 'Audience', // @translate
                    'value_options' => $roles,
                    'use_hidden_element' => true,
                ],
                'attributes' => [
                    'id' => 'audience',
                    'multiple' => true,
                    'required' => false,
                    'class' => 'chosen-select',
                    'data-placeholder' => 'Select roles…', // @translate
                ],
            ]);
        $this
            ->add([
                'name' => 'name',
                'type' => Element\Text::class,
                'options' => [
                    'label' => 'Name', // @translate
                ],
                'attributes' => [
                    'id' => 'name',
                    'required' => true,
                ],
            ]);
        $this
            ->add([
                'name' => 'active',
                'type' => 'checkbox',
                'options' => [
                    'label' => 'Active', // @translate
                    'info' => 'Select this if you want contract to be active.', // @translate
                ],
                'attributes' => [
                    'id' => 'active',
                ],
            ]);
        $this
            ->add([
                'name' => 'required',
                'type' => 'radio',
                'options' => [
                    'label' => 'Required', // @translate
                    'value_options' => $this->configs['ops_required'],
                ],
                'attributes' => [
                    'id' => 'required',
                    'required' => false
                ],
            ]);
        $this
            ->add([
                'name' => 'usedautotext',
                'type' => 'hidden'
            ]);
        $this
            ->add([
                'name' => 'contract_content',
                'type' => \Omeka\Form\Element\Ckeditor::class,
                //'type' => 'textarea',
                'options' => [
                    'label' => 'Content', // @translate
                ],
                'attributes' => [
                    'id' => 'contract_content',
                    // 'required' => true
                ],
            ]);
        $this
            ->add([
                'name' => 'required_inputs',
                'type' => 'hidden',
                'options' => [
                    'label' => 'Required inputs', // @translate
                ],
                'attributes' => [
                    'id' => 'required_inputs',
                    'required' => false,
                ],
            ]);


        $addEvent = new Event('form.add_elements', $this);
        $this->getEventManager()->triggerEvent($addEvent);

        $inputFilter = $this->getInputFilter();

        $inputFilter->add([
            'name' => 'active',
            'allow_empty' => true,
        ]);

        $inputFilter->add([
            'name' => 'required',
            'allow_empty' => true,
        ]);

        $inputFilter->add([
            'name' => 'usedautotext',
            'allow_empty' => true,
        ]);

        $filterEvent = new Event('form.add_input_filters', $this, ['inputFilter' => $inputFilter]);
        $this->getEventManager()->triggerEvent($filterEvent);

    }

}
