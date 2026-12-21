<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Popup;
use App\Models\PopupView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Phase 10 — storefront popup tracking endpoints.
 *  - POST /popup/{popup}/impression : beacon fired by public/js/popup.js when the modal opens.
 *    Counted once per browser session per popup; also remembers "once_user" views.
 *  - POST /popup/{popup}/click      : button form target — counts the click, then redirects to the button URL.
 */
class PopupController extends Controller
{
    public function impression(Request $request, Popup $popup): JsonResponse
    {
        if (! $popup->isLive()) {
            return response()->json(['ok' => false], 404);
        }

        $sessionKey = 'popup_imp_'.$popup->id;
        if (! $request->session()->has($sessionKey)) {
            $popup->increment('impressions');
            $request->session()->put($sessionKey, true);
        }

        $userId = auth('web')->id();
        if ($userId && $popup->frequency === 'once_user') {
            PopupView::query()->updateOrCreate(
                ['popup_id' => $popup->id, 'user_id' => $userId],
                ['viewed_at' => now()],
            );
        }

        return response()->json(['ok' => true]);
    }

    public function click(Request $request, Popup $popup): RedirectResponse
    {
        $popup->increment('clicks');

        $url = trim((string) $popup->button_url);
        if ($url === '') {
            return redirect('/');
        }
        if (preg_match('#^https?://#i', $url)) {
            return redirect()->away($url);
        }

        return redirect(str_starts_with($url, '/') ? $url : '/'.$url);
    }
}
