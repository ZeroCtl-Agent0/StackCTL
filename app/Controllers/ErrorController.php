<?php

namespace Controllers;

class ErrorController extends BaseController
{
    public function notFound()
    {
        return $this->render('errors.404', [
            'title' => 'Page Not Found'
        ], null);
    }

    public function forbidden($reason = null)
    {
        return $this->render('errors.403', [
            'title'  => 'Access Denied',
            'reason' => $reason
        ], null);
    }

    public function serverError($exception = null)
    {
        return $this->render('errors.500', [
            'title'     => 'Server Error',
            'exception' => $exception
        ], null);
    }
}