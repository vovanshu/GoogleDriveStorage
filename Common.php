<?php declare(strict_types=1);

namespace GoogleDriveStorage;

// use Doctrine\ORM\EntityManager;
// use Laminas\Mvc\Controller\Plugin\AbstractPlugin;
// use Omeka\Api\Manager as ApiManager;
// use Omeka\Api\Representation\AbstractEntityRepresentation;
// use Omeka\Entity\AbstractEntity;
// use Omeka\Permissions\Acl;
// use Interop\Container\ContainerInterface;

use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;
use Google\Service\Drive\PermissionList;
use Google\Http\MediaFileUpload;

trait Common
{

    protected $serviceLocator;

    protected $requestedName;

    protected $options;

    protected $acl;

    protected $api;

    protected $connection;

    protected $settings;

    protected $config;

    protected $apiManager;

    protected $ApiAdapter = [];

    protected $entityManager;

    protected $connect;

    protected $logger;

    protected $translator;

    protected $driveService;

    protected $client;

    private function onInit($serviceLocator = Null, $requestedName = Null, $options = Null)
    {

        if($serviceLocator){
            $this->serviceLocator = $serviceLocator;
        }
        $this->requestedName = $requestedName;
        $this->options = $options;

        if($this->serviceLocator){
            $this->acl = $this->serviceLocator->get('Omeka\Acl');
            $this->connect = $this->serviceLocator->get('Omeka\Connection');
            $this->settings = $this->serviceLocator->get('Omeka\Settings');
            $this->config = $this->serviceLocator->get('Config');
            $this->api = $this->serviceLocator->get('Omeka\ApiManager');
            $this->logger = $this->serviceLocator->get('Omeka\Logger');
        }

    }

        /**
     * Set the service locator.
     *
     * @param $serviceLocator
     */
    public function setServiceLocator($serviceLocator)
    {
        $this->serviceLocator = $serviceLocator;
    }

    /**
     * Get the service locator.
     *
     */
    public function getServiceLocator()
    {
        return $this->serviceLocator;
    }
      
    public function getAdapter($resourceName)
    {

        if($this->getServiceLocator()){
            if(empty($this->ApiAdapter[$resourceName])){
                $this->ApiAdapter[$resourceName] = $this->getServiceLocator()->get('Omeka\ApiAdapterManager')->get($resourceName);
            }
            return $this->ApiAdapter[$resourceName];
        }
        return;

    }

    public function getConnection()
    {

        if($this->getServiceLocator()){
            if(!$this->connection){
                $this->connection = $this->getServiceLocator()->get('Omeka\Connection');
            }
            return $this->connection;
        }
        return;

    }

    public function getLogger()
    {

        if($this->getServiceLocator()){
            if(!$this->logger){
                $this->logger = $this->getServiceLocator()->get('Omeka\Logger');
            }
            return $this->logger;
        }
        return;

    }

    public function getApiManager()
    {

        if($this->getServiceLocator()){
            if(!$this->apiManager){
                $this->apiManager = $this->getServiceLocator()->get('Omeka\ApiManager');
            }
            return $this->apiManager;
        }
        return;

    }

    public function getEntityManager()
    {

        if($this->getServiceLocator()){
            if(!$this->entityManager){
                $this->entityManager = $this->getServiceLocator()->get('Omeka\EntityManager');
            }
            return $this->entityManager;
        }
        return;

    }

    public function getAcl()
    {

        if($this->getServiceLocator()){
            if(!$this->acl){
                $this->acl = $this->getServiceLocator()->get('Omeka\Acl');
            }
            return $this->acl;
        }
        return;

    }

    public function getSettings()
    {

        if($this->getServiceLocator()){
            if(!$this->settings){
                $this->settings = $this->getServiceLocator()->get('Omeka\Settings');
            }
            return $this->settings;
        }
        return;

    }

    public function getUserSettings()
    {

        if($this->getServiceLocator()){
            if(!$this->userSettings){
                $this->userSettings = $this->getServiceLocator()->get('Omeka\Settings\User');
            }
            return $this->userSettings;
        }
        return;

    }

