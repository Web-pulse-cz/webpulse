<?php

namespace App\Http\Controllers\Client\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\Newsletter\Newsletter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class NewsletterController extends Controller
{
    public function store(Request $request, ?string $lang = null): JsonResponse
    {
        $this->handleLanguage($lang);
        $siteId = $this->handleSite($request->header('X-Site-Hash'));

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255|unique:newsletters,email',
            'firstname' => 'nullable|string|max:255',
            'lastname' => 'nullable|string|max:255',
            'addressing' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return Response::json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $newsletter = new Newsletter;

            $newsletter->fill($validator->validated());
            $newsletter->locale = $lang ?? app()->getLocale();

            $newsletter->save();

            $newsletter->saveSites($newsletter, [$siteId]);

            DB::commit();
        } catch (\Throwable|\Exception $e) {
            DB::rollBack();

            return Response::json(['message' => 'An error occurred while saving newsletter.'], 500);
        }

        return Response::json();
    }
}
