<?php

namespace App\Policies;

use App\Models\Taxonomy;
use App\Models\User;

class TaxonomyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('taxonomies.manage') || $user->can('entries.view');
    }

    public function create(User $user): bool
    {
        return $user->can('taxonomies.manage');
    }

    public function update(User $user, Taxonomy $taxonomy): bool
    {
        return $user->can('taxonomies.manage');
    }

    public function delete(User $user, Taxonomy $taxonomy): bool
    {
        return $user->can('taxonomies.manage');
    }
}
