<?php

namespace Controllers;

class HomeController extends BaseController
{
    public function index()
    {
        return $this->render('welcome', [
            'title' => 'Home Page'
        ]);
    }
}