<?php declare(strict_types=1);
/*
 * GoogleDriveStorage
 *
 * Add roles to users and resources to manage the access rights and the
 * resource visibility in a more flexible way.
 *
 * @copyright Volodimir Shumeyko, 2024-2026
 * @license http://www.cecill.info/licences/Licence_CeCILL_V2.1-en.txt
 *
 */
namespace GoogleDriveStorage;

require_once __DIR__ . '/src/TraitGeneral.php';
require_once __DIR__ . '/src/TraitModule.php';

// use Doctrine\ORM\Events;
use Omeka\Module\AbstractModule;
// use Omeka\Permissions\User;
use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Mvc\MvcEvent;
use Omeka\Entity\Media;
use Laminas\View\Renderer\PhpRenderer;
// use Laminas\Mvc\Controller\AbstractController;
// use Laminas\Permissions\Acl\Assertion\AssertionAggregate;
use GoogleDriveStorage\TraitGeneral;
use GoogleDriveStorage\TraitModule;

/**
 * GoogleDriveStorage
 *
 * Add roles to users and resources to manage the access in a more flexible way.
 */
class Module extends AbstractModule
{

    use TraitGeneral;
    use TraitModule;

    // const NAMESPACE = __NAMESPACE__;

    // protected $acl;
    // protected $config;
    // protected $settings;

    // public function init()
    // {
    //     // Hook into the service manager to override isAllowed method
    //     $this->getServiceLocator()->get('Omeka\Permissions\User')->setIsAllowedCallback(function($user, $resource, $action) {
    //         return $this->isAllowed($user, $resource, $action);
    //     });
    // }

    public function onBootstrap(MvcEvent $event): void
    {

        parent::onBootstrap($event);
        // $this->onInit();
        $this->setMvcEvent($event);
        // $this->setFileStoreAlias();
        $this->addDefAclRules();
        require __DIR__ . '/vendor/autoload.php';

    }

    /**
     * Add ACL rules for this module.
     */

    protected function addDefAclRules()
    {

        $this->getAcl()
            ->allow(
                [
                    $this->getAcl()::ROLE_GLOBAL_ADMIN,
                    $this->getAcl()::ROLE_SITE_ADMIN,
                ],
                [
                    \GoogleDriveStorage\Controller\Admin\StorageController::class
                ]
            );

    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
       
        $sharedEventManager->attach(
            \Omeka\Api\Adapter\ItemAdapter::class,
            'api.hydrate.pre',
            [$this, 'onApiHydratePreItem']
        );

        $sharedEventManager->attach(
            \Omeka\Api\Adapter\ItemAdapter::class,
            'api.create.post',
            [$this, 'afterSaveItem'],
            -1000
        );
        $sharedEventManager->attach(
            \Omeka\Api\Adapter\ItemAdapter::class,
            'api.update.post',
            [$this, 'afterSaveItem'],
            -1000
        );
        $sharedEventManager->attach(
            \Omeka\Api\Adapter\ItemAdapter::class,
            'api.delete.post',
            [$this, 'afterDeleteItem'],
            -1000
        );

        $sharedEventManager->attach(
            \Omeka\Api\Adapter\MediaAdapter::class,
            'api.create.post',
            [$this, 'afterSaveMedia'],
            -1000
        );
        $sharedEventManager->attach(
            \Omeka\Api\Adapter\MediaAdapter::class,
            'api.update.post',
            [$this, 'afterSaveMedia'],
            -1000
        );
        $sharedEventManager->attach(
            \Omeka\Api\Adapter\MediaAdapter::class,
            'api.delete.post',
            [$this, 'afterDeleteMedia'],
            -1000
        );

        $sharedEventManager->attach(
            'Omeka\Controller\Admin\Item',
            'view.layout',
            [$this, 'addActionsToItemBrowse']
        );

        $sharedEventManager->attach(
            'Omeka\Controller\Admin\Media',
            'view.layout',
            [$this, 'addActionsToMediaBrowse']
        );

    }

