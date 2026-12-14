<?php

namespace App\Http\Controllers;

use App\Support\Seo\Robots;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        return response(Robots::render(route('sitemap.index')), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
