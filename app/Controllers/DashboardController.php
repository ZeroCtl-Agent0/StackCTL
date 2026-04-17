<?php

namespace Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        return $this->render('app.dashboard', [
            'title' => 'Dashboard'
        ], 'layouts.app');
    }
}