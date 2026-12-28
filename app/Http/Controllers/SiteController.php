<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WebsitePage;
use App\Models\WebsitePost;

class SiteController extends Controller
{
    public function home()
    {
        $pages = WebsitePage::where('status', 'published')->orderBy('title')->get();
        $posts = WebsitePost::where('status', 'published')
            ->whereNotNull('published_at')->where('published_at', '<=', now())
            ->latest('published_at')->limit(12)->get();

        return view('site.home', [
            'pages' => $pages, 'posts' => $posts,
            'hospital' => Setting::get('hospital.name', 'Hospital'),
        ]);
    }

    public function page(string $slug)
    {
        $page = WebsitePage::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('site.page', ['page' => $page, 'hospital' => Setting::get('hospital.name', 'Hospital')]);
    }

    public function post(string $slug)
    {
        $post = WebsitePost::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('site.post', ['post' => $post, 'hospital' => Setting::get('hospital.name', 'Hospital')]);
    }
}
