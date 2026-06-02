<?php declare(strict_types=1);
namespace GoogleDriveStorage\Controller\Admin;

// use RolesManager\Form\RoleAddForm;
// use RolesManager\Form\RoleModForm;
// use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
// use Laminas\View\Model\JsonModel;
use Laminas\View\Model\ViewModel;
// use Omeka\Form\ConfirmForm;
// use Omeka\Form\ResourceForm;
// use Omeka\Form\ResourceBatchUpdateForm;
// use Omeka\Stdlib\Message;
// use FilesystemIterator;
use Omeka\File\TempFileFactory;
use Omeka\File\Validator;
// use Omeka\Stdlib\ErrorStore;

// use Omeka\Form\ModuleStateChangeForm;
// use Omeka\Module\Exception\ModuleCannotInstallException;
// use Omeka\Module\Manager as OmekaModuleManager;
// use Laminas\ModuleManager\ModuleManager;
use Omeka\Mvc\Exception;
// use Laminas\Form\Form;
// use Laminas\View\Renderer\PhpRenderer;
use GoogleDriveStorage\TraitGeneral;

use Google\Service\Drive\Permission;
use Google\Service\Drive\PermissionList;

// use Google\Client;
// use Google\Service\Drive;
// use Google\Service\Drive\DriveFile;

// use Laminas\Mail\Exception\ExceptionInterface as MailException;

class StorageController extends AbstractActionController
{

    use TraitGeneral;

    const STATUS_SUCCESS = 'success';
    const STATUS_ERROR = 'error';

    /**
     * @var TempFileFactory
     */
    protected $tempFileFactory;

    /**
     * @var Validator
     */
    protected $validator;

    /**
     * @var string
     */
    protected $tempDir;

    public function __construct($serviceLocator, $requestedName, $options)
    {

        $this->setServiceLocator($serviceLocator);
        // $this->onInit($servicesLocator, $requestedName, $options);

        // $this->tempFileFactory = $servicesLocator->get(\Omeka\File\TempFileFactory::class);
        // $this->validator = $servicesLocator->get(\Omeka\File\Validator::class);
        // $tempDir = $servicesLocator->get('Config')['temp_dir'] ?: sys_get_temp_dir();
        // $this->tempDir = rtrim($tempDir, '/\\');

    }

    public function subPath($dep = 1, $length = 1, $parent = '', $cur = 0, $paths = [])
    {

        $max = '';
        for($a = 1; $a <= $length; $a++){
            $max .= '9';
        }

        for($i = 0; $i <= (int) $max; $i++){
            $paths[] = $parent.DIRECTORY_SEPARATOR.$i;

        }

        return $paths;

    }

    public function getListFolderStorage($parent = Null)
    {

        $local_storage = OMEKA_PATH.'/files/original';
        if(empty($parent)){
            $parent = $local_storage;
        }
        $len_ls = strlen($local_storage)+1;

        $remote_storage_id = $this->getSets('google_drive_storage_id_parent_folder');
        $remote_storage = $this->getPathById($remote_storage_id);
        
        foreach(glob($parent.'/*') as $name){
            if(is_dir($name)){
                $curpath = basename($name);
                $len_cp = strlen($curpath)+1;
                $curparent = substr($name, $len_ls, -$len_cp);
                if(!empty($curparent)){
                    $parentId = $this->getPathId($remote_storage.DIRECTORY_SEPARATOR.$curparent);
                    echo $parentId.' -> '.$remote_storage.DIRECTORY_SEPARATOR.$curpath.'<br>';
                    $this->createFolder($curpath, $parentId);
                }else{
                    echo $remote_storage_id.' -> '.$remote_storage.DIRECTORY_SEPARATOR.$curpath.'<br>';
                    $this->createFolder($curpath, $remote_storage_id);
                }
                $this->getListFolderStorage($name);
            }
        }
        
    }
    
    public function initAction()
    {


        $results = False;
        if($this->getSets('google_drive_storage_use_path_storage') == 'true'){

            $results = [];
            $results['Depth path in storage'] = $dep = $this->getSets('google_drive_storage_depth_path_in_storage');
            $results['Name length folder in storage'] = $length = $this->getSets('google_drive_storage_name_length_folder_in_storage');
            // $results['Paths'] = $this->subPath($dep, $length, $this->getSets('parent'));

            // $path = ;
            // $results['PathsUP'] = glob($path.'/*');
            ob_start();
            $this->getListFolderStorage();
            $results['Paths'] = ob_get_clean();


        }
        $view = new ViewModel;
        $view->setVariable('results', $results);
        return $view;

    }

