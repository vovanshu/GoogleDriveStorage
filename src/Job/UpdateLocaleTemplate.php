<?php declare(strict_types=1);

namespace GoogleDriveStorage\Job;

use Omeka\Job\AbstractJob;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Tools\SchemaTool;
use GoogleDriveStorage\TraitGeneral;

class UpdateLocaleTemplate extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        $moduleName = 'GoogleDriveStorage';
        try {
            $this->getLogger()->notice('Try create locale template for module '.$moduleName);
            $result = system(('gulp i18n:module:template --module '.$moduleName));
            if ($result) {
                $this->getLogger()->notice($result);
            }
        } catch (\Exception $e) {
            $this->getLogger()->err($e->getMessage());
            $this->getLogger()->notice('May need to be configured \"gulp\", see the development guide Omeka S');
        }

    }

}
