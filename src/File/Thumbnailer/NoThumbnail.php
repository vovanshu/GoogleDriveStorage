<?php
namespace GoogleDriveStorage\File\Thumbnailer;

use GoogleDriveStorage\File\Exception;

class NoThumbnail extends AbstractThumbnailer
{
    public function create($strategy, $constraint, array $options = [])
    {
        throw new Exception\CannotCreateThumbnailException;
    }
}