    public function testAction()
    {

        $results = [];
        $data = [];
        $var = 'EmptyString';
        $var = [];
        $error = Null;

        // $var['driveService'] = get_class_methods($this->driveService->about);

        // $results = $this->getListFolder();

        $genopt['supportsAllDrives'] = True;
        $genopt['includeItemsFromAllDrives'] = True;
        $genopt['pageSize'] = 10;
        $genopt['fields'] = 'nextPageToken, files(id, name, parents, trashed)';

        $results = $this->getDriveService()->files->listFiles($genopt);


        // $var['listDrives'] = $this->driveService->drives->listDrives()->getDrives();
        // $this->createFolder('TestFolder', $this->getSets('parent'));

        $data = $this->getList($this->getSets('google_drive_storage_id_parent_folder'));
    	//$rc = $this->driveService->files->get("176KVPgUb06Cy6lsdGRPTxMM-K8Or9vlf");
    
    	//$var['pathname'] = $rc->name;
    	//$var['pathparent'] = $rc->parents;
    
        // $var['count'] = count($results);

        try{
// echo '<pre>';

            // $this->downloadFile('1ggnHxixZSX7DJ4hgaD50Kvx_Ukk56i7s');

            // $var['9/9/9/1/2'] = $this->getParentPathId('9/9/9/1/2');
            // $var['9/9/9/1/2/3/4'] = $this->getParentPathId('9/9/9/1/2/3/4');
            // $var['9/9/9/1/2'] = $this->cleanerGDSEmptyFolder('9/9/9/1/2');
            // $var['cl'] = $this->cleanerGDSEmptyFolder('9/9/9/1/2/3/4');
            // $itemID = 38;
            // $response = $this->getApiManager()->read('items', $itemID);
            $query['ingester'] = 'url';
            // $query['limit'] = 10;
            $response = $this->getApiManager()->search('media', $query);
            if(!empty($response)){
                $var['media']['total'] = $response->getTotalResults();
                $medias = $response->getContent();

                $root = OMEKA_PATH.DIRECTORY_SEPARATOR.'files'.DIRECTORY_SEPARATOR.'original';
                foreach ($medias as $media) {
                    $filename = (string) $media->filename();
                    $storageId = (string) $media->storageId();
                    $extension = (string) $media->extension();
                    $info = pathinfo($filename);
                    
                    if(!file_exists($root.DIRECTORY_SEPARATOR.$filename) && file_exists($root.DIRECTORY_SEPARATOR.$storageId) && $extension == $info['extension']){
                        $var['media'][] = [$filename, $storageId];
                        rename($root.DIRECTORY_SEPARATOR.$storageId, $root.DIRECTORY_SEPARATOR.$filename);
                        $this->getConnection()->executeStatement('UPDATE media SET `ingester` = \'upload\' WHERE id = '.$media->id().';');
                    }elseif(file_exists($root.DIRECTORY_SEPARATOR.$filename)){
                        $var['media'][] = $filename;
                    }                    

                }
            }
            // // //     $var = [];
            //     $item = $response->getContent();
            // // //     // print_r(get_class_methods($item));
            //     foreach ($item->media() as $media) {
            //         $filename = (string) $media->filename();
            //         $mediaData = $media->mediaData();
            //         $storageDir = dirname($filename);

            //         $opt['file'] = OMEKA_PATH.'/files/original/' . $filename;
            //         $opt['parents'] = $this->getParentPathId($storageDir);
            //         $opt['name'] = $media->displayTitle();
            //         $opt['originalFilename'] = $media->source();

            //         $opt['mimeType'] = $media->mediaType();
            //         $opt['fileSize'] = $media->size();
            //         $opt['sha256'] = $media->sha256();

            //         $var[$itemID][$media->id()] = $opt;
            //         if(file_exists($opt['file'])){
            //             // if($GDS_FID = $this->uploadFile($opt)){
            //             //     $var[$itemID][$media->id()]['GDS_FID'] = $GDS_FID;
            //             //     $GDS_FIDs[] = $GDS_FID;
            //             // }else{
            //             //     $var[$itemID][$media->id()]['GDS_FID'] = 'Fail!';
            //             // }
            //         }

            //         // $this->cleanerEmptyPath($path);
            // //         // $this->cleanerEmptyFolder($storageDir);
                // }
            // }

            // foreach($GDS_FIDs as $fid){
                // $this->deleteIt($fid);
            // }

        $cllist = "
";
        $acllist = explode("
", $cllist);
    if(!empty($acllist)){
        foreach($acllist as $vac){
            if(!empty($vac)){
                $vacv = explode(" - ", $vac);
                if(!empty($vacv[1])){
                    $this->deleteIt($vacv[1]);
                    // $this->getDriveService()->files->delete($vacv[1]);
                }
            }
        }
    }

    
    // $this->deleteIt('1eIuNKmQwLvUg0D4d2nJIhMpt-SscewmE');
    // $this->deleteIt('1VKMhMVYJs44y22Za2e5s0E6FySIP-zly');
    // $this->deleteIt('13jgjqdT_G-K8ze713Edlv0yzXMszT8Ly');
    // $this->deleteIt('1XcDh3jCwqXDeJIqsW5_r9GbHK_eVaH7V');
    // $this->deleteIt('17Nd_OUsi0vLcxmHRbjiXUWyeu77vhVzs');

            // $this->createFolder('TestFolder2', $this->getSets('parent'));
            // $pathParent = $this->getPathById($this->getSets('parent'));
            // $pathId = $this->getPathId($pathParent.'/TestFolder2');
            // $this->createFolder('TestFolder22', $pathId);
            // $var['file'] = $this->driveService->files->get($pathId, ['supportsAllDrives' => True]);
            // $this->deleteIt($pathId);

        }
        catch(\Exception $e) {
            // TODO(developer) - handle error appropriately
            $error = $e->getMessage();
        }

        $view = new ViewModel;
        $view->setVariable('results', $results);
        $view->setVariable('data', $data);
        $view->setVariable('var', $var);
        $view->setVariable('error', $error);
        // $view->setVariable('form', $form);
        return $view;

    }

    public function getFileAction()
    {

        $common = $this->getPluginManager()->get('GDSCommon');
        header('Content-Type: application/octet-stream');
        header("Content-Transfer-Encoding: Binary"); 
        header("Content-disposition: attachment; filename=\"068e13c956e4e178bcbe2cb4513091e772de6ecd.pdf\""); 
        echo $this->getFile('068e13c956e4e178bcbe2cb4513091e772de6ecd.pdf');
        return True;

    }

    public function moveTogdsAction()
    {

        if (!$this->getRequest()->isPost()) {
            return $this->redirect()->toRoute('admin/default', ['controller' => 'item', 'action' => 'browse'], true);
        }
        $returnQuery = $this->params()->fromQuery();
        $resourceIds = $this->params()->fromPost('resource_ids', []);
        if ($resourceIds) {
            $jobDispatcher = $this->serviceLocator->get('Omeka\JobDispatcher');
            foreach($resourceIds as $Id){
                $params = [
                    'process' => 'PutItemFilesToStore',
                    'convert' => True,
                    'itemId' => $Id
                ];
                $jobDispatcher->dispatch(\GoogleDriveStorage\Job\PutItemFilesToStore::class, $params);
            }
            $this->messenger()->addSuccess('Media selected Items will be move'); // @translate
        }else{
            $this->messenger()->addError('You must select at least one item for move media.'); // @translate
        }
        return $this->redirect()->toRoute('admin/default', ['controller' => 'item', 'action' => 'browse'], ['query' => $returnQuery], true);

    }

    public function moveTohostAction()
    {

        if (!$this->getRequest()->isPost()) {
            return $this->redirect()->toRoute('admin/default', ['controller' => 'item', 'action' => 'browse'], true);
        }
        $returnQuery = $this->params()->fromQuery();
        $resourceIds = $this->params()->fromPost('resource_ids', []);
        if ($resourceIds) {
            $jobDispatcher = $this->serviceLocator->get('Omeka\JobDispatcher');
            foreach($resourceIds as $Id){
                $params = [
                    'process' => 'GetItemFilesToHost',
                    'itemId' => $Id
                ];
                $jobDispatcher->dispatch(\GoogleDriveStorage\Job\GetItemFilesToHost::class, $params);
            }
            $this->messenger()->addSuccess('Media selected Items will be move'); // @translate
        }else{
            $this->messenger()->addError('You must select at least one item for move media.'); // @translate
        }
        return $this->redirect()->toRoute('admin/default', ['controller' => 'item', 'action' => 'browse'], ['query' => $returnQuery], true);

    }


    public function putTogdsAction()
    {

        if (!$this->getRequest()->isPost()) {
            return $this->redirect()->toRoute('admin/default', ['controller' => 'media', 'action' => 'browse'], true);
        }
        $returnQuery = $this->params()->fromQuery();
        $resourceIds = $this->params()->fromPost('resource_ids', []);
        if ($resourceIds) {
            $jobDispatcher = $this->serviceLocator->get('Omeka\JobDispatcher');
            foreach($resourceIds as $Id){
                $params = [
                    'process' => 'PutMediaFilesToStore',
                    'convert' => True,
                    'mediaId' => $Id
                ];
                $jobDispatcher->dispatch(\GoogleDriveStorage\Job\PutMediaFilesToStore::class, $params);
            }
            $this->messenger()->addSuccess('Selected Media will be move'); // @translate
        }else{
            $this->messenger()->addError('You must select at least one media for move.'); // @translate
        }
        return $this->redirect()->toRoute('admin/default', ['controller' => 'media', 'action' => 'browse'], ['query' => $returnQuery], true);

    }

    public function getTohostAction()
    {

        if (!$this->getRequest()->isPost()) {
            return $this->redirect()->toRoute('admin/default', ['controller' => 'media', 'action' => 'browse'], true);
        }
        $returnQuery = $this->params()->fromQuery();
        $resourceIds = $this->params()->fromPost('resource_ids', []);
        if ($resourceIds) {
            $jobDispatcher = $this->serviceLocator->get('Omeka\JobDispatcher');
            foreach($resourceIds as $Id){
                $params = [
                    'process' => 'GetMediaFilesToHost',
                    'mediaId' => $Id
                ];
                $jobDispatcher->dispatch(\GoogleDriveStorage\Job\GetMediaFilesToHost::class, $params);
            }
            $this->messenger()->addSuccess('Selected Media will be move'); // @translate
        }else{
            $this->messenger()->addError('You must select at least one media for move.'); // @translate
        }
        return $this->redirect()->toRoute('admin/default', ['controller' => 'media', 'action' => 'browse'], ['query' => $returnQuery], true);

    }


}
