<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
Use App\Models\Ads;
use Illuminate\Support\Facades\Storage;

class AdsController extends Controller
{
    public function image(Ads $ad)
    {
        // Serve uploaded ads through Laravel when public/storage is not linked.
        $path = $ad->url;
        abort_unless(is_string($path) && preg_match('~^images/[a-zA-Z0-9_-]+\.(?:jpe?g|png|gif|webp|avif|bmp)$~i', $path), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $req){
       
        $req->validate([
            'image_file'=>'required',
        ]);

        $ad = new Ads();
       
        if($req->hasFile('image_file')){
            $image = $req->file('image_file');
            $path = $image->store('images', 'public');
            $ad->url = $path;
            $ad->save();
            return back()->with('msg', 'Your ad photo was successfully uploaded');
        }

        return "hello";

    }

    public function destroy($id){
        $ad = Ads::find($id);
        $image_url = $ad->url;
        if ($image_url) {
            Storage::disk('public')->delete($image_url); // Delete old image
        }
        $ad->delete();
        return back()->with('msg', 'The ad photo was successfully deleted');
    }
}
