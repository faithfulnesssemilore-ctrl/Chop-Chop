<?php

namespace App\Services\Customer;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddressService
{
    /** @param array<string, mixed> $data */
    public function save(User $user, array $data, ?Address $address = null): Address
    {
        return DB::transaction(function () use ($user, $data, $address): Address {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $addresses = $user->addresses()->lockForUpdate()->get();
            $isDefault = (bool) ($data['is_default'] ?? false) || $addresses->isEmpty();

            if ($isDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $attributes = array_merge($data, ['is_default' => $isDefault]);

            if ($address !== null) {
                $address->fill($attributes)->save();

                return $address->refresh();
            }

            return $user->addresses()->create($attributes);
        }, attempts: 3);
    }

    public function delete(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $addresses = $user->addresses()->lockForUpdate()->get();
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $addresses->firstWhere('id', '!=', $address->id)?->update(['is_default' => true]);
            }
        }, attempts: 3);
    }
}