    public function getConfigs()
    {

        if($this->getServiceLocator()){
            if(!$this->config){
                $this->config = $this->getServiceLocator()->get('Config');
            }
            return $this->config;
        }
        return;
        
    }
    
    public function getTranslator()
    {

        if($this->getServiceLocator()){
            if(!$this->translator){
                $this->translator = $this->getServiceLocator()->get('MvcTranslator');
            }
            return $this->translator;
        }
        return;
        
    }

    public function getConf($name = Null, $param = Null, $all = False)
    {

        $config = $this->getConfigs()['GoogleDriveStorage']['config'];
        if(!empty($name) && !empty($config[$name])){
            if(!empty($param)){
                if(!empty($config[$name][$param])){
                    return $config[$name][$param];
                }else{
                    return False;
                }
            }else{
                return $config[$name];
            }
        }else{
            if($all){
                return $config;
            }else{
                return False;
            }
        }

    }

    public function getOps($name)
    {
        return $this->getConf('options', $name);
    }

    public function getSets($name, $callback = [])
    {
        
        if(!empty($opt = $this->getOps($name))){
            $r = $this->getSettings()->get($opt);
        }else{
            $r = $this->getSettings()->get($name);
        }
        if(!empty($callback)){
            $r = call_user_func_array($callback, [$r]);
        }
        return $r;
        
    }

    public function setSets($name, $value)
    {
        
        $opt = $this->getOps($name);
        if(!empty($opt)){
            $this->getSettings()->set($opt, $value);
        }else{
            $this->getSettings()->set($name, $value);
        }
        
    }

    public function getCurentUserID()
    {

        $user = $this->getAcl()->getAuthenticationService()->getIdentity();
        if($user){
            return $user->getId();
        }
        return Null;

    }
    
    private function getRoleCurentUser()
    {

        $r = 'public';
        $rc = $this->getAcl()->getAuthenticationService()->getIdentity();
        if($rc){
            $r = $rc->getRoleId();
        }
        return $r;

    }

    private function getRoleUser($userID)
    {

        $r = $this->getUser($userID);
        if(!empty($r['role'])){
            return $r['role'];
        }
        return False;

    }

    private function getUser($userID)
    {

        $rc = $this->getConnection()->executeQuery("SELECT id, name, email, role, created FROM `user` WHERE `id` = '{$userID}' LIMIT 1;");
        if(!empty($rc)){
            return $rc->fetchAssociative();
        }
        return False;

    }

    private function getUserEntry($id)
    {
        return $this->getAdapter('users')->findEntity($id);
    }

    public function whoIt($userID = Null)
    {

        if(empty($userID)){
            $userID = $this->getCurentUserID();
        }
        $rc = $this->getConnection()->executeQuery("SELECT name, email, role FROM `user` WHERE `id` = '{$userID}' LIMIT 1;");
        if(!empty($rc)){
            return $rc->fetchAssociative();
        }
        return False;

    }

    
    public function translate($message, $textDomain = 'default', $locale = null)
    {
        return $this->getTranslator()->translate($message, $textDomain, $locale);
    }
    
    public function getStrConf($name, $param = Null)
    {

        if(is_array($name)){
            $rc = $this->getConf($name[0], $name[0]);
        }else{
            $rc = $this->getConf($name, Null);
        }
        if(!empty($rc)){
            $str = $this->translate($rc);
            if(!empty($param)){
                return vsprintf($str, $param);
            }else{
                return $str;
            }
            
        }
        return False;

    }

