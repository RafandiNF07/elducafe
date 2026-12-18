<?php

namespace App\Policies;

use App\Models\Akun;

class TransaksiPolicy
{
    public function viewAny(Akun $akun): bool
    {
        return $akun->isOwner() || $akun->isPegawai();
    }

    public function createOrder(Akun $akun): bool
    {
        return $akun->isPegawai();
    }

    public function updateTable(Akun $akun): bool
    {
        return $akun->isPegawai();
    }

    public function updateStatus(Akun $akun): bool
    {
        return $akun->isPegawai();
    }
}
