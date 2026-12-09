<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class TwiSpeechController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['text' => ['required', 'string', 'max:500']]);

        if (app()->getLocale() !== 'tw') {
            return response()->json(['message' => 'Twi speech is available when Twi is selected.'], 422);
        }

        try {
            $client = Http::acceptJson()->timeout(35);
            $key = config('services.abena.key');
            if (is_string($key) && $key !== '') {
                $client = $client->withToken($key)->withHeaders([
                    'Idempotency-Key' => (string) Str::uuid(),
                ]);
            }

            $response = $client->post('https://abena.mobobi.com/playground/api/v1/tts/synthesize/', [
                'text' => $data['text'],
                'voice' => 'abena_twi_medium',
                'speed' => 1.0,
            ]);
        } catch (Throwable) {
            return response()->json(['message' => 'Twi speech is temporarily unavailable. Please read the response instead.'], 503);
        }

        $audio = $response->json('audio_base64');
        if (! $response->successful() || $response->json('status') !== 'success'
            || $response->json('mime_type') !== 'audio/wav'
            || ! is_string($audio) || strlen($audio) > 4_000_000
            || base64_decode($audio, true) === false) {
            return response()->json(['message' => 'Twi speech is unavailable or its trial credits have run out. Please read the response instead.'], 503);
        }

        return response()->json(['audio' => $audio, 'mimeType' => 'audio/wav']);
    }
}
