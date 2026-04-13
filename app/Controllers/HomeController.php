<?php

namespace Controllers;

class HomeController extends BaseController
{
    public function index()
    {
        return $this->view('welcome', [
            'title' => 'Home Page'
        ]);
    }
}