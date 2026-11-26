<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\JobOpening;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = collect([
            'home', 'about.company', 'about.team', 'why.choose.us', 'how.we.work',
            'recruitment.processes', 'staffing.solutions', 'contact', 'employee.overview',
            'employer.overview', 'faq', 'place.job', 'apply.now', 'job.openings',
        ])->map(fn ($name) => ['url' => route($name), 'modified' => null]);

        foreach (JobOpening::where('status', 'active')->get(['slug', 'updated_at']) as $job) {
            $pages->push(['url' => route('job.details.show', $job), 'modified' => $job->updated_at?->toAtomString()]);
        }

        $posts = BlogPost::where('status', 'published')->get(['slug', 'updated_at', 'published_at', 'created_at']);
        $latestBlogChange = $posts->max(fn ($post) => ($post->updated_at ?? $post->published_at ?? $post->created_at)?->toAtomString());
        $pages->push(['url' => route('blog.grid'), 'modified' => $latestBlogChange]);

        // Keep these URLs aligned with the public blog's pagination and canonical URLs.
        for ($page = 2; $page <= (int) ceil($posts->count() / BlogPost::PER_PAGE); $page++) {
            $pages->push(['url' => route('blog.grid', ['page' => $page]), 'modified' => $latestBlogChange]);
        }

        foreach ($posts as $post) {
            $pages->push([
                'url' => route('blog.details.show', $post),
                'modified' => ($post->updated_at ?? $post->published_at ?? $post->created_at)?->toAtomString(),
            ]);
        }

        return response()->view('seo.sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\nDisallow: /super-admin/\nDisallow: /employee/\nDisallow: /job-search\nSitemap: ".route('seo.sitemap')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
