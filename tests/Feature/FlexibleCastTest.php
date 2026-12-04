<?php

namespace Tests\Feature;

use Tests\TestCase;
use Whitecube\NovaFlexibleContent\Layouts\Collection;
use Whitecube\NovaFlexibleContent\Layouts\Layout;
use Workbench\App\Models\Page;

class FlexibleCastTest extends TestCase
{
    protected function createPage(): Page
    {
        return Page::create([
            'title' => 'Home',
            'content' => [
                ['layout' => 'paragraph', 'key' => 'a1b2c3d4e5f6g7h8', 'attributes' => ['text' => 'Hello']],
            ],
        ]);
    }

    /** Regression test for #392, #389, #311 & #414 */
    public function test_attribute_is_cast_to_layouts_during_http_requests(): void
    {
        $this->app->instance('runningInConsole', false);
        (fn () => $this->isRunningInConsole = false)->call($this->app);

        $content = $this->createPage()->fresh()->content;

        $this->assertInstanceOf(Collection::class, $content);
        $this->assertInstanceOf(Layout::class, $content->first());
        $this->assertSame('paragraph', $content->first()->name());
        $this->assertSame('Hello', $content->first()->text);
    }

    public function test_cast_attribute_keeps_its_stored_format_when_saving(): void
    {
        $page = $this->createPage()->fresh();
        $page->content; // The cast value is cached and set again when saving.
        $page->update(['title' => 'Homepage']);

        $this->assertSame(
            [['layout' => 'paragraph', 'key' => 'a1b2c3d4e5f6g7h8', 'attributes' => ['text' => 'Hello']]],
            json_decode($page->fresh()->getRawOriginal('content'), true),
        );
    }

    public function test_nova_resolves_and_updates_cast_attributes(): void
    {
        $page = $this->createPage();

        $field = collect($this->getJson("/nova-api/pages/{$page->id}/update-fields")->assertOk()->json('fields'))
            ->firstWhere('attribute', 'content');

        $this->assertSame('a1b2c3d4e5f6g7h8', $field['value'][0]['key']);
        $this->assertSame('Hello', $field['value'][0]['attributes'][0]['value']);

        // Nova submits forms as multipart/form-data, not JSON.
        $this->put("/nova-api/pages/{$page->id}", [
            'title' => 'Home',
            '___nova_flexible_content_fields' => json_encode(['content']),
            'content' => json_encode([
                ['layout' => 'paragraph', 'key' => 'a1b2c3d4e5f6g7h8', 'attributes' => ['a1b2c3d4e5f6g7h8__text' => 'Hello world']],
                ['layout' => 'paragraph', 'key' => 'newgroupkey00000', 'attributes' => ['newgroupkey00000__text' => 'Second']],
            ]),
        ], ['Accept' => 'application/json'])->assertOk();

        $content = $page->fresh()->content;

        $this->assertSame(['Hello world', 'Second'], $content->map->text->all());
    }
}
