<?php

namespace App\Policies;

use App\Models\Entry;
use App\Models\User;

class EntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('entries.view');
    }

    public function view(User $user, Entry $entry): bool
    {
        return $user->can('entries.view');
    }

    public function create(User $user): bool
    {
        return $user->can('entries.create');
    }

    public function update(User $user, Entry $entry): bool
    {
        return $user->can('entries.update');
    }

    public function delete(User $user, Entry $entry): bool
    {
        return $user->can('entries.delete');
    }

    public function publish(User $user): bool
    {
        return $user->can('entry:publish');
    }
}
