<?php

namespace App\Modules\Progress\TaskProgress\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Progress\TaskProgress\Http\Requests\TaskProgressIndexRequest;
use App\Modules\Progress\TaskProgress\Services\TaskProgressService;
use Illuminate\Http\JsonResponse;

class TaskProgressController extends Controller
{
    public function __invoke(
        TaskProgressIndexRequest $request,
        TaskProgressService $taskProgress,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return response()->json($taskProgress->forUser($user, $request->validated()));
    }
}
