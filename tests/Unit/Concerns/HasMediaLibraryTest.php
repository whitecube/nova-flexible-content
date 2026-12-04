<?php

namespace Tests\Unit\Concerns;

use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Whitecube\NovaFlexibleContent\Concerns\HasMediaLibrary;
use Whitecube\NovaFlexibleContent\Flexible;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class HasMediaLibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Make sure no origin model was registered by a previous test.
        (fn () => static::$model = null)->bindTo(null, Flexible::class)();
    }

    /** Regression test for #521 */
    public function test_nested_layouts_find_the_underlying_media_model(): void
    {
        $model = new class extends Model implements HasMedia
        {
            use InteractsWithMedia;
        };

        $parent = (new MediaLayout('Parent', 'parent'))->setModel($model);
        $child = (new MediaLayout('Child', 'child'))->setModel($parent);

        $this->assertSame($model, (fn () => $this->getUnderlyingMediaModel())->call($child));
    }
}

class MediaLayout extends Layout implements HasMedia
{
    use HasMediaLibrary;
}
