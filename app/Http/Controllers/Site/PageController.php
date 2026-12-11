<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

/**
 * STUB owned by Agent A: replace the placeholder methods with the real implementation
 * (add typed parameters and Form Requests as needed). Keep method names that routes reference.
 */
class PageController extends Controller
{
    public function about()
    {
        return $this->placeholder('Page about', 'A', 'layouts.app');
    }

    public function faq()
    {
        return $this->placeholder('Page faq', 'A', 'layouts.app');
    }

    public function contact()
    {
        return $this->placeholder('Page contact', 'A', 'layouts.app');
    }

    public function privacy()
    {
        return $this->placeholder('Page privacy', 'A', 'layouts.app');
    }

    public function terms()
    {
        return $this->placeholder('Page terms', 'A', 'layouts.app');
    }

    public function refundPolicy()
    {
        return $this->placeholder('Page refundPolicy', 'A', 'layouts.app');
    }
}
