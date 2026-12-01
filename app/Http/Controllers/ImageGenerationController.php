<?php

namespace App\Http\Controllers;

use App\Http\Resources\ImageGenerationItemResourceCollection;
use App\Models\ImageGenerationJob;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class ImageGenerationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $jobs = ImageGenerationJob::where([
            'is_active' => true,
            'user_id' => $user->id,
        ])->orderByDesc('updated_at')
        // ->limit(10)
        ->get();

        $jobCollection = new ImageGenerationItemResourceCollection($jobs);

        return Inertia::render('chats/ChatHome', [
            'chats' => $jobCollection->resolve(),
            'user' => $user->id
        ]);
    }
}
