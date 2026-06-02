<?php
namespace GoogleDriveStorage\Media\Renderer;

use Omeka\Api\Representation\MediaRepresentation;
use Omeka\Media\FileRenderer\Manager as FileRendererManager;
use Laminas\ServiceManager\Exception\ServiceNotFoundException;
use Laminas\View\Renderer\PhpRenderer;
use Omeka\Media\Renderer\RendererInterface;
use GoogleDriveStorage\TraitGeneral;

class GDSMedia implements RendererInterface
{

    use TraitGeneral;

    public function __construct($serviceLocator)
    {
        $this->setServiceLocator($serviceLocator);
    }

    public function render(PhpRenderer $view, MediaRepresentation $media, array $options = []) 
    {
    
        // https://drive.google.com/uc?export=download&id=1Yd4rLXVWCIkmMOO-JApybkWLn-3CUqgf
        // https://drive.google.com/file/d/1Yd4rLXVWCIkmMOO-JApybkWLn-3CUqgf/view?usp=drive_link

        $data = $media->mediaData();
        // $source = $media->source();
        // $storageId = $media->storageId();
        // $title = empty($data['title']) ? $source : $data['title'];
        if(!empty($data['GDS_FID'])){
            $url = 'https://drive.google.com/uc?export=download&id='.$data['GDS_FID'];
        }else{
            $url = $media->originalUrl();
        }
        // return $view->hyperlink($title, $url);

        if($this->getSets('google_drive_storage_may_preview') && $media->size() < 100*1024*1024 && !empty($data['GDS_FID'])){
            return $this->preview($view, $media, $data);
        }else{
            return $this->thumbnail($url, $view, $media, $options);
        }

    }

    private function thumbnail($url, $view, $media, array $options = [])
    {

        $thumbnailType = $options['thumbnailType'] ?? 'large';
        $attribs = $options['thumbnailAttribs'] ?? [];
        $img = $view->thumbnail($media, $thumbnailType, $attribs);
        $title = $media->displayTitle();
        return sprintf('<a href="%s" title="%s">%s</a>', $view->escapeHtml($url), $view->escapeHtml($title), $img);

    }

    private function preview($view, $media, $data)
    {

        return '<iframe src="https://drive.google.com/file/d/'.$data['GDS_FID'].'/preview" width="100%" height="480" allow="autoplay"></iframe>';
            
    }

}
