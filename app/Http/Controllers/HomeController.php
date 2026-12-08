<?php

namespace App\Http\Controllers;

use App\Models\AboutPage;
use App\Models\Event;
use App\Models\Counter;
use App\Models\LearningSetting;
use App\Models\LearningFeature;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featuredUpdates = Event::featured()
            ->with('images')
            ->orderBy('date', 'desc')
            ->take(3)
            ->get();

        $counters = Counter::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $learningSettings = LearningSetting::current();
        $learningFeatures = LearningFeature::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Editable home page sections (Admin > Home Page)
        $home = AboutPage::with('items')->whereIn('slug', AboutPage::slugsIn('home'))->get()->keyBy('slug');
        $hero = $home->get('home-hero');

        // Background slideshow images from public/images/hero_section
        $heroSlides = collect();
        $heroDir = public_path('images/hero_section');
        if (is_dir($heroDir)) {
            $heroSlides = collect(scandir($heroDir) ?: [])
                ->filter(fn (string $file) => preg_match('/\.(jpe?g|png|webp)$/i', $file) === 1 && is_file($heroDir . DIRECTORY_SEPARATOR . $file))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->map(fn (string $file) => asset('images/hero_section/' . rawurlencode($file)));
        }

        return view('home', compact(
            'home',
            'hero',
            'heroSlides',
            'featuredUpdates',
            'counters',
            'learningSettings',
            'learningFeatures'
        ));
    }
}
