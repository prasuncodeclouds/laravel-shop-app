<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotifySubscription extends Model
{
  protected $table = 'notify_subscriptions';
  protected $fillable = [
    'email',
    'product_id',
    'notified'
  ];
}
