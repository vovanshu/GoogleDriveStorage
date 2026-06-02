<?php declare(strict_types=1);

namespace GoogleDriveStorage\Job;

use Omeka\Job\AbstractJob;
use Omeka\Entity\Job;
use GoogleDriveStorage\TraitGeneral;

class GetItemFilesToHost extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        $process = $this->getArg('process');
        $itemId = $this->getArg('itemId');
        $referenceIdProcessor = new \Laminas\Log\Processor\ReferenceId();
        $referenceIdProcessor->setReferenceId('google-drive-storage/'.$process.'/job_' . $this->job->getId());
        $this->getLogger()->addProcessor($referenceIdProcessor);
        if($item = $this->getApiManager()->read('items', $itemId)->getContent()){
            if($media = $item->media()){
                $count_media = count($media);
                $im = 1;
                foreach($media as $file){
                    $filename = OMEKA_PATH.'/files/original/' . $file->filename();
                    $storagePath = dirname($file->filename());
                    // $path = 'Id=' . $this->getSets('parent') . '/' . dirname($file->filename());
                    $data = $file->mediaData();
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
                                if($file->sha256() == hash_file('sha256', $filename)){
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
                                    $sql .= 'WHERE id = '.$file->id().';';
                                    if($this->isAppDevMode()){
                                        $this->getLogger()->info('Update media data for ID "'.$file->id().'"');
                                    }
                                    $this->getConnection()->executeStatement($sql);
                                }else{
                                    $this->getLogger()->err('Check file "'.$filename.'" fail!');
                                    // return;
                                }
                            }else{
                                $this->getLogger()->err('Get file "'.$filename.'" fail!');
                                // return;
                            }
                        }else{
                            $this->getLogger()->err('File "'.$filename.'" exists!');
                            return;
                        }
                    }else{
                        $this->getLogger()->err('GDS_FID no was fount with Media ID "'.$file->id().'" for ItemID "'.$itemId.'"!');
                        if(file_exists($filename)){
                            $this->getLogger()->info('File "'.$filename.'" with Media ID "'.$file->id().'" for ItemID "'.$itemId.'" was found!');
                        }
                    }
                    if($im >= $count_media){
                        return;
                    }
                    $im++;
                }
            }else{
                $this->getLogger()->err('Medias for ItemID "'.$itemId.'" no founded');
                return;
            }
        }else{
            $this->getLogger()->err('Item with Id "'.$itemId.'" no founded');
            return;
        }
        if ($this->job->getStatus() === Job::STATUS_ERROR) {
            return;
        }

    }

}
