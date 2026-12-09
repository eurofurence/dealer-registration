<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OpenIDService;
use Illuminate\Http\Request;

class FrontChannelLogoutController extends Controller
{
    public function __invoke(Request $request)
    {
        \Auth::logout();

        $idToken = OpenIDService::getSessionAccessToken()?->getValues()['id_token'];
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect("https://identity.eurofurence.org/oauth2/sessions/logout?id_token_hint={$idToken}");
    }
}
