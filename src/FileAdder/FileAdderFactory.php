<?php

namespace Whitecube\NovaFlexibleContent\FileAdder;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\FileAdder;
use Spatie\MediaLibrary\MediaCollections\FileAdderFactory as OriginalFileAdderFactory;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Whitecube\NovaFlexibleContent\FileAdder\FileAdder as NewFileAdder;

class FileAdderFactory extends OriginalFileAdderFactory
{
    /**
     * @param  string|UploadedFile  $file
     */
    public static function create(Model $subject, $file, ?string $suffix = null): FileAdder
    {
        return app(NewFileAdder::class)
            ->setSubject($subject)
            ->setFile($file)
            ->setMediaCollectionSuffix($suffix);
    }
}
