<?php

namespace App\Queries\NoavarOnline;

use App\Models\NoavarOnline\Faq;

class FaqQuery
{


    public function all()
    {
        return Faq::all();
    }

    public function findById($id)
    {
        return Faq::find($id);
    }

    public function findByQuestion($q)
    {
        return Faq::where('question', 'LIKE', '%' . $q . '%')->get();
    }
}