<?php

namespace Modules\AppChannelTiktokProfiles\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use gimucco\TikTokLoginKit;
use Modules\AppChannels\Models\Accounts;

class AppChannelTiktokProfilesController extends Controller
{
    public $tiktok;
    protected $app_id;
    protected $app_secret;
    protected $callback_url;
    protected $scopes;

    public function __construct()
    {
        \Access::check('appchannels.' . module('key'));
        
        $this->app_id = get_option("tiktok_app_id", "");
        $this->app_secret = get_option("tiktok_app_secret", "");
        $this->callback_url = module_url();
        $this->scopes = get_option("tiktok_scopes", "user.info.basic,user.info.profile,user.info.stats,video.list,video.publish");

        if (!$this->app_id || !$this->app_secret) {
            \Access::deny(__('To use TikTok, you must first configure the app ID and app secret.'));
        }

        try {
            $this->tiktok = new TikTokLoginKit\Connector($this->app_id, $this->app_secret, $this->callback_url);
        } catch (\Exception $e) {
            \Log::error('TikTok SDK init error', ['error' => $e->getMessage()]);
            \Access::deny(__('Could not connect to TikTok API: ') . $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $result = [];
        try 
        {
            if( !session("Tiktok_AccessToken") )
            {
                if(!$request->code)
                {
                    return redirect( module_url("oauth") );
                }

                $token = $this->tiktok->verifyCode( $request->code );

                if ( $token->getAccessToken() ) 
                {
                    session( ['Tiktok_AccessToken' => 
                        [
                            "access_token" => $token->getAccessToken(),
                            "refresh_token" => $token->getRefreshToken(),
                            "expires_in" => $token->getExpiresIn(),
                            "refresh_expires_in" => $token->getRefreshExpiresIn(),
                            "scope" => implode(",", $token->getScope()),
                            "token_type" => $token->getTokenType(),
                        ] 
                    ] );
                }
                return redirect( $this->callback_url );
            }
            else
            {
                $accessToken = session("Tiktok_AccessToken"); 
            }

            $this->tiktok->setToken($accessToken['access_token']);

            $response = $this->tiktok->getUser();

            if(!empty($response) && $response->getDisplayName() != "")
            {
                $result[] = [
                    'id' => $response->getOpenID(),
                    'name' => $response->getDisplayName(),
                    'avatar' => $response->getBestAvatar(),
                    'desc' => __("Profile"),
                    'link' => "https://www.tiktok.com/@" . $response->getDisplayName(),
                    'oauth' => $accessToken,
                    'module' => $request->module['module_name'],
                    'reconnect_url' => $request->module['uri']."/oauth",
                    'social_network' => 'tiktok',
                    'category' => 'profile',
                    'login_type' => 1,
                    'can_post' => 1,
                    'data' => "",
                    'proxy' => 0,
                ];

                $channels = [
                    'status' => 1,
                    'message' => __('Succeeded')
                ];
            }
            else
            {
                $channels = [
                    'status' => 0,
                    'message' => __('No profile to add'),
                ];
            }
          
        } 
        catch (\Exception $e) 
        {
            $channels = [
                'status' => 0,
                'message' => $e->getMessage(),
            ];
        }

        $channels = array_merge($channels, [
            'channels' => $result,
            'module' => $request->module,
            'save_url' => url_app('channels/save'),
            'reconnect_url' => module_url('oauth'),
            'oauth' => session("Tiktok_AccessToken")
        ]);

        session( ['channels' => $channels] );
        return redirect( url_app("channels/add") );
    }

    public function oauth(Request $request)
    {
        $request->session()->forget('Tiktok_AccessToken');
        $login_url = $this->tiktok->getRedirect(explode(',', $this->scopes));
        return redirect($login_url);
    }

    public function settings(){
        return view('appchanneltiktokprofiles::settings');
    }

    protected function ensureAccessToken(Accounts $account): array
    {
        $token = json_decode($account->token, true) ?: [];

        if (empty($token['access_token'])) {
            throw new \Exception(__('Missing TikTok access token.'));
        }

        $this->tiktok->setToken($token['access_token']);
        $probe = $this->tiktok->getCreatorQueryInfo();

        if (empty($probe->error) || ($probe->error->code ?? null) !== 'access_token_invalid') {
            return [$token, $probe];
        }

        if (empty($token['refresh_token'])) {
            throw new \Exception(__('TikTok access token is invalid and no refresh token is available. Please reconnect this account.'));
        }

        $refreshed = $this->tiktok->refreshToken($token['refresh_token']);
        if (!$refreshed || !$refreshed->getAccessToken()) {
            throw new \Exception(__('TikTok access token refresh failed. Please reconnect this account.'));
        }

        $token = [
            'access_token' => $refreshed->getAccessToken(),
            'refresh_token' => $refreshed->getRefreshToken(),
            'expires_in' => $refreshed->getExpiresIn(),
            'refresh_expires_in' => $refreshed->getRefreshExpiresIn(),
            'scope' => implode(',', $refreshed->getScope()),
            'token_type' => $refreshed->getTokenType(),
        ];

        $account->update([
            'token' => json_encode($token, JSON_UNESCAPED_UNICODE),
        ]);

        $this->tiktok->setToken($token['access_token']);
        $probe = $this->tiktok->getCreatorQueryInfo();

        if (!empty($probe->error)) {
            throw new \Exception(__('TikTok access token is invalid. Please reconnect this account.'));
        }

        return [$token, $probe];
    }

    public function creatorInfo(Request $request)
    {
        $accountIds = array_values(array_filter((array) $request->input('accounts', [])));

        if (empty($accountIds)) {
            return response()->json([
                'status' => 0,
                'message' => __('Please select at least one TikTok profile.'),
            ]);
        }

        $accounts = Accounts::query()
            ->where('team_id', $request->team_id)
            ->where('social_network', 'tiktok')
            ->whereIn('id_secure', $accountIds)
            ->get();

        if ($accounts->isEmpty()) {
            return response()->json([
                'status' => 0,
                'message' => __('TikTok profile not found.'),
            ]);
        }

        $profiles = [];
        $errors = [];

        foreach ($accounts as $account) {
            try {
                list($token, $rawQuery) = $this->ensureAccessToken($account);
                $query = $this->tiktok->getCreatorQuery();
                $data = $rawQuery->data ?? null;

                if (!$query) {
                    throw new \Exception(__('TikTok did not return creator information.'));
                }

                $privacyOptions = $query->getPrivacyOptions();
                if (empty($privacyOptions)) {
                    $privacyOptions = [TikTokLoginKit\Connector::PRIVACY_PRIVATE];
                }

                $profiles[] = [
                    'id' => $account->id_secure,
                    'name' => $account->name,
                    'nickname' => $query->getNickname() ?: $account->name,
                    'username' => $query->getUsername() ?: $account->username,
                    'avatar' => $query->getAvatarUrl() ?: \Media::url($account->avatar),
                    'privacy_level_options' => array_values($privacyOptions),
                    'comment_disabled' => $query->areCommentsOff(),
                    'duet_disabled' => $query->isDuetOff(),
                    'stitch_disabled' => $query->isStitchOff(),
                    'max_video_post_duration_sec' => (int) $query->getMaxVideoDuration(),
                    'can_post' => $data ? $this->resolveCreatorCanPost($data) : true,
                ];
            } catch (\Throwable $e) {
                $errors[] = $account->name . ': ' . $e->getMessage();
            }
        }

        if (empty($profiles)) {
            return response()->json([
                'status' => 0,
                'message' => implode(' ', $errors) ?: __('Unable to load TikTok creator info.'),
            ]);
        }

        return response()->json([
            'status' => 1,
            'data' => [
                'profiles' => $profiles,
                'errors' => $errors,
            ],
        ]);
    }

    protected function resolveCreatorCanPost(object $data): bool
    {
        foreach (['can_post', 'creator_can_post', 'postable', 'can_publish'] as $key) {
            if (property_exists($data, $key)) {
                return (bool) $data->{$key};
            }
        }

        return true;
    }
}
