<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppDownloadController extends Controller
{
    /**
     * Mengunduh file APK Android terbaru dari direktori storage/app/public/APK.
     */
    public function download(): BinaryFileResponse|RedirectResponse
    {
        $candidateDirs = [
            storage_path('app/public/APK'),
            storage_path('app/public/apk'),
        ];

        $apkFiles = [];
        foreach ($candidateDirs as $dir) {
            if (! File::isDirectory($dir)) {
                continue;
            }

            foreach (File::files($dir) as $file) {
                if (strtolower($file->getExtension()) === 'apk') {
                    $apkFiles[] = $file;
                }
            }

            if (! empty($apkFiles)) {
                break;
            }
        }

        if (empty($apkFiles)) {
            return redirect()
                ->back()
                ->with('error', 'File aplikasi Android (APK) belum tersedia di server.');
        }

        usort($apkFiles, static function (SplFileInfo $a, SplFileInfo $b): int {
            $timeCompare = $b->getMTime() <=> $a->getMTime();
            if ($timeCompare !== 0) {
                return $timeCompare;
            }

            return strcmp($b->getFilename(), $a->getFilename());
        });

        $latestApk = $apkFiles[0];

        return response()->download(
            $latestApk->getPathname(),
            $latestApk->getFilename(),
            [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]
        );
    }
}
