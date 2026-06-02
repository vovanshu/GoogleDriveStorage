<?php declare(strict_types=1);

namespace GoogleDriveStorage\Job;

use Omeka\Job\AbstractJob;
use Omeka\Entity\Job;
use GoogleDriveStorage\TraitGeneral;

class GetMediaFilesToHost extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        $process = $this->getArg('process');
        $mediaId = $this->getArg('mediaId');
        $referenceIdProcessor = new \Laminas\Log\Processor\ReferenceId();
        $referenceIdProcessor->setReferenceId('google-drive-storage/'.$process.'/job_' . $this->job->getId());
        $this->getLogger()->addProcessor($referenceIdProcessor);
        if($media = $this->getApiManager()->read('media', $mediaId)->getContent()){
            $filename = OMEKA_PATH.'/files/original/' . $media->filename();
            $storagePath = dirname($media->filename());
            // $path = 'Id=' . $this->getSets('parent') . '/' . dirname($media->filename());
            $data = $media->mediaData();
            if(!empty($data['GDS_FID'])){
                if($this->isAppDevMode()){
                    $this->getLogger()->info('Get GDS_FID "'.$data['GDS_FID'].'" to file "'.$filename.'"');
                }
                if(!file_exists($filename)){
                    $content = $this->getFileContent($data['GDS_FID']);
                    if(!empty($content)){
                        $dirdest = dirname($filename);
                        if(!file_exists($dirdest)){
                            mkdir($dirdest, 0775, True);
                        }
                        if($this->isAppDevMode()){
                            $this->getLogger()->info('Put GDS_FID "'.$data['GDS_FID'].'" to file "'.$filename.'"');
                        }
                        file_put_contents($filename, $content);
                        if($media->sha256() == hash_file('sha256', $filename)){
                            if($this->isAppDevMode()){
                                $this->getLogger()->info('Deleting file for GDS_FID "'.$data['GDS_FID'].'');
                            }
                            $this->deleteIt($data['GDS_FID']);
                            $this->cleanerGDSEmptyFolder($storagePath);
                            $sql = 'UPDATE media SET ';
                            $sql .= '`ingester` = \'upload\', ';
                            $sql .= '`renderer` = \'file\', ';
                            $sql .= '`has_original` = \'1\', ';
                            unset($data['GDS_FID'], $data['GDS_PARENT']);
                            if(!empty($data)){
                                $sql .= '`data` = \''.json_encode($data).'\' ';
                            }else{
                                $sql .= '`data` = \'\' ';
                            }
                            $sql .= 'WHERE id = '.$media->id().';';
                            if($this->isAppDevMode()){
                                $this->getLogger()->info('Update media data for ID "'.$media->id().'"');
                            }
                            $this->getConnection()->executeStatement($sql);
                        }else{
                            $this->getLogger()->err('Check file "'.$filename.'" fail!');
                            return;
                        }
                    }else{
                        $this->getLogger()->err('Get file "'.$filename.'" fail!');
                        return;
                    }
                }else{
                    $this->getLogger()->err('File "'.$filename.'" exists!');
                    return;
                }
            }else{
                $this->getLogger()->err('GDS_FID no was fount with ID "'.$mediaId.'"!');
                return;
            }
        }else{
            $this->getLogger()->err('Media with ID "'.$mediaId.'" no founded');
            return;
        }
        if ($this->job->getStatus() === Job::STATUS_ERROR) {
            return;
        }

    }

}
