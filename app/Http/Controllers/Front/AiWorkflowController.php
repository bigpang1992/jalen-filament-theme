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
        return FrontView::page('front.ai', [
            'accelerators' => AiWorkflow::accelerators(),
            'examples' => AiWorkflow::examples(),
            'sourceMarkdown' => AiWorkflow::sourceMarkdown(),
        ]);
    }
}
