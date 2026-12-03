<?php

namespace Tests\Unit\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;
use Whitecube\NovaFlexibleContent\Http\FlexibleAttribute;
use Whitecube\NovaFlexibleContent\Http\Middleware\InterceptFlexibleAttributes;

class InterceptFlexibleAttributesTest extends TestCase
{
    public function testNestedFlexibleIsParsed(): void
    {
        $input = $this->intercept([
            'content' => $this->groups([
                $this->group('list', 'cList', ['cList__items' => $this->innerItems()], ['cList__items']),
            ]),
            FlexibleAttribute::REGISTER => json_encode(['content']),
        ]);

        $this->assertSame([
            ['layout' => 'row', 'key' => 'cInner', 'attributes' => ['label' => 'Hello']],
        ], $input['content'][0]['attributes']['items']);
    }

    public function testDeeplyNestedFlexibleIsParsed(): void
    {
        $rows = $this->groups([
            $this->group('cell', 'cCell', ['cCell__text' => 'Deep']),
        ]);

        $items = $this->groups([
            $this->group('row', 'cInner', ['cInner__rows' => $rows], ['cInner__rows']),
        ]);

        $input = $this->intercept([
            'content' => $this->groups([
                $this->group('list', 'cList', ['cList__items' => $items], ['cList__items']),
            ]),
            FlexibleAttribute::REGISTER => json_encode(['content']),
        ]);

        $this->assertSame(
            ['layout' => 'cell', 'key' => 'cCell', 'attributes' => ['text' => 'Deep']],
            $input['content'][0]['attributes']['items'][0]['attributes']['rows'][0]
        );
    }

    public function testFieldInSiblingGroupSharingNestedFlexibleNameIsNotParsed(): void
    {
        $booleans = json_encode(['dark' => true, 'compact' => false]);

        $input = $this->intercept([
            'content' => $this->groups([
                $this->group('list', 'cList', ['cList__items' => $this->innerItems()], ['cList__items']),
                $this->group('settings', 'cSettings', ['cSettings__items' => $booleans]),
            ]),
            FlexibleAttribute::REGISTER => json_encode(['content']),
        ]);

        $this->assertIsArray($input['content'][0]['attributes']['items']);
        $this->assertSame($booleans, $input['content'][1]['attributes']['items']);
    }

    public function testRootFieldSharingNestedFlexibleNameIsNotParsed(): void
    {
        $booleans = json_encode(['dark' => true, 'compact' => false]);

        $input = $this->intercept([
            'content' => $this->groups([
                $this->group('list', 'cList', ['cList__items' => $this->innerItems()], ['cList__items']),
            ]),
            'items' => $booleans,
            FlexibleAttribute::REGISTER => json_encode(['content']),
        ]);

        $this->assertIsArray($input['content'][0]['attributes']['items']);
        $this->assertSame($booleans, $input['items']);
    }

    public function testNestedFlexibleRegisteredWithoutGroupPrefixIsParsed(): void
    {
        $input = $this->intercept([
            'content' => $this->groups([
                $this->group('list', 'cList', ['items' => $this->innerItems()], ['items']),
            ]),
            FlexibleAttribute::REGISTER => json_encode(['content']),
        ]);

        $this->assertSame('row', $input['content'][0]['attributes']['items'][0]['layout']);
    }

    protected function intercept(array $input): array
    {
        $request = Request::create('/nova-api/pages/1', 'PUT', $input);
        $received = null;

        (new InterceptFlexibleAttributes)->handle($request, function (Request $request) use (&$received) {
            $received = $request->all();

            return new Response;
        });

        return $received;
    }

    protected function groups(array $groups): string
    {
        return json_encode($groups);
    }

    /**
     * Build a group the way the field's JavaScript serializes it, including the
     * nested flexible fields register it appends to the group's form data.
     */
    protected function group(string $layout, string $key, array $attributes, array $register = []): array
    {
        if ($register) {
            $attributes[FlexibleAttribute::REGISTER] = json_encode($register);
        }

        return ['layout' => $layout, 'key' => $key, 'attributes' => $attributes];
    }

    protected function innerItems(): string
    {
        return $this->groups([
            $this->group('row', 'cInner', ['cInner__label' => 'Hello']),
        ]);
    }
}