    private function getClient($scopes = [])
    {

        if($this->client){
            return $this->client;
        }else{
            // $filecredentials = $this->getConf('file_credentials');
            $conf = $this->getSets('credentials');
            // if(file_exists($filecredentials)){
            if(!empty($conf)){
                $credentials = json_decode($conf, true);
                try {
                    $client = new Client();
                    $client->setApplicationName("Google Drive Storage");
                    // putenv("GOOGLE_APPLICATION_CREDENTIALS=$filecredentials");
                    $client->setAuthConfig($credentials);
                    $client->useApplicationDefaultCredentials();
                    // $client->setSubject('ed@pano.pl.ua');
                    $client->addScope(Drive::DRIVE);
                    $client->addScope(Drive::DRIVE_FILE);
                    $client->addScope(Drive::DRIVE_APPDATA);
                    if(!empty($scopes)){
                        foreach($scopes as $scope) {
                            $client->addScope($scope);
                        }
                    }
                    $this->client = $client;
                    return $client;
                } catch(\Exception $e) {
                    $this->getLogger()->err((string) $e);
                }
            }
        }
        return False;

    }

    private function getDriveService($service = Null, $client = Null)
    {

        if(!empty($service)){
            $this->driveService = $service;
        }else{
            if(!empty($client)){
                $this->client = $client;
            }elseif(empty($this->client)){
                $this->client = $this->getClient();
            }
            if(empty($this->driveService)){
                try {
                    $this->driveService = new Drive($this->client);
                } catch(\Exception $e) {
                    $this->getLogger()->err((string) $e);
                }
            }
        }
        return $this->driveService;

    }

    private function createFolder($name = Null, $parentIds = Null, $service = Null)
    {

        if(!empty($parentIds)){
            if(is_array($parentIds)){
                $metaData['parents'] = $parentIds;
                $pathParent = $this->getPathById(current($parentIds));
            }else{
                $metaData['parents'][] = $parentIds;
                $pathParent = $this->getPathById($parentIds);
            }
            if($pathParent){
                $path = $pathParent.DIRECTORY_SEPARATOR.$name;
            }
        }else{
            $path = $name;
        }
        if(!empty($pathId = $this->getPathId($path))){
            return $pathId;
        }
        $metaData['name'] = $name;
        $metaData['mimeType'] = 'application/vnd.google-apps.folder';
        $opt['supportsAllDrives'] = True;
        $opt['fields'] = 'id';
        try {
            $fileMetadata = new DriveFile($metaData);
            $file = $this->getDriveService($service)->files->create($fileMetadata, $opt);
            $this->setPathId($file->id, $path);
            return $file->id;
        } catch(\Exception $e) {
            $this->getLogger()->err((string) $e);
            return False;
        }

    }

    private function getPath($path, $service = Null)
    {

        $currentId = False;
        $paths = explode("/", $path);
        $parents = [];
        for($i = 0; $i < count($paths); $i++){
            $parent = Null;
            $current = $paths[$i];
            if(isset($parents[$i])){
                $parent = $parents[$i];
            }
            if(strpos($current, "Id=") !== false){
                $currentId = substr($current, 3);
            }elseif(!$currentId = $this->findPath($current, $parent, $service)){
                $currentId = $this->createFolder($current, substr($parent, 3), $service);
            }
            if(($i+1) < count($paths)){
                $parents[$i+1] = 'Id='.$currentId;
            }
            // $rc[$i]['current'] = $current;
            // $rc[$i]['currentId'] = $currentId;
            // if(isset($parent)){
            //     $rc[$i]['parent'] = $parent;
            // }
        }
        return $currentId;

    }

    private function getPathId($path)
    {

        $rc = $this->getConnection()->executeQuery("SELECT id FROM `gds_path_id` WHERE `path` = '{$path}' LIMIT 1;");
        if(!empty($rc)){
            $r = $rc->fetchAssociative();
            if(!empty($r['id'])){
                return $r['id'];
            }
        }
        return False;

    }

    private function getPathById($id)
    {

        $rc = $this->getConnection()->executeQuery("SELECT path FROM `gds_path_id` WHERE `id` = '{$id}' LIMIT 1;");
        if(!empty($rc)){
            $r = $rc->fetchAssociative();
            if(!empty($r['path'])){
                return $r['path'];
            }
        }
        return False;

    }

