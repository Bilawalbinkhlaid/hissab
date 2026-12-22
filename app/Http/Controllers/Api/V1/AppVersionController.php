<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;

class AppVersionController extends BaseApiController
{
    /**
     * Check Mobile App Version & Force Update Status.
     * GET /api/v1/app-version?platform=android&current_version=1.0.0
     */
    public function check(Request $request)
    {
        $platform = strtolower((string) $request->input('platform', 'android'));
        if (!in_array($platform, ['android', 'ios'])) {
            $platform = 'android';
        }

        $currentVersion = trim((string) $request->input('current_version', '1.0.0'));

        $versions = [
            'android' => [
                'latest_version' => env('APP_ANDROID_LATEST_VERSION', '1.0.0'),
                'min_supported_version' => env('APP_ANDROID_MIN_VERSION', '1.0.0'),
                'store_url' => env('APP_ANDROID_STORE_URL', 'https://play.google.com/store/apps/details?id=pk.hissab.app'),
            ],
            'ios' => [
                'latest_version' => env('APP_IOS_LATEST_VERSION', '1.0.0'),
                'min_supported_version' => env('APP_IOS_MIN_VERSION', '1.0.0'),
                'store_url' => env('APP_IOS_STORE_URL', 'https://apps.apple.com/app/hissab/id0000000000'),
            ],
        ];

        $cfg = $versions[$platform];
        $forceUpdate = version_compare($currentVersion, $cfg['min_supported_version'], '<');
        $updateAvailable = version_compare($currentVersion, $cfg['latest_version'], '<');

        return $this->successResponse([
            'platform' => $platform,
            'current_version' => $currentVersion,
            'latest_version' => $cfg['latest_version'],
            'min_supported_version' => $cfg['min_supported_version'],
            'force_update' => $forceUpdate,
            'update_available' => $updateAvailable,
            'store_url' => $cfg['store_url'],
            'message' => $forceUpdate
                ? 'A critical update is required. Please update the app to continue.'
                : ($updateAvailable ? 'A new version of Hissab is available.' : 'Your app is up to date.'),
        ]);
    }
}
