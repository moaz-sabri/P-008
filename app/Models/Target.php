<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Target extends Model
{
    protected $table = 'targets';
    public $timestamps = false;
    protected $guarded = [];
}
