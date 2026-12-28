<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class PublicLayout extends Component
{
    /**
     * Render layout publik untuk pengunjung.
     */
    public function render(): View
    {
        return view('layouts.public');
    }
}

