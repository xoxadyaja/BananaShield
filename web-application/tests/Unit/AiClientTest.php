<?php

namespace Tests\Unit;

use App\Services\AiClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiClientTest extends TestCase
{
    public function test_detect_part_forwards_the_uploaded_image_mime_type(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/detect-part' => Http::response([
                'success' => true,
                'is_banana_image' => true,
                'part' => 'Leaf',
                'usable' => true,
                'message' => 'The primary banana plant view is Leaf.',
            ]),
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $image = UploadedFile::fake()->createWithContent('plant.png', $png);

        $result = app(AiClient::class)->detectPart($image);

        $this->assertTrue($result['success']);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://127.0.0.1:8001/detect-part'
                && str_contains($request->body(), 'Content-Type: image/png');
        });
    }
}