    private function setPathId($id, $path)
    {

        if(!empty($pathID = $this->getPathId($path))){
            return $pathID;
        }
        if(!empty($pathByID = $this->getPathById($id))){
            return $pathByID;
        }
        if(!empty($id) && !empty($path)){
            $this->getConnection()->executeQuery("INSERT INTO `gds_path_id` (`id`, `path`) VALUES ('$id','$path')");
            return True;
        }
        return False;

    }

    private function deletePathId($id = Null, $path = Null)
    {

        if(!empty($id)){
            $this->getConnection()->executeQuery("DELETE FROM `gds_path_id` WHERE `id` = '{$id}';");
        }
        if(!empty($path)){
            $this->getConnection()->executeQuery("DELETE FROM `gds_path_id` WHERE `path` LIKE '{$path}%';");
        }

    }

    public function getParentPathId($path, $service = Null)
    {

        $remote_storage_id = $this->getSets('parent');
        if($remote_storage_id){
            $remote_storage = $this->getPathById($remote_storage_id);
            if($remote_storage && !empty($path)){
                $curPath = $remote_storage.DIRECTORY_SEPARATOR.$path;
                $curId = $this->getPathId($curPath);
                if($curId && $this->getDriveService($service)->files->get($curId, ['supportsAllDrives' => True])){
                    return $curId;
                }else{
                    return $this->createParentPathId(dirname($curPath), basename($path), $service);
                }
            }
        }
        return False;

    }

    public function createParentPathId($parentPath, $curPath, $service = Null)
    {
        
        $parentId = $this->getPathId($parentPath);
        if($parentId && $this->getDriveService($service)->files->get($parentId, ['supportsAllDrives' => True])){
            return $this->createFolder($curPath, $parentId, $service);
        }else{
            $parentId = $this->createParentPathId(dirname($parentPath), basename($parentPath), $service);
            return $this->createFolder($curPath, $parentId, $service);
        }

    }

    private function cleanerGDSEmptyFolder($path, $service = Null)
    {

        $remote_storage_id = $this->getSets('parent');
        if($remote_storage_id){
            $remote_storage = $this->getPathById($remote_storage_id);
            if($remote_storage && !empty($path)){
                $curPath = $remote_storage.DIRECTORY_SEPARATOR.$path;
                $curId = $this->getPathId($curPath);
                $list = $this->getList($curId, 1);
                if($list['files']){
                    return;
                }else{
                    $this->deleteIt($curId);
                    $this->cleanerGDSEmptyFolder(dirname($path), $service);
                }
            }
        }
        return False;

    }

    private function cleanerGDSEmptyFolderOLD($path, $service = Null)
    {

        $paths = explode("/", $path);
        $currents = [];
        $parents = [];
        for($i = 0; $i < count($paths); $i++){
            $parent = Null;
            $current = $paths[$i];
            if(isset($parents[$i])){
                $parent = $parents[$i];
            }
            if(strpos($current, "Id=") !== false){
                $currentId = substr($current, 3);
            }else{
                $currentId = $this->findPath($current, $parent, $service);
            }
            if($currentId){
                $currents[$i] = $currentId;
                if(($i+1) < count($paths)){
                    $parents[$i+1] = 'Id='.$currentId;
                }
            }
        }

        for($a = count($paths)-1; $a > 0; $a--){
            if(isset($currents[$a])){
                $list = $this->getList($currents[$a], 1);
                if(!$list['files']){
                    // $this->deleteIt($currents[$a]);
                }else{
                    return;
                }
            }
        }

        return $currents;
        // return;

    }

    private function findPath($name = Null, $parent = Null, $service = Null)
    {

        $this->getDriveService($service);
        try {            
            $opt['q'] = "name = '$name'";
            if(!empty($parent)){
                if(strpos($parent, "Id=") !== false){
                    $parents = substr($parent, 3);
                }else{
                    $parents = $this->findPath($parent);
                }
            }
            if(!empty($parents)){
                // echo $parents.'<br>';
                $opt['q'] .= " and '$parents' in parents";
            }
            $opt['q'] .= " and mimeType='application/vnd.google-apps.folder'";
            if(!empty($driver = $this->getSets('driver'))){
                $opt['driveId'] = $driver;
                $opt['corpora'] = 'drive';
            }
            $opt['supportsAllDrives'] = True;
            $opt['includeItemsFromAllDrives'] = True;
            $opt['fields'] = 'nextPageToken, files(id, name)';
            $response = $this->driveService->files->listFiles($opt);
            if(!empty($response) && !empty($response->files)){
                $result = current($response->files);
                if(!empty($result)){
                    return $result->id;
                }
            }
        } catch(\Exception $e) {
           $this->getLogger()->err((string) $e);
        }
        return False;

    }

