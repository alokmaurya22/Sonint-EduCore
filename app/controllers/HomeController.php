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
     * Main home page - API endpoint
     */
    public function index()
    {
        $user = $this->auth->check() ? $this->auth->user() : null;
        
        $this->success([
            'message' => 'Welcome to Sonint EduCore API',
            'authenticated' => $user !== null,
            'user' => $user ? [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role->name ?? null
            ] : null,
            'version' => '1.0.0',
            'endpoints' => '/api/docs'
        ]);
    }
}