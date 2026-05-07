<?php

namespace App\Repositories\NoavarOnline;
use App\Queries\NoavarOnline\FaqQuery;
use App\Repositories\Post\PostRepository;
use Utils\OlListParser;

Class FaqRepository
{
    private $FaqQuery;
    private $PostRepository;
    private $OlListParser;

    public function __construct(FaqQuery $FaqQuery , PostRepository $PostRepository, OlListParser $OlListParser)
    {
        $this->FaqQuery = $FaqQuery;
        $this->PostRepository = $PostRepository;
        $this->OlListParser = $OlListParser;
    }

    public function all()
    {
        return $this->FaqQuery->all();
    }

    public function findById($id)
    {
        return $this->FaqQuery->findById($id);
    }

    public function findByQuestion($q)
    {
        return $this->FaqQuery->findByQuestion($q);
    }

    public function findByAnswer($q)
    {
        return $this->FaqQuery->findByAnswer($q);
    }

    public function findByQuestionAndAnswer($q)
    {
        return $this->FaqQuery->findByQuestionAndAnswer($q);
    }

    public function regexpByQuestionAndAnswer($q)
    {
        return $this->FaqQuery->regexpByQuestionAndAnswer($q);
    }
    
    public function getFaqTree()
    {
        $ol_list = $this->getPost(43437205)->post_content;
        return $this->OlListParser->convertToArray($ol_list);
    }
    
    public function getPost($id)
	{
		return $this->PostRepository->findById($id);
	}

}