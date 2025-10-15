<?php

namespace App\Http\Controllers;

use App\Models\UserImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserImageController extends Controller
{
    public function userImageUpload(Request $request)
    {


        $request->validate([
            'image' =>  'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($request->hasfile('image')) {
            $image = $request->file('image');
            $imageName = $request->registerNo . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('userImages', $imageName, 'public');
            if (UserImage::where('user_id',  Auth::id())->exists()) {

                $userImage = UserImage::where('user_id', auth()->id())->first();
                if (Storage::exists('public/'. $userImage->image_path)) {
                    Storage::delete('public/' . $userImage->image_path);
                }
                $userImage->delete();
                $this->newImageUpload($imagePath);
            }else{
                $this->newImageUpload($imagePath);
            }
            return response()->json(['success' => 'Image uploaded successfully!', 'image_path' => $imagePath]);
        }
    }
    private function newImageUpload($imagePath){
        $userImage = new UserImage();
        $userImage->user_id = Auth::id();
        $userImage->image_path = $imagePath;
        $userImage->save();
    }
}
