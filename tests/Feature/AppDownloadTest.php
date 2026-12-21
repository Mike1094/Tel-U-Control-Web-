<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AppDownloadTest extends TestCase
{
    public function test_welcome_page_displays_download_app_button(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Download App');
        $response->assertSee(route('app.download'), false);
    }

    public function test_dashboard_layout_displays_download_app_button(): void
    {
        $user = new User([
            'name' => 'Admin',
            'email' => 'admin@telkom.id',
            'role' => 'admin',
        ]);

        Auth::setUser($user);

        try {
            $html = view('layouts.app', [
                'header' => 'Dashboard Admin',
                'slot' => '',
            ])->render();
        } finally {
            Auth::forgetGuards();
        }

        $downloadUrl = route('app.download');
        $downloadPos = strpos($html, $downloadUrl);
        $notifPos = strpos($html, '<!-- Notifications (placeholder) -->');

        $this->assertNotFalse($downloadPos);
        $this->assertNotFalse($notifPos);
        $this->assertLessThan($notifPos, $downloadPos);
        $this->assertStringContainsString('Download App', $html);
    }

    public function test_download_app_serves_latest_apk_from_storage_public_apk(): void
    {
        $apkDir = storage_path('app/public/APK');
        $dirExisted = File::isDirectory($apkDir);

        if (! $dirExisted) {
            File::makeDirectory($apkDir, 0755, true);
        }

        $oldPath = $apkDir . DIRECTORY_SEPARATOR . 'old.apk';
        $latestPath = $apkDir . DIRECTORY_SEPARATOR . 'telu-control-latest.apk';

        try {
            file_put_contents($oldPath, 'dummy-old-apk');
            touch($oldPath, time() - 600);

            file_put_contents($latestPath, 'dummy-latest-apk');
            touch($latestPath, time() + 60);

            clearstatcache();

            $response = $this->get('/download-app');

            $response->assertStatus(200);
            $this->assertStringContainsString(
                'application/vnd.android.package-archive',
                (string) $response->headers->get('content-type')
            );
            $this->assertStringContainsString(
                'telu-control-latest.apk',
                (string) $response->headers->get('content-disposition')
            );
        } finally {
            @unlink($oldPath);
            @unlink($latestPath);
            if (! $dirExisted && File::isDirectory($apkDir) && empty(File::allFiles($apkDir))) {
                File::deleteDirectory($apkDir);
            }
        }
    }

    public function test_download_app_redirects_with_error_when_apk_missing(): void
    {
        foreach ([storage_path('app/public/APK'), storage_path('app/public/apk')] as $dir) {
            if (! File::isDirectory($dir)) {
                continue;
            }
            foreach (File::files($dir) as $file) {
                if (strtolower($file->getExtension()) === 'apk') {
                    $this->markTestSkipped('APK asli sudah ada di direktori APK.');
                }
            }
        }

        $response = $this->from('/')->get('/download-app');

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
    }
}