    private function deleteIt($fileId = Null, $service = Null)
    {

        try {
            if(!empty($this->getSets('driver'))){
                $file = new DriveFile();
                $file->setTrashed(true);
                $rc = $this->getDriveService($service)->files->update($fileId, $file, ['supportsAllDrives' => True]);
            }else{
                $rc = $this->getDriveService($service)->files->delete($fileId, ['supportsAllDrives' => True]);
            }
            if($rc){
                if(!empty($path = $this->getPathById($fileId))){
                    $this->deletePathId(Null, $path);
                }else{
                    $this->deletePathId($fileId);
                }
                return $rc;
            }            
        } catch(\Exception $e) {
            $this->getLogger()->err((string) $e);
        }
        return False;

    }

    private function downloadFile($fileId = Null, $service = Null)
    {

        $client = $this->getClient();
        $service = $this->getDriveService();
        //Download in 1 MB chunks
        $chunkSizeBytes = 1 * 1024 * 1024;
        $chunkStart     = 0;

    // get the authorized Guzzle HTTP Client from Google_Client
        // $http = $client->authorize();

    // get the file ID and file size
        // $files    = $service->files->listFiles( [
        //     'q'      => "name='Розробка.mp4' and '1xGXw4o8BaoLib7PoOm3eCi-7Mi4y9gYi' in parents",
        //     'fields' => 'files(id,size)',
        // ] );
        // $fileId   = $files[0]->id;
        // $fileSize = intval( $files[0]->size );

        $path = OMEKA_PATH.'/files/original/';

    // make a call for each chunk and write it to a file
        $fileHandle = fopen( $path . 'Розробка.mp4', 'a+' );
        // $logs = fopen(CO_THEME_DOC_ROOT .'logs.txt', 'a');
        // do {
        //     $chunkEnd   = $chunkStart + $chunkSizeBytes;
        //     $response   = $http->request(
        //         'GET',
        //         sprintf( '/drive/v3/files/%s', $fileId ),
        //         [
        //             'query'   => [ 'alt' => 'media' ],
        //             'headers' => [
        //                 'Range' => sprintf( 'bytes=%s-%s', $chunkStart, $chunkEnd ),
        //             ],
        //         ]
        //     );
            // $chunkStart = $chunkEnd + 1;
            $response = $this->driveService->files->get($fileId, ['supportsAllDrives' => True, 'alt' => 'media']);

            fwrite( $fileHandle, $response->getBody()->getContents() );
            // fwrite($logs, $response->getHeaderLine( 'Content-Length' ) ."\n");
        // } while ( $response->getHeaderLine( 'Content-Length' ) > 0 );

    // close the file handle
        // fclose( $logs );
        fclose( $fileHandle );
        
    }

