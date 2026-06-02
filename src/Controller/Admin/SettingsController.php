<?php declare(strict_types=1);

namespace GoogleDriveStorage\Controller\Admin;

// use RolesManager\Form\RoleAddForm;
// use RolesManager\Form\RoleModForm;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\JsonModel;
use Laminas\View\Model\ViewModel;
use Omeka\Form\ConfirmForm;
// use Omeka\Form\VocabularyForm;
use Omeka\Stdlib\Message;

// use Omeka\Form\ModuleStateChangeForm;
use Omeka\Module\Exception\ModuleCannotInstallException;
// use Omeka\Module\Manager as OmekaModuleManager;
// use Laminas\ModuleManager\ModuleManager;
use Omeka\Mvc\Exception;
use Laminas\Form\Form;
use Laminas\Form\Element;
// use Laminas\Form\Element\Number;

// use Omeka\Module\Manager;

// use Common\Form\Element as CommonElement;

// use Laminas\View\Renderer\PhpRenderer;
// use Omeka\Stdlib\RdfImporter;
use GoogleDriveStorage\TraitGeneral;
use Google\Client;
use Google\Service\Drive;

class SettingsController extends AbstractActionController
{

    use TraitGeneral;

    public function __construct($serviceLocator, $requestedName, $options)
    {

        $this->setServiceLocator($serviceLocator);
        // $this->onInit($serviceLocator, $requestedName, $options);

    }

