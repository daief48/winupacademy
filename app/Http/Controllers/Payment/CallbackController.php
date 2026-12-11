<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;

/**
 * STUB owned by Agent D: replace the placeholder methods with the real implementation
 * (add typed parameters and Form Requests as needed). Keep method names that routes reference.
 */
class CallbackController extends Controller
{
    public function bkash()
    {
        return $this->placeholder('Callback bkash', 'D', 'layouts.app');
    }

    public function nagad()
    {
        return $this->placeholder('Callback nagad', 'D', 'layouts.app');
    }

    public function sslcommerzSuccess()
    {
        return $this->placeholder('Callback sslcommerzSuccess', 'D', 'layouts.app');
    }

    public function sslcommerzFail()
    {
        return $this->placeholder('Callback sslcommerzFail', 'D', 'layouts.app');
    }

    public function sslcommerzCancel()
    {
        return $this->placeholder('Callback sslcommerzCancel', 'D', 'layouts.app');
    }

    public function sslcommerzIpn()
    {
        return $this->placeholder('Callback sslcommerzIpn', 'D', 'layouts.app');
    }
}