    private function uploadingFile(Array $opt, $service = Null)
    {

        $chunkSizeBytes = 5 * 1024 * 1024;
        $fileName = $opt['name'];
        $parentId = $opt['parents'];
        $metaData['name'] = $opt['name'];
        $metaData['parents'] = [$opt['parents']];
        if(!empty($opt['originalFilename'])){
            $metaData['originalFilename'] = $opt['originalFilename'];
        }
        if(!empty($opt['sha256'])){
            $sha256 = $opt['sha256'];
        }else{
            $sha256 = hash_file('sha256', $opt['file']);
        }
        if(!empty($opt['mimeType'])){
            $mimeType = $opt['mimeType'];
        }else{
            $mimeType = mime_content_type($opt['file']);
        }
        if(!empty($opt['fileSize'])){
            (int) $fileSize = $opt['fileSize'];
        }else{
            (int) $fileSize = filesize($opt['file']);
        }

        $fileMetadata = new DriveFile($metaData);
        if($fileSize > $chunkSizeBytes){
            $this->getClient()->setDefer(true);
            $request = $this->getDriveService($service)->files->create($fileMetadata, ['supportsAllDrives' => True]);
            $media = new MediaFileUpload(
                $this->getClient(),
                $request,
                $mimeType,
                null,
                true,
                $chunkSizeBytes
            );
            $media->setFileSize($fileSize);

            $status = false;
            $handle = fopen($opt['file'], "rb");
            $n = 1;
            $nall = round($fileSize/$chunkSizeBytes, 0, PHP_ROUND_HALF_UP);
            while (!$status && !feof($handle)) {
                $this->getLogger()->info('File: '.$opt['file']."\r\nChunk: ".$n.'/'.$nall."\r\nFileSize: ".$fileSize."\r\nUploaded: ".($chunkSizeBytes*$n));
                $chunk = fread($handle, $chunkSizeBytes);
                $status = $media->nextChunk($chunk);
                $n++;
            }
            fclose($handle);
            $this->getClient()->setDefer(false);

            if($status != false) {
                if(!$file = $this->searchFile("name = '$fileName' and '$parentId' in parents", $service)){
                    $file = false;
                }
            }                    

        }else{
            $content = file_get_contents($opt['file']);
            $file = $this->getDriveService($service)->files->create($fileMetadata, [
                'data' => $content,
                'mimeType' => $mimeType,
                'supportsAllDrives' => True,
                'uploadType' => 'multipart',
                'fields' => 'id, name, parents, sha256Checksum, trashed'
            ]);
        }
        if($sha256 == $file->sha256Checksum){
            return $file->id;
        }
        return False;

    }

    private function uploadFile(Array $opt, $service = Null)
    {

        try {
            $fileName = $opt['name'];
            $parentId = $opt['parents'];
            if(!$file = $this->searchFile("name = '$fileName' and '$parentId' in parents", $service)){
                return $this->uploadingFile($opt, $service);
            }else{
                if(!empty($opt['sha256'])){
                    $sha256 = $opt['sha256'];
                }else{
                    $sha256 = hash_file('sha256', $opt['file']);
                }
                if($sha256 == $file->sha256Checksum){
                    if($file->trashed){
                        $upFile = new DriveFile();
                        $upFile->setTrashed(false);
                        $this->getDriveService($service)->files->update($file->id, $upFile, ['supportsAllDrives' => True]);
                    }
                    return $file->id;
                }else{
                    return $this->uploadingFile($opt, $service);
                }
            }
        } catch(\Exception $e) {
            $this->getLogger()->err((string) $e);
        }
        return False;

    }

    private function moveFileToFolder($fileId, $folderId, $service = Null)
    {

        $this->getDriveService($service);
        try {
            $emptyFileMetadata = new DriveFile();
            $file = $this->driveService->files->get($fileId, ['supportsAllDrives' => True, 'fields' => 'parents']);
            $previousParents = join(',', $file->parents);
            $file = $this->driveService->files->update($fileId, $emptyFileMetadata, [
                'supportsAllDrives' => True,
                'addParents' => $folderId,
                'removeParents' => $previousParents,
                'fields' => 'id, parents']);
            return $file->parents;
        } catch(\Exception $e) {
            echo "Error Message: ".$e;
        }

    }

    private function getFileContent($fileId, $service = Null)
    {

        $this->getDriveService($service);
        try {
            $response = $this->driveService->files->get($fileId, ['supportsAllDrives' => True, 'alt' => 'media']);
            return $response->getBody()->getContents();
        } catch(\Exception $e) {
            echo "Error Message: ".$e;
        }

    }

