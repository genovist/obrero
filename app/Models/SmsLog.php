<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $fillable = ['phone', 'kind', 'body', 'status', 'provider_ref'];
}
