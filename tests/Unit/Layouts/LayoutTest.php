<?php

namespace Tests\Unit\Layouts;

use PHPUnit\Framework\TestCase;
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
}
