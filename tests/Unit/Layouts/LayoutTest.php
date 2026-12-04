<?php

namespace Tests\Unit\Layouts;

use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Text;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use Whitecube\NovaFlexibleContent\Flexible;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

class LayoutTest extends TestCase
{
    public function test_duplicate_and_hydrate(): void
    {
        $layout = new Layout('Test Layout', 'test', [
            DateTime::make('Created At'),
            Text::make('Name', 'name', static function ($resource, $attribute) {
                return 'static-name';
            }),
        ]);

        // Should not throw any exceptions
        $duplicate = $layout->duplicateAndHydrate('keylikegenerated', [
            'created_at' => '2023-01-01 00:00:00',
            'name' => 'Test',
        ]);

        $this->assertInstanceOf(Layout::class, $duplicate);
        $this->assertEquals('keylikegenerated', $duplicate->key());
        $this->assertEquals('Test Layout', $duplicate->title());
        $this->assertEquals('test', $duplicate->name());

        // The text field should resolve the value
        $textField = $duplicate->fields()[1];
        $textField->resolve(null);
        $this->assertEquals('static-name', $textField->value);
    }

    /** Regression test for #464 */
    public function test_force_fill_updates_attribute_values(): void
    {
        $layout = new Layout('Any title', 'layout_name', [
            Text::make('Name A', 'name_a'),
            Text::make('Name B', 'name_b'),
        ]);

        $layout->forceFill([
            'name_a' => 'modified a',
            'name_b' => 'modified b',
        ]);

        $this->assertSame('modified a', $layout->getAttribute('name_a'));
        $this->assertSame('modified b', $layout->getAttribute('name_b'));
    }

    public function test_cloned_fields_callbacks_are_bound_to_the_clone(): void
    {
        // Nova's Image field defines its thumbnail, preview, download & delete
        // callbacks as closures reading "$this->value". Once cloned for a
        // group, they must read the clone's value, not the original field's.
        $layout = new Layout('Foo', 'bar', [Image::make('Image', 'img')]);

        $field = $layout->duplicateAndHydrate('key', ['img' => 'foo.jpg'])->fields()[0];

        foreach (['thumbnailUrlCallback', 'previewUrlCallback', 'downloadResponseCallback', 'deleteCallback'] as $callback) {
            $this->assertSame($field, (new ReflectionFunction($field->$callback))->getClosureThis(), $callback);
        }
    }

    public function test_cloned_fields_keep_callbacks_bound_to_other_objects(): void
    {
        $layout = new Layout('Foo', 'bar', [Text::make('Foo', 'foo')->readonly(fn () => true)]);

        $field = $layout->duplicateAndHydrate('key')->fields()[0];

        $this->assertSame($this, (new ReflectionFunction($field->readonlyCallback))->getClosureThis());
    }

    /** Regression test for #540 */
    public function test_fire_remove_callback_only_invokes_the_given_callable(): void
    {
        $received = null;

        $layout = new class('Foo', 'bar', [], 'key', [], function ($flexible, $layout) use (&$received) {
            $received = [$flexible, $layout];
        }) extends Layout
        {

            public bool $defaultCallbackCalled = false;

            protected function removeCallback(Flexible $flexible, $layout)
            {
                $this->defaultCallbackCalled = true;
            }
        };

        $flexible = $this->createStub(Flexible::class);

        $layout->fireRemoveCallback($flexible);

        $this->assertSame([$flexible, $layout], $received);
        $this->assertFalse($layout->defaultCallbackCalled);
    }

    public function test_duplicate_and_hydrate_keeps_the_layout_limit(): void
    {
        $layout = new class('Foo', 'bar', []) extends Layout
        {
            protected $limit = 2;
        };

        $this->assertSame(2, $layout->duplicateAndHydrate('key')->jsonSerialize()['limit']);
    }
}
