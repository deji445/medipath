<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TwiSpeechTest extends TestCase
{
    public function test_twi_reply_can_be_converted_to_audio(): void
    {
        Http::fake(['abena.mobobi.com/*' => Http::response([
            'status' => 'success',
            'mime_type' => 'audio/wav',
            'audio_base64' => base64_encode('RIFFtest'),
        ])]);

        $this->withSession(['locale' => 'tw'])
            ->postJson('/speech/twi', ['text' => 'Akwaaba.'])
            ->assertOk()
            ->assertJsonPath('audio', base64_encode('RIFFtest'));

        Http::assertSent(fn ($request) => $request['text'] === 'Akwaaba.'
            && $request['voice'] === 'abena_twi_medium');
    }

    public function test_speech_rejects_english_locale_and_overlong_text(): void
    {
        Http::fake();

        $this->postJson('/speech/twi', ['text' => 'Hello'])->assertUnprocessable();
        $this->withSession(['locale' => 'tw'])
            ->postJson('/speech/twi', ['text' => str_repeat('a', 501)])
            ->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_provider_failure_returns_a_readable_error_without_exposing_text(): void
    {
        Http::fake(['abena.mobobi.com/*' => Http::response(['message' => 'Provider secret error'], 503)]);

        $this->withSession(['locale' => 'tw'])
            ->postJson('/speech/twi', ['text' => 'Me ho yɛ me yaw.'])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Twi speech is unavailable or its trial credits have run out. Please read the response instead.');
    }
}
