<?php

namespace SuperAdmin\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use SuperAdmin\Admin\Facades\Admin;

class RecordHistory
{
    /**
     * Record the model changes made while this panel request is handled.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $history = Admin::history();

        $history->start();

        try {
            return $next($request);
        } finally {
            $history->stop();
        }
    }
}
