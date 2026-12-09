<?php

namespace Modules\ExtraModule\app\Services;

use App\Services\Concerns\ReordersRows;
use Modules\ExtraModule\app\Models\Extra;
use Modules\ExtraModule\app\Repositories\ExtraRepository;
use Modules\UserModule\app\Models\User;

/**
 * Paid extras. Super-admin: create, delete and edit every field. An admin with `pricing` only: list, price and is_active
 * (the other fields are dropped here even if they reach the service).
 */
class ExtraService
{
    use ReordersRows;   // reorder(): drag and drop in the admin list

    // the fields an admin with `pricing` (not super-admin) may change
    const PRICING_FIELDS = ['price', 'is_active'];

    const ALL_FIELDS = ['name', 'applies_to', 'delivery_fee', 'price', 'is_active'];

    private $extraRepository;

    public function __construct(ExtraRepository $extraRepository)
    {
        $this->extraRepository = $extraRepository;
    }

    protected function sortRepository()
    {
        return $this->extraRepository;
    }

    // super-admin: every field + create / delete
    public function canEditAll(?User $user): bool
    {
        return $user !== null && $user->hasRole('super-admin');
    }

    // the fields this user may send on the edit form
    public function editableFields(?User $user): array
    {
        return $this->canEditAll($user) ? self::ALL_FIELDS : self::PRICING_FIELDS;
    }

    public function listQuery()
    {
        return $this->extraRepository->listQuery();
    }

    // the extras a student can choose on an order (both applies_to), in their sort order
    public function activeExtras(): \Illuminate\Support\Collection
    {
        return $this->extraRepository->active();
    }

    public function findOne($id): Extra
    {
        return $this->extraRepository->findOrFail($id);
    }

    // super-admin only (route + this check); $data: name, applies_to, price, delivery_fee, is_active, sort_order (optional)
    public function create(array $data, ?User $by = null): Extra
    {
        if ($by !== null && ! $this->canEditAll($by)) {
            abort(403);
        }

        return $this->extraRepository->create([
            'name' => $data['name'],
            'applies_to' => $data['applies_to'],
            'price' => $data['price'] ?? 0,
            'delivery_fee' => $data['delivery_fee'] ?? 0,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? $this->nextSortOrder()),
        ]);
    }

    // only the fields $by may change are saved; sort_order is kept
    public function update($id, array $data, User $by): Extra
    {
        $extra = $this->findOne($id);
        $fields = array_intersect_key($data, array_flip($this->editableFields($by)));
        if (array_key_exists('is_active', $fields)) {
            $fields['is_active'] = (bool) $fields['is_active'];
        }
        $extra->fill($fields);
        $this->extraRepository->save($extra);

        return $extra;
    }

    public function setActive($id, bool $active): Extra
    {
        $extra = $this->findOne($id);
        $extra->is_active = $active;
        $this->extraRepository->save($extra);

        return $extra;
    }

    // super-admin only (route + this check)
    public function deleteOne($id, User $by): void
    {
        if (! $this->canEditAll($by)) {
            abort(403);
        }
        $this->findOne($id)->delete();
    }
}
