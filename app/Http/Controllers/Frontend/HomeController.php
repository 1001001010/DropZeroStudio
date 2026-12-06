<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\HomePageService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Отображает публичную главную страницу.
     *
     * @param HomePageService $homePageService
     * @return Response
     */
    public function __invoke(HomePageService $homePageService): Response
    {
        return Inertia::render(
            'welcome',
            $homePageService->getPageData()
        );
    }
}