<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    /**
     * Display the About Us Page.
     *
     * The page's text lives in Pages/About.vue. This used to also send a
     * company timeline, leadership team, "reasons" and a journey video that
     * the page never rendered — content inherited from another project, which
     * still showed up in the page source. Only the SEO meta is passed now.
     */
    public function index(): Response
    {
        return Inertia::render('About', [
            'meta' => [
                'title' => 'About VIZORA FOODS | Premium Spices Crafted for Flavour',
                'description' => 'VIZORA FOODS makes premium masala powders, marination masalas and whole spices — carefully selected, finely ground and hygienically packed. Read our story.',
            ],
        ]);
    }
}
