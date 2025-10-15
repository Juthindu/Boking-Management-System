<?php

namespace App\Http\Controllers\GoogleDrive;

use GuzzleHttp\Client;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Events\UploadProgress;
use App\Jobs\UploadToGoogleDrive;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\SubjectNote;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use GuzzleHttp\Exception\RequestException;

class GoogleDriveController extends Controller
{
    private function token(){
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
    public function index(){
        
        return view('drive_upload');
    }

    public function store(Request $request,  $schedule_id, $subject_id, $note_id)
    {
        // $validation = $request->validate([
        //     'files' => 'required',
        //     'lec_record_name' => 'required'
        // ]);
        Config::set('queue.default', 'sync');

        $accessToken = $this->token();
        $name = $request->lec_record_name;
        $file = $request->file('files')[0];
        $path = $file->getRealPath();

        // Metadata as JSON
        $fileMetadata = json_encode([
            'name' => $name, // File name (title) on Google Drive
            'parents' => [\Config('services.google.folder_id')],
        ]);
        
        set_time_limit(86400); 
        // Prepare the multipart request
        $response = Http::timeout(86400)->withToken($accessToken)
        ->withOptions([
            'progress' => function ($downloadTotal, $downloadBytesSoFar, $uploadTotal, $uploadBytesSoFar) {
                // Calculate the upload progress percentage
                $progress = $uploadTotal > 0 ? ($uploadBytesSoFar / $uploadTotal) * 100 : 0;
                // Broadcast the progress to the frontend
                broadcast(new UploadProgress($progress))->toOthers();
                
                Log::info('Upload Progress:', [
                    'uploadTotal' => $uploadTotal,
                    'uploadBytesSoFar' => $uploadBytesSoFar,
                    'progress' => $progress . '%'
                ]);
            }
        ])
            ->attach('metadata', $fileMetadata, 'metadata.json') // Metadata part
            ->attach('file', file_get_contents($path), $name)   // File content part
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable');
    
        if ($response->successful()) {
            $fileId = $response->json()['id'];
            $file_url = "https://drive.google.com/file/d/$fileId/view";
            SubjectNote::where('id', $note_id )
                        ->update([
                            'video_id'=> $fileId,
                            'video_url' => $file_url
                        ]);

            return response("File uploaded to Google Drive");
        } else {
            return response("Failed to upload file to Google Drive: " . $response->body(), $response->status());
        }
    }
   
    
    

}