    public function addAdminResourceHeaders(Event $event): void
    {

        /** @var \Laminas\View\Renderer\PhpRenderer $view */
        $view = $event->getTarget();
        $plugins = $view->getHelperPluginManager();
        $params = $plugins->get('params');
        $action = $params->fromRoute('action');
        if (!in_array($action, ['add', 'edit'])) {
            return;
        }
        $assetUrl = $view->plugin('assetUrl');
        $view->headLink()
            ->appendStylesheet($assetUrl('css/gds-upload.css', 'GoogleDriveStorage'));
        $view->headScript()
            ->appendFile($assetUrl('vendor/flowjs/flow.min.js', 'GoogleDriveStorage'), 'text/javascript', ['defer' => 'defer'])
            ->appendFile($assetUrl('js/gds-upload.js', 'GoogleDriveStorage'), 'text/javascript', ['defer' => 'defer']);

    }

    public function getConfigForm(PhpRenderer $renderer)
    {

        return $this->redirecToURL($renderer->url('admin/google-drive-storage-settings', ['action' => 'edit']));

    }

    /**
     * Override default file store alias to use Any Cloud module for uploads instead.
     */
    // private function setFileStoreAlias(): void
    // {
        
    //     $adapterenabled = $this->getSets('adapterenabled');
    //     if (!empty($adapterenabled)) {
    //         // $this->serviceLocator->setAlias('Omeka\File\Store', File\Store\Cloud::class);
    //     }

    // }

    public function onApiHydratePreItem(Event $event): void
    {

        // echo '<pre>';

        $routeMatch = $this->getServiceLocator()->get('Application')->getMvcEvent()->getRouteMatch();
        if(!empty($routeMatch) && is_object($routeMatch) && method_exists($routeMatch, 'getParam')){
            if($routeMatch->getParam('__ADMIN__') && $routeMatch->getParam('action') && ($routeMatch->getParam('action') == 'add' || $routeMatch->getParam('action') == 'edit')){
                $item = $event->getParam('entity');
                $request = $event->getParam('request');
                $mediasData = $request->getValue('o:media', []);
                $retainMedia = [];
                if(!empty($mediasData)){
                    foreach ($mediasData as $mediaData) {
                        if (isset($mediaData['o:id'])) {
                            $retainMedia[] = $mediaData['o:id'];
                        }
                    }
                }
                $medias = $item->getMedia();
                if(!empty($medias) && in_array($request->getOperation(), ['add', 'create', 'edit', 'update'])){
                    foreach ($medias as $media) {
                        if ($media->getIngester() == 'gds-upload' && !in_array($media->getId(), $retainMedia)) {
                            $data = $media->getData();
                            if(!empty($data['GDS_FID'])){
                                if($this->getConf('developing')){
                                    $this->getLogger()->info('Delete file for Media ID: '.$media->getId(), $data);
                                    $this->getLogger()->info('Request: ', [$request->getOperation(), $request->getContent()]);
                                }
                                $this->deleteIt($data['GDS_FID']);
                            }
                        }
                    }
                }
            }
        }
        // echo '</pre>';
        // exit;

    }

    public function afterSaveItem(Event $event): void
    {
        $item = $event->getParam('response')->getContent();
        foreach ($item->getMedia() as $media) {
            $this->saveMedia($media, $item);
        }
    }

    public function afterSaveMedia(Event $event): void
    {
        $media = $event->getParam('response')->getContent();
        $this->saveMedia($media, $media->getItem());
    }

    protected function saveMedia(Media $media, $item): void
    {

        $ingester = $media->getIngester();
        $compatible_ingesters = $this->getConf('compatible_ingesters');
      
        if(in_array($ingester, $compatible_ingesters)){
            $filename = (string) $media->getFilename();
            $storageDir = dirname($filename);
            if($this->getSets('google_drive_storage_use_path_storage') == 'true'){
                $newpath = $this->newPathStorage($item);
                $extension = $media->getExtension();
                $destFilename = $media->getStorageId();
                $thumbnailFilename = $media->getStorageId().'.jpg';
                if($extension !== null){
                    $destFilename .= '.'.$extension;
                    
                }

                $BASENAME = pathinfo($media->getStorageId(), PATHINFO_BASENAME);
                $newStorageId = $newpath.DIRECTORY_SEPARATOR.$BASENAME;

                $root = OMEKA_PATH.DIRECTORY_SEPARATOR.'files';
                $dest = 'original';
                if(!file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath)){
                    mkdir($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath, 0755, True);
                }
                $result = False;
                if(file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$filename) && !file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath.DIRECTORY_SEPARATOR.$destFilename) && 
                $media->getStorageId() !== $newStorageId){
                    $result = rename($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$filename, $root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath.DIRECTORY_SEPARATOR.$destFilename);
                }

