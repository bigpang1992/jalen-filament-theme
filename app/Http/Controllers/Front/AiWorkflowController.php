<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\AiWorkflow;
use Illuminate\View\View;

class AiWorkflowController extends Controller
{
    public function __invoke(): View
    {
        $adminPath = trim((string) config('jalen-foundation.admin_path', 'admin'), '/');

        return view('front.ai', [
            'adminPath' => $adminPath,
            'accelerators' => AiWorkflow::accelerators(),
            'examples' => AiWorkflow::examples(),
            'sourceMarkdown' => AiWorkflow::sourceMarkdown(),
        ]);
    }
}
