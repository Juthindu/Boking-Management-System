<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class UploadToGoogleDrive implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public $path;
    public $uploadKey;

    public function __construct($path, $uploadKey)
    {
        $this->path = $path;
        $this->uploadKey = $uploadKey;
    }


    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $filePath = storage_path('app/' . $this->path);
        $fileMetadata = json_encode([
            'name' => basename($this->path),
            'parents' => [config('services.google.folder_id')],
        ]);

        $response = Http::withToken($this->getAccessToken())
            ->attach('metadata', $fileMetadata, 'metadata.json')
            ->attach('file', file_get_contents($filePath), basename($this->path))
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart');

        if ($response->successful()) {
            Cache::put($this->uploadKey, 'completed', now()->addMinutes(10));
        } else {
            Cache::put($this->uploadKey, 'failed', now()->addMinutes(10));
        }
    }
    private function getAccessToken(){
        $client_id = \Config('services.google.client_id');
        $client_secret = \Config('services.google.client_secret');
        $refresh_token= \Config('services.google.refresh_token');
        $response = Http::post("https://oauth2.googleapis.com/token", [
            'client_id' => $client_id,
            'client_secret' => $client_secret,
            'refresh_token' => $refresh_token,
            'grant_type' => 'refresh_token',
        ]);
        $accessToken = json_decode((string)$response->getBody(),true)['access_token'];
        return $accessToken;
    }
}
