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

    public function findByAnswer($q)
    {
        return Faq::where('answer', 'LIKE', '%' . $q . '%')->get();
    }

    public function findByQuestionAndAnswer($q)
    {
        return Faq::where('question', 'LIKE', '%' . $q . '%')->orWhere('answer', 'LIKE', '%' . $q . '%')->get();
    }

    public function regexpByQuestionAndAnswer($q)
    {
        return Faq::where('question', 'REGEXP', $q)->orWhere('answer', 'REGEXP', $q)->get();
    }
}