    private function getFile($fileName, $parentIds = Null, $service = Null)
    {

        $this->getDriveService($service);
        try {
            $q = "name = '$fileName'";
            if(!empty($parentIds)) {
                $q .= " and $parentIds in parents";
            }
            $files = $this->searchFiles($q, 1, $service);
            if(!empty($files)){
                foreach($files as $file) {
                    if($file->name == $fileName) {
                        return $this->getFileContent($file->id, $service);
                    }
                }
            }
            return False;
        } catch(\Exception $e) {
            echo "Error Message: ".$e;
        }

    }

    private function getListFiles($opt = [], $service = Null)
    {

        $this->getDriveService($service);
        if(!empty($driver = $this->getSets('driver'))){
            $opt['driveId'] = $driver;
            $opt['corpora'] = 'drive';
        }
        $opt['supportsAllDrives'] = True;
        $opt['includeItemsFromAllDrives'] = True;
        if(!isset($opt['fields'])){
            $opt['fields'] = 'nextPageToken, files(id, name, parents)';
        }
        try {
            return $this->driveService->files->listFiles($opt);
        } catch(\Exception $e) {
            $this->getLogger()->err((string) $e);
            return False;
        }

    }

    private function getList($parent = Null, $limit = Null, $service = Null)
    {

        $q = 'trashed = false';
        if(!empty($parent)){
            $q .= " and '$parent' in parents";
        }
        $opt['q'] = $q;
        if(!empty($limit)){
            $opt['pageSize'] = $limit;
        }
        return $this->getListFiles($opt, $service);

    }

    private function getListFolder($parent = Null, $limit = Null, $service = Null)
    {

        $q = 'trashed = false and ';
        if(!empty($parent)){
            $q .= "'$parent' in parents and ";
        }elseif(!empty($driver = $this->getSets('driver'))){
            $q .= "'$driver' in parents and ";
        }
        $q .= "mimeType='application/vnd.google-apps.folder'";
        $opt['q'] = $q;
        if(!empty($limit)){
            $opt['pageSize'] = $limit;
        }
        return $this->getListFiles($opt, $service);

    }

    private function searchFiles($q, $limit = 10, $service = Null)
    {

        return $this->getListFiles(['q' => $q, 'pageSize' => $limit, 'fields' => 'nextPageToken, files(id, name, parents, sha256Checksum, trashed)'], $service);

    }

    private function searchFile($q, $service = Null)
    {

        $rc = $this->getListFiles(['q' => $q, 'pageSize' => 1, 'fields' => 'nextPageToken, files(id, name, parents, sha256Checksum, trashed)'], $service);
        if(!empty($rc)){
            if(!empty($rc[0])){
                return $rc[0];
            }else{
                return $rc;
            }
        }
        return False;

    }

    private function getMediaByStorageID($StorageId)
    {

        $rc = $this->connect->executeQuery("SELECT * FROM `media` WHERE `storage_id` LIKE '%$StorageId' LIMIT 1;");
        if(!empty($rc)){
            return $rc->fetchAssociative();
        }
        return False;

    }


    private function cleanerHostEmptyFolder($path)
    {

        $root = OMEKA_PATH.DIRECTORY_SEPARATOR.'files';
        $dests = ['original', 'large', 'medium', 'square'];
        foreach($dests as $dest){
            $this->cleaningHostEmptyFolder($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$path, $root.DIRECTORY_SEPARATOR.$dest);
        }

    }

    private function cleaningHostEmptyFolder($path, $stopPath = Null)
    {

        if($this->getConf('developing')){
            $this->getLogger()->info('Cleaning Empty Folder: '.$path);
        }
        if($path != $stopPath && $path != DIRECTORY_SEPARATOR && file_exists($path) && is_dir($path)){
            $cont = glob($path.DIRECTORY_SEPARATOR.'*');
            if(!empty($cont)){
                if($this->getConf('developing')){
                    $this->getLogger()->info('Folder no Empty: '.$path);
                }
                return;
            }else{
                try{
                    rmdir($path);
                } catch(\Exception $e) {
                    $this->getLogger()->err((string) $e);
                }
                $this->cleaningHostEmptyFolder(dirname($path), $stopPath);
            }
        }

    }

}