    public function editAction()
    {

        $form = $this->getForm(Form::class);
        // $roles = $this->acl->getRoleLabels();
        // $common = $this->getPluginManager()->get('GDSCommon');

        $credentials = $this->getSets('google_drive_storage_service_credentials');
        if(!empty($credentials)){
            $credentials = $this->decryptData($credentials);
        }

        $form
            ->add([
                'name' => 'google_drive_storage_service_credentials',
                'type' => 'textarea',
                'options' => [
                    'label' => 'Credentials service account', // @translate
                ],
                'attributes' => [
                  'id' => 'google_drive_storage_service_credentials',
                  'required' => true,
                  'class' => 'textarea',
                  'data-placeholder' => 'Enter credentials for service account…', // @translate
                  'value' => $credentials
                ],
            ]);

        $this->getClient();
        
        if(!empty($this->client)){

            if($drivers = $this->getDrivesList()){
              $form
                ->add([
                    'name' => 'google_drive_storage_id_driver',
                    'type' => 'select',
                    'options' => [
                        'label' => 'Driver name', // @translate
                        'value_options' => $drivers ,
                        'use_hidden_element' => true,
                    ],
                    'attributes' => [
                        'id' => 'google_drive_storage_id_driver',
                        'multiple' => false,
                        'required' => false,
                        'class' => 'chosen-select',
                        'data-placeholder' => 'Select Driver ID', // @translate
                        'value' => $this->getSets('google_drive_storage_id_driver')
                    ],
                ]);

            }

            if($parents = $this->getParentList()){

                if($parent = $this->getSets('google_drive_storage_id_parent_folder')){
                    $this->setPathId($parent, $parents[$parent]);
                }
                $form->add([
                    'name' => 'google_drive_storage_id_parent_folder',
                    'type' => 'select',
                    'options' => [
                        'label' => 'Parent folder', // @translate
                        'value_options' => $parents ,
                        'use_hidden_element' => true,
                    ],
                    'attributes' => [
                        'id' => 'google_drive_storage_id_parent_folder',
                        'multiple' => false,
                        'required' => false,
                        'class' => 'chosen-select',
                        'data-placeholder' => 'Select parent folder', // @translate
                        'value' => $parent
                    ],
                ]);


            }else{

                $form
                    ->add([
                        'name' => 'google_drive_storage_id_parent_folder',
                        'type' => 'text',
                        'options' => [
                            'label' => 'Parent folder', // @translate
                        ],
                        'attributes' => [
                            'disabled' => 'disabled',
                            'id' => 'google_drive_storage_id_parent_folder',
                            'required' => false,
                            'value' => 'Need set create folder and share it with Service Account', // @translate
                        ],
                    ]);
            }
            

        }else{
            
            $form
                ->add([
                    'name' => 'google_drive_storage_id_parent_folder',
                    'type' => 'text',
                    'options' => [
                        'label' => 'Parent folder', // @translate
                    ],
                    'attributes' => [
                        'disabled' => 'disabled',
                        'id' => 'google_drive_storage_id_parent_folder',
                        'required' => false,
                        'value' => 'Need set Credentials service account', // @translate
                    ],
                ]);

        }

        if($this->getSets('google_drive_storage_put_job_enabled')){
            $form
                ->add([
                    'name' => 'google_drive_storage_put_job_enabled',
                    'type' => 'checkbox',
                    'options' => [
                        'label' => 'Auto add Job for put Media to storage', // @translate
                        '' // ''
                    ],
                    'attributes' => [
                        'id' => 'google_drive_storage_put_job_enabled',
                        'value' => $this->getSets('google_drive_storage_put_job_enabled')
                    ],
                ]);
        }
        
        $form
            ->add([
                'name' => 'google_drive_storage_ingester_lable',
                'type' => 'text',
                'options' => [
                    'label' => 'Ingester lable', // @translate
                  '' // ''
                ],
                'attributes' => [
                    'id' => 'google_drive_storage_ingester_lable',
                    'value' => $this->getSets('google_drive_storage_ingester_lable')
                ],
            ]);

        $form
            ->add([
                'name' => 'google_drive_storage_may_preview',
                'type' => 'checkbox',
                'options' => [
                    'label' => 'Preview if possible', // @translate
                    'checked_value' => 'true',
                    'unchecked_value' => 'false',
                ],
                'attributes' => [
                    'id' => 'google_drive_storage_may_preview',
                    'value' => $this->getSets('google_drive_storage_may_preview')
                ],
            ]);

        $form
            ->add([
                'name' => 'google_drive_storage_use_path_storage',
                'type' => 'checkbox',
                'options' => [
                    'label' => 'Use path storage', // @translate
                    'info' => 'Changing path for save Medias. Not recommended for use with modules that change the path for saving Medias.', // @translate
                    'checked_value' => 'true',
                    'unchecked_value' => 'false',
                ],
                'attributes' => [
                    'id' => 'google_drive_storage_use_path_storage',
                    'value' => $this->getSets('google_drive_storage_use_path_storage')
                ],
            ]);

        $form
            ->add([
                'name' => 'google_drive_storage_depth_path_in_storage',
                'type' => 'number',
                'options' => [
                    'label' => 'Depth path in storage', // @translate
                  '' // ''
                ],
                'attributes' => [
                    'min' => 1,
                    'max' => 99,
                    'id' => 'google_drive_storage_depth_path_in_storage',
                    'value' => $this->getSets('google_drive_storage_depth_path_in_storage')
                ],
            ]);

        $form
            ->add([
                'name' => 'google_drive_storage_name_length_folder_in_storage',
                'type' => 'number',
                'options' => [
                    'label' => 'Name length folder in storage', // @translate
                  '' // ''
                ],
                'attributes' => [
                    'min' => 1,
                    'max' => 65,
                    'id' => 'google_drive_storage_name_length_folder_in_storage',
                    'value' => $this->getSets('google_drive_storage_name_length_folder_in_storage')
                ],
            ]);

        $request = $this->getRequest();
        if ($request->isPost()) {
            $post = $request->getPost()->toArray();
            foreach($this->getConf('settings') as $key => $defval){
                if(!isset($post[$key])){
                    $post[$key] = Null;
                }
                if($key == 'google_drive_storage_service_credentials'){
                    $post[$key] = $this->encryptData($post[$key]);    
                }
                $this->setSets($key, $post[$key]);
            }
            $message = new Message(
                'Settings save successfully.' // @translate
            );
            $message->setEscapeHtml(false);
            
            $this->messenger()->addSuccess($message);


            return $this->redirect()->refresh();
        }

        $view = new ViewModel;
        $view->setVariable('form', $form);
        return $view;

    }

    private function getParentList()
    {

        $rc = $this->getListFolder();
        $r = [];
        if(!empty($rc)){
            $r[''] = 'Empty'; // @translate
            foreach ($rc as $v){
                // echo $v->name.'<br>';
                if(!empty($driver = $this->getSets('driver'))){
                    // if(in_array($driver, $v->parents)){
                        $r[$v->id] = $v->name;
                    // }
                }else{
                    if(!$v->parents){
                        $r[$v->id] = $v->name;
                    }
                }
            }
        }
        return $r;

    }

