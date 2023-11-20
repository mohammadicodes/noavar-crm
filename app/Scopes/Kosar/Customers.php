<?php

namespace App\Scopes\Kosar;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use App\UserMeta;

class Customers implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $UserMeta = new UserMeta();
        $userMetaTable = $UserMeta->getConnection()->getTablePrefix() . $UserMeta->getTable();

        $thisModelTable = $model->getConnection()->getTablePrefix() . $model->getTable();
        $builder->whereExists(function ($query) use ($userMetaTable, $thisModelTable) {
            $query->select('user_id')
                ->from(\DB::raw($userMetaTable))
                ->where('meta_key', '_KosarCustomerCode')
                ->where('meta_value', \DB::raw($thisModelTable . '.CustomerCode'));
        });
    }

}
