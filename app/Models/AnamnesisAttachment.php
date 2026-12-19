<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnamnesisAttachment extends Model
{
    use UsesBusinessKey;

    public $timestamps = false;

    protected $fillable = ['file_name', 'file_type', 'file_path'];
}
