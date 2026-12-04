<?php

namespace App\Http\Controllers;

use App\Http\Resources\AttemptHistoryResource;
use App\Http\Resources\UserStatisticsResource;
use App\Models\User;
use App\Services\UserProgressService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserProgressController extends Controller
{
    public function __construct(private readonly UserProgressService $progressService) {}

    public function index(User $user): AnonymousResourceCollection
    {
        return AttemptHistoryResource::collection(
            $this->progressService->getAttemptHistory($user),
        );
    }

    public function statistics(User $user): UserStatisticsResource
    {
        return new UserStatisticsResource(
            $this->progressService->getStatistics($user),
        );
    }
}
