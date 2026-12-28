<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\AiWorkflow;
use App\Support\Mobile\FrontView;
use Illuminate\View\View;

class AiWorkflowController extends Controller
{
    public function __invoke(): View
    {
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        return FrontView::page('front.ai', [
            'adminPath' => $adminPath,
            'accelerators' => AiWorkflow::accelerators(),
            'examples' => AiWorkflow::examples(),
            'sourceMarkdown' => AiWorkflow::sourceMarkdown(),
        ]);
    }
}
