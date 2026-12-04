<?php

namespace Tests\Feature;

use Tests\TestCase;
use Workbench\App\Models\Page;

class FlexibleFieldTest extends TestCase
{
    protected function createPage(): Page
    {
        return Page::create([
            'title' => 'Home',
            'content' => [
                ['layout' => 'paragraph', 'key' => 'a1b2c3d4e5f6g7h8', 'attributes' => ['text' => 'Hello']],
                ['layout' => 'image', 'key' => 'i1j2k3l4m5n6o7p8', 'attributes' => ['image' => 'pages/photo.jpg']],
            ],
        ]);
    }

    public function test_edit_form_contains_the_stored_groups(): void
    {
        $page = $this->createPage();

        $field = collect($this->getJson("/nova-api/pages/{$page->id}/update-fields")->assertOk()->json('fields'))
            ->firstWhere('attribute', 'content');

        $this->assertSame(['paragraph', 'image'], array_column($field['value'], 'layout'));
        $this->assertSame('Hello', $field['value'][0]['attributes'][0]['value']);
    }

    public function test_dependent_fields_can_be_synced_on_the_edit_form(): void
    {
        $page = $this->createPage();

        $subtitle = collect($this->getJson("/nova-api/pages/{$page->id}/update-fields")->json('fields'))
            ->firstWhere('attribute', 'subtitle');

        // Nova sends every field's current value, including the JSON-encoded Flexible content.
        $this->patchJson("/nova-api/pages/{$page->id}/update-fields?".http_build_query([
            'editing' => true,
            'editMode' => 'update',
            'field' => 'subtitle',
            'component' => $subtitle['dependentComponentKey'],
        ]), [
            'title' => 'Homepage',
            'content' => $page->getRawOriginal('content'),
        ])->assertOk()->assertJsonPath('helpText', 'Subtitle of Homepage');
    }
}
