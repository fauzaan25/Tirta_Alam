<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class DashboardLayout extends Component
{
    /**
     * Render layout dashboard operasional (Admin, Owner, Kasir).
     */
    public function render(): View
    {
        return view('layouts.dashboard');
    }
}

