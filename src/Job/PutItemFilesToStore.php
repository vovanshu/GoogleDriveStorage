<?php declare(strict_types=1);

namespace GoogleDriveStorage\Job;

use Omeka\Job\AbstractJob;
use Omeka\Entity\Job;
// use Omeka\Stdlib\Mailer as MailerService;
// use Laminas\Mail\Exception\ExceptionInterface as MailException;
use GoogleDriveStorage\TraitGeneral;

class PutItemFilesToStore extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        // $this->onInit();

        $process = $this->getArg('process');
        $itemId = $this->getArg('itemId');
        $convert = $this->getArg('convert');

        // The reference id is the job id for now.
        $referenceIdProcessor = new \Laminas\Log\Processor\ReferenceId();
        $referenceIdProcessor->setReferenceId('google-drive-storage/'.$process.'/job_' . $this->job->getId());

        $this->getLogger()->addProcessor($referenceIdProcessor);

        if($item = $this->getApiManager()->read('items', $itemId)->getContent()){
            if($media = $item->media()){
                $count_media = count($media);
                $im = 1;
                foreach($media as $file){   
                    $data = $file->mediaData();
                    if($convert || $file->ingester() == 'gds-upload'){
                        $filename = (string) $file->filename();
                        $storagePath = dirname($filename);
                        $opt = [];
                        $opt['file'] = OMEKA_PATH.'/files/original/' . $filename;
                        // $opt['name'] = $file->source();
                        $opt['name'] = addslashes($file->displayTitle());
                        // $path = 'Id=' . $this->getSets('parent') . '/' . $storageDir;
                        // $opt['parents'] = $this->getPath($path);
                        $opt['parents'] = $this->getParentPathId($storagePath);
                        // $opt['itemId'] = $itemId;
                        // $opt['originalFilename'] = $file->source();
                        $opt['originalFilename'] = $file->source();
                        // $opt['storageId'] = $file->storageId();
                        $opt['mimeType'] = $file->mediaType();
                        $opt['fileSize'] = $file->size();
                        $opt['sha256'] = $file->sha256();
                        if(file_exists($opt['file'])){
                            if($this->isAppDevMode()){
                                $this->getLogger()->info('Upload file "'.$opt['file'].'" to GDS');
                            }
                            $GDS_FID = $this->uploadFile($opt);
                            if(!empty($GDS_FID)){
                                if($this->isAppDevMode()){
                                    $this->getLogger()->info('File "'.$opt['file'].'" was upload by ID "'.$file->id().'" with GDS_FID "'.$GDS_FID.'"');
                                }
                                $data['GDS_FID'] = $GDS_FID;
                                $data['GDS_PARENT'] = $opt['parents'];
                                $sql = 'UPDATE media SET ';
                                if($convert){
                                    $sql .= '`ingester` = \'gds-upload\', ';
                                    $sql .= '`renderer` = \'gds-media\', ';
                                }
                                $sql .= '`has_original` = \'0\', ';
                                $sql .= '`data` = \''.json_encode($data).'\' ';
                                $sql .= 'WHERE id = '.$file->id().';';
                                if($this->isAppDevMode()){
                                    $this->getLogger()->info('Update data for media ID "'.$file->id().'"');
                                }
                                $this->getConnection()->executeStatement($sql);
                                if(file_exists($opt['file'])){
                                    if($this->isAppDevMode()){
                                        $this->getLogger()->info('Deleting file "'.$opt['file'].'"');
                                    }
                                    unlink($opt['file']);
                                    if($this->isAppDevMode()){
                                        ob_start();
                                        echo "On 'google-drive-storage/$process/job_{$this->job->getId()}'\r\n";
                                    }
                                    $this->cleanerHostEmptyFolder($storagePath);
                                    if($this->isAppDevMode()){
                                        $this->getLogger()->info(ob_get_clean());
                                    }
                                }
                            }else{
                                $this->getLogger()->err('Uploading file "'.$opt['file'].'" fail!');
                            }
                        }else{
                            if(!empty($data['GDS_FID'])){
                                if(!empty($this->getFileContent($data['GDS_FID']))){
                                    $this->getLogger()->info('GDS_FID "'.$data['GDS_FID'].'" exists on storage!');
                                }else{
                                    $this->getLogger()->err('GDS_FID "'.$data['GDS_FID'].'" no exists on storage!');
                                }
                            }else{
                                $this->getLogger()->err('File "'.$opt['file'].'" no exists!');
                            }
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
