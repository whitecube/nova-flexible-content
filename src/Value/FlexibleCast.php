<?php

namespace Whitecube\NovaFlexibleContent\Value;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Whitecube\NovaFlexibleContent\Concerns\HasFlexible;
use Whitecube\NovaFlexibleContent\Layouts\Layout;

/** @implements \Illuminate\Contracts\Database\Eloquent\CastsAttributes<\Whitecube\NovaFlexibleContent\Layouts\Collection<array-key, \Whitecube\NovaFlexibleContent\Layouts\Layout>, mixed> */
class FlexibleCast implements CastsAttributes
{
    use HasFlexible;

    /**
     * @var array
     */
    protected $layouts = [];

    /**
     * @var \Illuminate\Database\Eloquent\Model
     */
    protected $model;

    /**
     * @return \Whitecube\NovaFlexibleContent\Layouts\Collection<array-key, \Whitecube\NovaFlexibleContent\Layouts\Layout>
     */
    public function get($model, string $key, $value, array $attributes)
    {
        $this->model = $model;

        return $this->cast($value, $this->getLayoutMapping());
    }

    /**
     * Serialize the given groups to their stored JSON format.
     *
     * @return array<string, string|null>
     */
    public function set($model, string $key, $value, array $attributes)
    {
        if (is_null($value) || is_string($value)) {
            return [$key => $value];
        }

        $groups = collect($value)->map(function ($group) {
            if (! $group instanceof Layout) {
                return $group;
            }

            return [
                'layout' => $group->name(),
                'key' => $group->key(),
                'attributes' => $group->getAttributes(),
            ];
        });

        return [$key => $groups->values()->toJson()];
    }

    protected function getLayoutMapping()
    {
        return $this->layouts;
    }
}
