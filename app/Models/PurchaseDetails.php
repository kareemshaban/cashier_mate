<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseDetails extends Model
{
    use HasFactory;
    protected $fillable = [
      'id',
      'bill_id',
      'material_id',
      'quantity',
      'returnedQuantity',
      'price',
      'total'
    ];
}
