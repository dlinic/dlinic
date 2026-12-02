<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->localized('name'),
            'name_en'     => $this->name_en,
            'is_default'  => (bool) $this->is_default,
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->map(fn ($p) => [
                    'key'     => $p->key,
                    'name'    => method_exists($p, 'localized') ? $p->localized('name') : $p->name,
                    'name_en' => $p->name_en ?? null,
                ])->values();
            }),
        ];
    }
}
