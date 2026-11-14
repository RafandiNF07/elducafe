<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Pengujian fitur memakai PostgreSQL dan me-reset skema lewat migration.
| Database uji terpisah: eldu_saji_test (lihat docker/postgres/init.sql).
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
