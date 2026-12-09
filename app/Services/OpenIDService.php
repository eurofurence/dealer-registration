<?php

namespace App\Services;

use Cache;
use Http;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\GenericProvider;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Token\AccessTokenInterface;

class OpenIDService
{
    private const SESSION_ACCESS_TOKEN_KEY = 'access_token';

    /**
     * Store the user's access token in the session.
     *
     * Sessions use JSON serialization, so the token is stored as its JSON
     * representation and rebuilt by getSessionAccessToken().
     */
    public static function putSessionAccessToken(AccessTokenInterface $token): void
    {
        Session::put(self::SESSION_ACCESS_TOKEN_KEY, $token->jsonSerialize());
    }

    public static function getSessionAccessToken(): ?AccessToken
    {
        $token = Session::get(self::SESSION_ACCESS_TOKEN_KEY);

        return is_array($token) && !empty($token['access_token']) ? new AccessToken($token) : null;
    }

    public function setupOIDC(Request $request, bool $clientIsAdmin): GenericProvider
    {
        $config = Cache::remember('openid-configuration', now()->addHour(), function () {
            return Http::get(config('services.oidc.url') . "/.well-known/openid-configuration")->json();
        });

        $clientId = config('services.oidc.client_id');
        $clientSecret = config('services.oidc.secret');
        $clientCallback = route('auth.callback');

        return new GenericProvider([
            'clientId' => $clientId,
            'clientSecret' => $clientSecret,
            'redirectUri' => $clientCallback,
            'urlAuthorize' => $config['authorization_endpoint'],
            'urlAccessToken' => $config['token_endpoint'],
            'urlResourceOwnerDetails' => $config['userinfo_endpoint'],
            'accessTokenMethod' => AbstractProvider::METHOD_POST,
            'scopeSeparator' => ' ',
            'scopes' => ['openid', 'offline_access', 'email', 'profile', 'groups'],
        ]);
    }
}
