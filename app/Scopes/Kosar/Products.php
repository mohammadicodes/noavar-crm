<?php

namespace App\Scopes\Kosar;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class Products implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        // $builder->where('StackRef', '1')->where('sendtosite', 'بله');
        $builder->whereNotIn('StackRef', ['2', '3']);
    }
}