                if($result){
                    $dests = ['large', 'medium', 'square'];
                    foreach($dests as $dest){
                        if(!file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath)){
                            mkdir($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath, 0755, True);
                        }   
                        if(file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$thumbnailFilename) && !file_exists($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath.DIRECTORY_SEPARATOR.$thumbnailFilename)){
                            rename($root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$thumbnailFilename, $root.DIRECTORY_SEPARATOR.$dest.DIRECTORY_SEPARATOR.$newpath.DIRECTORY_SEPARATOR.$thumbnailFilename);
                        }
                    }
                    
                    $media->setStorageId($newStorageId);
                    $this->getEntityManager()->persist($media);
                    $this->getEntityManager()->flush();
                }

            }

            if($this->getConf('developing')){
                ob_start();
                echo "On SaveMedia\r\n";
            }
            $this->cleanerHostEmptyFolder($storageDir);
            if($this->getConf('developing')){
                $this->getLogger()->info(ob_get_clean());
            }

        }

        if($ingester == 'gds-upload'){
            $data = $media->getData();
            if(empty($data['GDS_FID'])){
                $jobDispatcher = $this->serviceLocator->get('Omeka\JobDispatcher');
                $params = [
                    'process' => 'PutItemFilesToStore',
                    'itemId' => $item->getId()
                ];
                $jobDispatcher->dispatch(\GoogleDriveStorage\Job\PutItemFilesToStore::class, $params);
            }

        }  

        return;

    }

    private function newPathStorage($item)
    {

        if(method_exists($item, 'getId')){
            $itemID = (string) $item->getId();
        }elseif(method_exists($item, 'id')){
            $itemID = (string) $item->id();
        }else{
            return;
        }

        (int) $depth = $this->getSets('google_drive_storage_depth_path_in_storage');
        (int) $maxlen = $this->getSets('google_drive_storage_name_length_folder_in_storage');

        $r = '';        
        $len = strlen($itemID);
        if($len < $maxlen){
            $pre = '';
            for($a=0; $a<($maxlen-$len); $a++){
                $pre .= '0';
            }
            $itemID = $pre.$itemID;
        }

        if($depth <= $len){
            $d = $depth;
        }else{
            $d = $len;            
        }

        for($i=0; $i<$d; $i++){
            $sub = substr($itemID, ($i*$maxlen), (int) $maxlen);
            $sublen = strlen($sub);
            if($sublen < $maxlen){
                $pre = '';
                for($a=0; $a<($maxlen-$sublen); $a++){
                    $pre .= '0';
                }
                $sub = $pre.$sub;
            }
            $r .= $sub.DIRECTORY_SEPARATOR;
        }
        $r .= '_'.$itemID;
        return $r;

    }

    /**
     * Remove attached files of items in storage.
     * Remove folders for attached files of items.
     *
     * The default files are removed with the standard process.
     */
    public function afterDeleteItem(Event $event): void
    {

        $item = $event->getParam('response')->getContent();
        foreach ($item->getMedia() as $media) {
            $this->deleteMedia($media);
        }

    }

    /**
     * Remove attached files in storage.
     * Remove folders for attached files.
     *
     * The default files are removed with the standard process.
     */
    public function afterDeleteMedia(Event $event): void
    {

        $media = $event->getParam('response')->getContent();
        $this->deleteMedia($media);

    }

    public function deleteMedia($media): void
    {

        $ingester = $media->getIngester();
        $compatible_ingesters = $this->getConf('compatible_ingesters');
        if($ingester == 'gds-upload'){
            $data = $media->getData();
            if(!empty($data['GDS_FID'])){
                $this->deleteIt($data['GDS_FID']);
            }
        }
        if(in_array($ingester, $compatible_ingesters)){
            $filename = (string) $media->getFilename();
            $storageDir = dirname($filename);
            if($this->getConf('developing')){
                ob_start();
                echo "On DeleteMedia\r\n";
            }
            $this->cleanerEmptyFolder($storageDir);
            if($this->getConf('developing')){
                $this->getLogger()->info(ob_get_clean());
            }
        }

    }

    public function addActionsToItemBrowse(Event $event): void
    {

        $view = $event->getTarget();
        $params = $view->params()->fromRoute();
        if(!empty($params['action']) && $params['action'] == 'browse'){
            $plugins = $view->getHelperPluginManager();
            $translate = $plugins->get('translate');
            $vars = $view->vars();
            $need[] = '/(<\/select>\n.+<div class="batch-actions">)/i';
            $need[] = '/(<script>\n\/\/ Complete the batch delete form after confirmation.)/i';
            $replace[] = '
        <option value="move-to-gds-selected" disabled="true">'.$translate('Move to Google Drive Storage').'</option>
        <option value="move-to-host-selected" disabled="true">'.$translate('Move to Host').'</option>
    </select>
    <div class="batch-actions">
        <a class="button sidebar-content move-to-gds-selected" data-sidebar-selector="#sidebar-move-to-gds-selected">'.$translate('Go').'</a>
        <a class="button sidebar-content move-to-host-selected" data-sidebar-selector="#sidebar-move-to-host-selected">'.$translate('Go').'</a>
';
            $replace[] = '

<div id="sidebar-move-to-gds-selected" class="sidebar">'.
    $view->hyperlink('', '#', [
        'class' => 'sidebar-close o-icon-close',
        'title' => $translate('Close'),
    ]).'
    <div class="sidebar-content">
        <div id="sidebar-confirm">
            <h3>'.$translate('Move to Google Drive Storage').'</h3>
            <p>'.$translate('Are you sure you would like move Media to Google Drive Storage selected Items?').'</p>
            <p class="error">'.sprintf(
                $translate('%1$s: this action will move Media of %2$s Items.'),
                sprintf('<strong>%s</strong>', $translate('Warning')),
                '<strong><span id="move-to-gds-selected-count"></span></strong>'
            ).'</p>
            <form method="POST" name="confirmform" action="/admin/google-drive-storage/move-togds" id="confirm-move-to-gds-selected">
                <input type="submit" name="submit" value="'.$translate('Apply').'">
            </form>
        </div>
    </div>
</div>

<div id="sidebar-move-to-host-selected" class="sidebar">'.
    $view->hyperlink('', '#', [
        'class' => 'sidebar-close o-icon-close',
        'title' => $translate('Close'),
    ]).'
    <div class="sidebar-content">
        <div id="sidebar-confirm">
            <h3>'.$translate('Move to Host').'</h3>
            <p>'.$translate('Are you sure you would like move Media to Host selected Items?').'</p>
            <p class="error">'.sprintf(
                $translate('%1$s: this action will move Media of %2$s Items.'),
                sprintf('<strong>%s</strong>', $translate('Warning')),
                '<strong><span id="move-to-host-selected-count"></span></strong>'
            ).'</p>
            <form method="POST" name="confirmform" action="/admin/google-drive-storage/move-to-host" id="confirm-move-to-host-selected">
                <input type="submit" name="submit" value="'.$translate('Apply').'">
            </form>
        </div>
    </div>
