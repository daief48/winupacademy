<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Foundation stubs call this so every route resolves. The owning agent replaces the call with a real view.
     */
    protected function placeholder(string $title, string $owner, string $layout = 'layouts.app')
    {
        return view('placeholder', ['title' => $title, 'owner' => $owner, 'layout' => $layout]);
    }
}
