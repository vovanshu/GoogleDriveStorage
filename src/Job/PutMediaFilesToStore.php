<?php declare(strict_types=1);

namespace GoogleDriveStorage\Job;

use Omeka\Job\AbstractJob;
use Omeka\Entity\Job;
// use Omeka\Stdlib\Mailer as MailerService;
// use Laminas\Mail\Exception\ExceptionInterface as MailException;
use GoogleDriveStorage\TraitGeneral;

class PutMediaFilesToStore extends AbstractJob
{

    use TraitGeneral;

    public function perform(): void
    {

        // $this->onInit();

        $process = $this->getArg('process');
        $mediaId = $this->getArg('mediaId');
        $convert = $this->getArg('convert');

        // The reference id is the job id for now.
        $referenceIdProcessor = new \Laminas\Log\Processor\ReferenceId();
        $referenceIdProcessor->setReferenceId('google-drive-storage/'.$process.'/job_' . $this->job->getId());

        $this->getLogger()->addProcessor($referenceIdProcessor);
        if($media = $this->getApiManager()->read('media', $mediaId)->getContent()){
            $data = $media->mediaData();
            if($convert || $media->ingester() == 'gds-upload'){
                $filename = (string) $media->filename();
                $storagePath = dirname($filename);
                $opt = [];
                $opt['file'] = OMEKA_PATH.'/files/original/' . $filename;
                $opt['name'] = addslashes($media->displayTitle());
                // $path = 'Id=' . $this->getSets('parent') . '/' . $storageDir;
                // $opt['parents'] = $this->getPath($path);
                $opt['parents'] = $this->getParentPathId($storagePath);
                $opt['originalFilename'] = $media->source();
                // $opt['storageId'] = $file->storageId();
                $opt['mimeType'] = $media->mediaType();
                $opt['fileSize'] = $media->size();
                $opt['sha256'] = $media->sha256();
                if(file_exists($opt['file'])){
                    if($this->isAppDevMode()){
                        $this->getLogger()->info('Upload file "'.$opt['file'].'" to GDS');
                    }
                    $GDS_FID = $this->uploadFile($opt);
                    if(!empty($GDS_FID)){
                        if($this->isAppDevMode()){
                            $this->getLogger()->info('File "'.$opt['file'].'" was upload by ID "'.$media->id().'" with GDS_FID "'.$GDS_FID.'"');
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
                        $sql .= 'WHERE id = '.$media->id().';';
                        if($this->isAppDevMode()){
                            $this->getLogger()->info('Update data for media ID "'.$media->id().'"');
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
                        return;
                    }
                }else{
                    if(!empty($data['GDS_FID'])){
                        if(!empty($this->getFileContent($data['GDS_FID']))){
                            $this->getLogger()->info('GDS_FID "'.$data['GDS_FID'].'" exists on storage!');
                            return;
                        }else{
                            $this->getLogger()->err('GDS_FID "'.$data['GDS_FID'].'" no exists on storage!');
                            return;
                        }
                    }else{
                        $this->getLogger()->err('File "'.$opt['file'].'" no exists!');
                        return;
                    }
                }
            }
        }else{
            $this->getLogger()->err('Media with Id "'.$mediaId.'" no founded');
            return;
        }
        if ($this->job->getStatus() === Job::STATUS_ERROR) {
            return;
        }

    }

}
