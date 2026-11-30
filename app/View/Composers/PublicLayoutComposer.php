<?php

namespace App\View\Composers;

use App\Models\SiteSetting;
use Illuminate\View\View;

class PublicLayoutComposer
{
    public function compose(View $view): void
    {
        $view->with('company', SiteSetting::getCompanySettings());
    }
}
