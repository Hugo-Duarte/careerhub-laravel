<?php

declare(strict_types=1);

namespace App\Http\Resources\Auth;

use App\Application\Auth\DTOs\AuthenticatedUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property AuthenticatedUser $resource
 */
final class AuthenticatedUserResource extends JsonResource
{
    public function __construct(AuthenticatedUser $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array{id: int, name: string, email: string}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
        ];
    }
}