    private function getDrivesList()
    {

        $this->getDriveService();
        $rc = $this->driveService->drives->listDrives()->getDrives();

        $r = [];
        if(!empty($rc)){
            $r[''] = 'Empty'; // @translate
            foreach ($rc as $v) {
                $r[$v['id']] = $v['name'];
            }
        }
        return $r;

    }



    public function updoctrineAction()
    {

        if ($this->isAppDevMode() && $this->userIsAllowed('GoogleDriveStorage\Controller\Admin\SettingsController', 'updoctrine')){
            $params = [
                'process' => 'UpdateDoctrine',
            ];
            $this->jobDispatcher()->dispatch(\GoogleDriveStorage\Job\UpdateDoctrine::class, $params);
            $message = new Message(
                'Update Doctrine Module add to Jobs.' // @translate
            );
            $this->messenger()->addSuccess($message);
        }else{
            $message = new Message(
                'Update Doctrine Module not allowed.' // @translate
            );
            $this->messenger()->addError($message);
        }
        return $this->redirect()->toRoute('admin/google-drive-storage-settings', ['action' => 'edit']);

    }

    public function uplocaletplAction()
    {

        if ($this->isAppDevMode() && $this->userIsAllowed('GoogleDriveStorage\Controller\Admin\SettingsController', 'uplocaletpl')){
            $params = [
                'process' => 'UpdateLocaleTemplate',
            ];
            $this->jobDispatcher()->dispatch(\GoogleDriveStorage\Job\UpdateLocaleTemplate::class, $params);
            $message = new Message(
                'Update Locale template add to Jobs.' // @translate
            );
            $this->messenger()->addSuccess($message);
        }else{
            $message = new Message(
                'Update Locale template not allowed.' // @translate
            );
            $this->messenger()->addError($message);
        }
        return $this->redirect()->toRoute('admin/google-drive-storage-settings', ['action' => 'edit']);

    }


    public function backupsAction()
    {

        $path = $this->getConf('backups');
        $list = glob($path.'*.sql');
        $view = new ViewModel;
        $view->setVariable('list', $list);
        return $view;

    }

    public function backupingAction()
    {

        $settings = $this->getConf('settings');
        $tables = ['gds_path_id'];
        $path = $this->getConf('backups');
        $r = $this->backuping_data($settings, $tables, $path);
        $view = new ViewModel;
        $view->setVariable('result', $r);
        return $view;

    }
    
