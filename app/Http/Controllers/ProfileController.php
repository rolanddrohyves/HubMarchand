<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'photo' => [
                'nullable',
                File::image()
                    ->types(['jpg', 'jpeg', 'png', 'webp'])
                    ->max(2048)
                    ->dimensions(Rule::dimensions()->maxWidth(1200)->maxHeight(1200)),
            ],
        ])->validateWithBag('profile');

        $photoPath = null;
        if (isset($validated['photo'])) {
            $photoPath = $validated['photo']->store('users/profile-photos', 'public');

            if (! is_string($photoPath)) {
                throw new \RuntimeException('La photo de profil n’a pas pu être enregistrée.');
            }
        }

        $previousPhotoPath = $user->profile_photo_path;
        $profileData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($photoPath) {
            $profileData['profile_photo_path'] = $photoPath;
        }

        $user->update($profileData);

        if ($photoPath && $previousPhotoPath) {
            Storage::disk('public')->delete($previousPhotoPath);
        }

        return back()->with('profile-status', 'Les informations du profil ont été mises à jour.');
    }
}
