<?php

namespace Tests\Unit\Layouts;

use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Text;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use Whitecube\NovaFlexibleContent\Flexible;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class LayoutTest extends TestCase
{
    /** Regression test for #540 */
    public function testFireRemoveCallbackInvokesTheGivenCallable(): void
    {
        $received = null;

        $layout = new Layout('Foo', 'bar', [], 'key', [], function ($flexible, $layout) use (&$received) {
            $received = [$flexible, $layout];

            return 'removed';
        });

        $flexible = $this->createMock(Flexible::class);

        $this->assertSame('removed', $layout->fireRemoveCallback($flexible));
        $this->assertSame([$flexible, $layout], $received);
    }

    public function testClonedFieldsCallbacksAreBoundToTheClone(): void
    {
        // Nova's Image field defines its thumbnail and preview callbacks as
        // closures reading "$this->value". Once cloned for a group, they
        // must read the clone's value, not the empty original field's.
        $original = Image::make('Image', 'img');
        $layout = new Layout('Foo', 'bar', [$original]);

        $field = $layout->duplicateAndHydrate('key', ['img' => 'foo.jpg'])->fields()[0];

        foreach (['thumbnailUrlCallback', 'previewUrlCallback', 'downloadResponseCallback', 'deleteCallback'] as $callback) {
            $this->assertSame($field, (new ReflectionFunction($field->$callback))->getClosureThis(), $callback);
        }
    }

    public function testClonedFieldsKeepCallbacksBoundToOtherObjects(): void
    {
        $original = Text::make('Foo', 'foo')->readonly(fn () => true);
        $layout = new Layout('Foo', 'bar', [$original]);

        $field = $layout->duplicateAndHydrate('key')->fields()[0];

        $this->assertSame($this, (new ReflectionFunction($field->readonlyCallback))->getClosureThis());
    }
}
