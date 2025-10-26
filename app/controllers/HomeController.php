<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Container;

/**
 * Home Controller
 * Handles the main landing page and redirects
 */
class HomeController extends Controller
{
    private Auth $auth;

    public function __construct()
    {
        parent::__construct();
        $this->auth = Container::getInstance()->get(Auth::class);
    }

    /**
     * Main home page
     */
    public function index()
    {
        // If user is logged in, redirect to dashboard
        if ($this->auth->check()) {
            $this->redirect('/dashboard');
            return;
        }

        // If not logged in, show welcome page
        $this->view->render('home/welcome', [
            'title' => 'Welcome to Sonint EduCore',
            'showSidebar' => false
        ], 'app');
    }
}