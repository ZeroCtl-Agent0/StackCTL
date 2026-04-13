<?php

namespace Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        return $this->view('app.dashboard', [
            'title' => 'Dashboard'
        ], 'layouts.app');
    }
}