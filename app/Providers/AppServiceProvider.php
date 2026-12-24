<?php

namespace App\Providers;

use App\Models\AudioAlbum;
use App\Models\AudioTrack;
use App\Models\Episode;
use App\Models\Series;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'episode' => Episode::class,
            'audio_track' => AudioTrack::class,
            'audio_album' => AudioAlbum::class,
            'series' => Series::class,
        ]);
    }
}