</div>

<script>
// Complete the batch delete form after confirmation.

$(\'#confirm-move-to-gds-selected, #confirm-move-to-host-selected\').on(\'submit\', function(e) {
    var confirmForm = $(this);
    $(\'#batch-form\').find(\'input[name="resource_ids[]"]:checked\').each(function() {
        confirmForm.append($(this).clone().prop(\'disabled\', false).attr(\'type\', \'hidden\'));
    });
});

$(\'.move-to-gds-selected\').on(\'click\', function(e) {
    var inputs = $(\'input[name="resource_ids[]"]\');
    $(\'#move-to-gds-selected-count\').text(inputs.filter(\':checked\').length);
});

$(\'.move-to-host-selected\').on(\'click\', function(e) {
    var inputs = $(\'input[name="resource_ids[]"]\');
    $(\'#move-to-host-selected-count\').text(inputs.filter(\':checked\').length);
});

';

            $content = $vars->offsetGet('content');
            $content = preg_replace($need, $replace, $content);
            $vars->offsetSet('content', $content);
        }

    }

    public function addActionsToMediaBrowse(Event $event): void
    {

        $view = $event->getTarget();
        $params = $view->params()->fromRoute();
        if(!empty($params['action']) && $params['action'] == 'browse'){
            $plugins = $view->getHelperPluginManager();
            $translate = $plugins->get('translate');
            $vars = $view->vars();
            $need[] = '/(<\/select>\n.+<div class="batch-actions">)/i';
            $need[] = '/(<script>\n\/\/ Complete the batch delete form after confirmation.)/i';
            $replace[] = '
        <option value="move-to-gds-selected" disabled="true">'.$translate('Move to Google Drive Storage').'</option>
        <option value="move-to-host-selected" disabled="true">'.$translate('Move to Host').'</option>
    </select>
    <div class="batch-actions">
        <a class="button sidebar-content move-to-gds-selected" data-sidebar-selector="#sidebar-move-to-gds-selected">'.$translate('Go').'</a>
        <a class="button sidebar-content move-to-host-selected" data-sidebar-selector="#sidebar-move-to-host-selected">'.$translate('Go').'</a>
';
            $replace[] = '

<div id="sidebar-move-to-gds-selected" class="sidebar">'.
    $view->hyperlink('', '#', [
        'class' => 'sidebar-close o-icon-close',
        'title' => $translate('Close'),
    ]).'
    <div class="sidebar-content">
        <div id="sidebar-confirm">
            <h3>'.$translate('Move to Google Drive Storage').'</h3>
            <p>'.$translate('Are you sure you would like move selected Media to Google Drive Storage?').'</p>
            <p class="error">'.sprintf(
                $translate('%1$s: this action will move %2$s Medias.'),
                sprintf('<strong>%s</strong>', $translate('Warning')),
                '<strong><span id="move-to-gds-selected-count"></span></strong>'
            ).'</p>
            <form method="POST" name="confirmform" action="/admin/google-drive-storage/put-togds" id="confirm-move-to-gds-selected">
                <input type="submit" name="submit" value="'.$translate('Apply').'">
            </form>
        </div>
    </div>
</div>

<div id="sidebar-move-to-host-selected" class="sidebar">'.
    $view->hyperlink('', '#', [
        'class' => 'sidebar-close o-icon-close',
        'title' => $translate('Close'),
    ]).'
    <div class="sidebar-content">
        <div id="sidebar-confirm">
            <h3>'.$translate('Move to Host').'</h3>
            <p>'.$translate('Are you sure you would like move selected Media to Host?').'</p>
            <p class="error">'.sprintf(
                $translate('%1$s: this action will move %2$s Medias.'),
                sprintf('<strong>%s</strong>', $translate('Warning')),
                '<strong><span id="move-to-host-selected-count"></span></strong>'
            ).'</p>
            <form method="POST" name="confirmform" action="/admin/google-drive-storage/get-to-host" id="confirm-move-to-host-selected">
                <input type="submit" name="submit" value="'.$translate('Apply').'">
            </form>
        </div>
    </div>
</div>

<script>
// Complete the batch delete form after confirmation.

$(\'#confirm-move-to-gds-selected, #confirm-move-to-host-selected\').on(\'submit\', function(e) {
    var confirmForm = $(this);
    $(\'#batch-form\').find(\'input[name="resource_ids[]"]:checked\').each(function() {
        confirmForm.append($(this).clone().prop(\'disabled\', false).attr(\'type\', \'hidden\'));
    });
});

$(\'.move-to-gds-selected\').on(\'click\', function(e) {
    var inputs = $(\'input[name="resource_ids[]"]\');
    $(\'#move-to-gds-selected-count\').text(inputs.filter(\':checked\').length);
});

$(\'.move-to-host-selected\').on(\'click\', function(e) {
    var inputs = $(\'input[name="resource_ids[]"]\');
    $(\'#move-to-host-selected-count\').text(inputs.filter(\':checked\').length);
});

';

            $content = $vars->offsetGet('content');
            $content = preg_replace($need, $replace, $content);
            $vars->offsetSet('content', $content);
        }

    }

}
