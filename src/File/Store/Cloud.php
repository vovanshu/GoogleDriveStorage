<?php
namespace GoogleDriveStorage\File\Store;

use GoogleDriveStorage\File\Exception;
use Laminas\Log\Logger;
use Omeka\File\Store\StoreInterface;
use Interop\Container\ContainerInterface;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;

/**
 * GoogleDrive file store
 */
class Cloud implements StoreInterface
{
    /**
     * Base path.
     *
     * @var string
     */
    protected $basePath;

    /**
     * Base URI.
     *
     * @var string
     */
    protected $baseUri;

    /**
     * @var Logger
     */
    protected $logger;

    protected $common;

    protected $connect;

    public function __construct(ContainerInterface $services)
    {

        $config = $services->get('Config');

        $this->common = $services->get('GDSCommon');
        $this->connect = $services->get('Omeka\Connection');

        $basePath = $config['file_store']['local']['base_path'];
        if (null === $basePath) {
            $basePath = OMEKA_PATH . '/files';
        }

        $baseUri = $config['file_store']['local']['base_uri'];
        if (null === $baseUri) {
            $helpers = $services->get('ViewHelperManager');
            $serverUrlHelper = $helpers->get('ServerUrl');
            $basePathHelper = $helpers->get('BasePath');
            $baseUri = $serverUrlHelper($basePathHelper('files'));
        }

        $this->basePath = realpath($basePath);
        $this->baseUri = $baseUri;
        $this->logger = $services->get('Omeka\Logger');

        // $this->logger->info(
        //     'Init GDStorage'
        // );
    }

    public function put($source, $storagePath)
    {

        $localPath = $this->getLocalPath($storagePath);
        if(stripos($localPath, 'original') !== False){
            // $this->common->uploadFile();
            $storageId = $this->getStorageId($localPath);
            $media = $this->getMedia($storageId);
            // ob_start();
            // print_r($media);
            // $this->logger->info(
            //     ob_get_clean()
            // );

        }
        // }else{
            $this->assurePathDirectories($localPath);
            $status = copy($source, $localPath);
            // $this->logger->info(
            //     "Copy $source to $localPath"
            // );
            if (!$status) {
                throw new Exception\RuntimeException(
                    sprintf('Failed to copy "%s" to "%s".', $source, $localPath)
                );
            }
        // }

    }

    public function delete($storagePath)
    {
        $localPath = $this->getLocalPath($storagePath);
        if (!file_exists($localPath)) {
            $this->logger->warn(
                sprintf('Cannot delete file; file does not exist %s', $localPath)
            );
            return;
        }
        $status = unlink($localPath);
        // $this->logger->info(
        //     "Delete $localPath"
        // );
        if (!$status) {
            throw new Exception\RuntimeException(
                sprintf('Failed to delete "%s".', $localPath)
            );
        }
    }

    public function getUri($storagePath)
    {
        if(stripos($storagePath, 'original') !== False){
            return 'https://drive.google.com/uc?export=download&id=TestCloud';
        }else{
            return sprintf('%s/%s', $this->baseUri, $storagePath);
        }
        
    }

    /**
     * Get an absolute local path from a storage path
     *
     * @param string $storagePath Storage path
     * @return string Local path
     */
    public function getLocalPath($storagePath)
    {
        if (preg_match('#(?:^|/)\.{2}(?:$|/)#', $storagePath)) {
            throw new Exception\RuntimeException(
                sprintf('Illegal relative component in path "%s"', $storagePath)
            );
        }
        return sprintf('%s/%s', $this->basePath, $storagePath);
    }

    /**
     * Check for directory existence and access for a local path
     *
     * @param string $localPath
     */
    public function assurePathDirectories($localPath)
    {
        $dir = dirname($localPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            throw new Exception\RuntimeException(
                sprintf('Directory "%s" is not writable.', $dir)
            );
        }
    }

    private function getStorageId($localPath)
    {

        $info = pathinfo($localPath);
        $rc = substr($localPath, (strlen($this->basePath)+1), ((strlen($info['extension'])+1)*-1));
        return $rc;

    }

    private function getMedia($storageId)
    {

        $rc = $this->connect->executeQuery("SELECT * FROM `media` WHERE `storage_id` = '{$storageId}' LIMIT 1;");
        if(!empty($rc)){
            return $rc->fetchAssociative();
        }
        return False;

    }

}
