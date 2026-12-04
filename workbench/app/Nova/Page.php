<?php

namespace Workbench\App\Nova;

use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Whitecube\NovaFlexibleContent\Flexible;

class Page extends Resource
{
    public static $model = \Workbench\App\Models\Page::class;

    public static $title = 'title';

    public static $search = ['id', 'title'];

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            Text::make('Title')->rules('required', 'max:255'),

            Text::make('Subtitle')
                ->nullable()
                ->dependsOn(['title'], function (Text $field, NovaRequest $request, FormData $formData) {
                    $field->help('Subtitle of '.$formData->title);
                }),

            Flexible::make('Content')
                ->addLayout('Paragraph', 'paragraph', [
                    Textarea::make('Text')->rules('required'),
                ])
                ->addLayout('Image', 'image', [
                    Image::make('Image')->disk('public'),
                ]),
        ];
    }
}
