<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->boot();

$response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
    ->withToken(env('OPENAI_API_KEY'))
    ->post('https://api.openai.com/v1/chat/completions', [
        'model' => 'gpt-4o-mini',
        'messages' => [['role' => 'user', 'content' => 'Say hello']],
        'max_tokens' => 10
    ]);

echo "Status: " . $response->status() . "\n";
echo "Response: " . json_encode($response->json(), JSON_PRETTY_PRINT) . "\n";