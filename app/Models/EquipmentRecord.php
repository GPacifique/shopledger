<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;

abstract class EquipmentRecord extends Model
{
    use BelongsToShop;
}
