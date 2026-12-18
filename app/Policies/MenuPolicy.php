<?php

namespace App\Policies;

use App\Models\Akun;
use App\Models\Menu;

class MenuPolicy
{
    public function viewAny(Akun $akun): bool
    {
        return $akun->isOwner();
    }

    public function create(Akun $akun): bool
    {
        return $akun->isOwner();
    }

    public function update(Akun $akun, Menu $menu): bool
    {
        return $akun->isOwner();
    }

    public function delete(Akun $akun, Menu $menu): bool
    {
        return $akun->isOwner();
    }
}
