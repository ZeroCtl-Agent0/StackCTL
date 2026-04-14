<?php

namespace Controllers;

class PrivatepageController extends BaseController
{
    public function index()
    {
        return $this->view('app.privatepage', [
            'title' => 'Privatepage'
        ], 'layouts.app');
    }
}