    public function restoreAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        if(file_exists($path.$name)){
            $sql = "SET FOREIGN_KEY_CHECKS=0;";
            $sql .= file_get_contents($path.$name);
            $sql .= "SET FOREIGN_KEY_CHECKS=1;";
            try{
                $result = $this->getConnection()->executeStatement($sql);
                $this->messenger()->addSuccess('Restore successfully.'); // @translate
            }catch(\Exception $e){
                $this->getLogger()->err((string) $e);
                $this->messenger()->addError('Restore failed!'); // @translate
            }
        }else{
            $this->messenger()->addError('Restore failed - file no found!'); // @translate
        }
        return $this->redirect()->toRoute('admin/google-drive-storage-settings', ['action' => 'backups']);
    }

    public function restoreConfirmAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $form = $this->getForm(ConfirmForm::class);
        $form = $this->getForm(ConfirmForm::class);
        $form->setAttribute('action', $this->url()->fromRoute('admin/google-drive-storage-settings', ['action' => 'restore', 'name' => $name]));
        $view = new ViewModel();
        $view->setVariable('form', $form);
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        $view->setTemplate('google-drive-storage/admin/settings/restore-confirm');
        return $view->setTerminal(true);

    }

    public function deleteAction()
    {

        if ($this->getRequest()->isPost()) {
            $form = $this->getForm(ConfirmForm::class);
            $form->setData($this->getRequest()->getPost());
            if ($form->isValid()) {
                $name = $this->params('name');
                $path = $this->getConf('backups');
                if (unlink($path.$name)) {
                    $this->messenger()->addSuccess('File backup successfully deleted.'); // @translate
                }
            } else {
                $this->messenger()->addFormErrors($form);
            }
        }
        return $this->redirect()->toRoute('admin/google-drive-storage-settings', ['action' => 'backups']);

    }

    public function deleteConfirmAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $form = $this->getForm(ConfirmForm::class);
        $form->setAttribute('action', $this->url()->fromRoute('admin/google-drive-storage-settings', ['action' => 'delete', 'name' => $name]));
        $view = new ViewModel();
        $view->setVariable('form', $form);
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        $view->setTemplate('google-drive-storage/admin/settings/delete-confirm');
        return $view->setTerminal(true);

    }

    public function detailsAction()
    {

        $name = $this->params('name');
        $path = $this->getConf('backups');
        $info = $this->infoAboutBackup($path.$name);
        $view = new ViewModel();
        $view->setVariable('file', $name);
        $view->setVariable('info', $info);
        return $view->setTerminal(true);

    }

    private function infoAboutBackup($file)
    {

        $content = file_get_contents($file);
        if(stripos($content, 'Begin backup DB') !== False){
            $rc = explode("--\n--  Begin backup DB\n\n\n", $content);
            $r = strtr($rc[0], ["\n" => '<br>', '--' => '']);
        }else{
            $r = 'Information about backup no foud!';
        }
        return $r;

    }

    private function backuping_data($settings, $tables, $path) 
    {

        $time_zone = $this->getSets('time_zone');
        date_default_timezone_set($time_zone);
        $r['timestamp'] = $timestamp = date('Y-m-d H:i:s');
        $dest = $path.date('Y-m-d-H-i-s').'.sql';

        $reader = new \Laminas\Config\Reader\Ini;
        $db = $reader->fromFile(OMEKA_PATH . '/config/database.ini');

        $link = mysqli_connect($db['host'],$db['user'],$db['password'], $db['dbname']);
        mysqli_query($link, "SET NAMES 'utf8'");

        $result = '';
        $result .= "--\n-- Backup Settings\n--\n\n";

        $oi = 1;
        foreach($settings as $name => $defval){
            $value = $this->getSets($name);
            if(!empty($value)){
                if(is_array($value)){
                    $value = json_encode($value);
                }elseif(is_string($value)){
                    $value = strtr($value, ["\r"=> '\r', "\n"=> '\n']);
                    $value = '"'.$value.'"';
                }
                $value = addslashes($value);
                $result .= "DELETE FROM `setting` WHERE `id` = '$name';\n";
                $result .= "INSERT INTO setting VALUES('$name', '$value');\n";
                $totalCount['Settings'] = $oi;
                $oi++;
            }
        }
        $result.="\n\n\n";
        
        foreach($tables as $table)
        {

            $rc = mysqli_query($link, "SELECT * FROM `$table`;");
            $num_fields = mysqli_num_fields($rc);
            $num_rows = mysqli_num_rows($rc);

            $result.= "--\n-- Backup table $table\n--\n\n";
            $result.= 'DROP TABLE IF EXISTS '.$table.';';

            $createTable = mysqli_fetch_row(mysqli_query($link, "SHOW CREATE TABLE `$table`;"));
            $result.= "\n\n".$createTable[1].";\n\n";
            $counter = 1;

            //Over tables
            for ($i = 0; $i < $num_fields; $i++){
            //Over rows
                while($row = mysqli_fetch_row($rc)){   
                    if($counter == 1){
                        $result.= 'INSERT INTO '.$table.' VALUES(';
                    } else{
                        $result.= '(';
                    }

                    //Over fields
                    for($j=0; $j<$num_fields; $j++) 
                    {
                        if(is_string($row[$j])){
                            $row[$j] = addslashes($row[$j]);
                            $row[$j] = str_replace("\n","\\n",$row[$j]);
                        }
                        if(isset($row[$j])) {
                            $result.= '"'.$row[$j].'"' ;
                        }else{
                            $result.= 'Null';
                        }
                        if($j<($num_fields-1)){
                            $result.= ',';
                        }
                    }

                    if($num_rows == $counter){
                        $result.= ");\n";
                    } else{
                        $result.= "),\n";
                    }
                    $counter++;
                }
                $totalCount[$table] = $counter-1;
            }
            $result.="\n\n\n";
        }

        $head = "--    Info about Backup\n--\n--   Timestampe = $timestamp\n\n--   Total count\n";
        foreach($totalCount as $k => $v){
            $r[$k] = $v;
            $head .= "--   $k = $v\n";
        }
        $head .= "--\n--  Begin backup DB\n\n\n";

        $result = $head.$result;
        if(!file_exists($path)){
            mkdir($path, 0755, True);
        }
        if(!file_exists(dirname($path).'/.htaccess')){
            file_put_contents(dirname($path).'/.htaccess', "
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order Allow,Deny
    Deny from all
</IfModule>
");
        }
        file_put_contents($dest, $result);
        return $r;

    }

}
