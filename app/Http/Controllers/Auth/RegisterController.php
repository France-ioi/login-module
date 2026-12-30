<?php

namespace App\Http\Controllers\Auth;

use App\User;
use App\Email;
use App\Badge;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Foundation\Auth\RegistersUsers;
use App\LoginModule\Locale;
use App\LoginModule\LoginSuggestion;
use App\LoginModule\Platform\PlatformContext;
use App\LoginModule\Profile\SchemaConfig;
use App\LoginModule\Turnstile;
use Illuminate\Http\Request;


class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers {
        register as protected traitRegister;
    }

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/profile';

    /**
     * Cloudflare Turnstile verifier.
     *
     * @var \App\LoginModule\Turnstile
     */
    protected $turnstile;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(PlatformContext $context, LoginSuggestion $login_suggestion, Turnstile $turnstile) {
        $this->middleware('guest');
        $this->context = $context;
        $this->login_suggestion = $login_suggestion;
        $this->turnstile = $turnstile;
    }


    public function showRegistrationForm(Request $request)
    {
        $required = $this->requiredAttributes();
        $badge_data = $this->context->badge()->restoreData();
        $values = $badge_data ? $badge_data['user'] : [];
        $client = $this->context->client();

        return view('auth.register', [
            'login_required' => array_search('login', $required) !== false,
            'email_required' => array_search('primary_email', $required) !== false,
            'platform_name' => $client ? $client->name : trans('app.name'),
            'values' => $values,
            'login_validator' => config('profile.login_validator'),
            'suggested_login' => $request->session()->get('suggested_login')
        ]);
    }

    public function register(Request $request)
    {
        $this->turnstile->verify($request, 'signup');
        if($login = $request->get('login')) {
            $suggested_login = $this->login_suggestion->get($login);
            if($suggested_login != $login) {
                return redirect()->back()->withInput()->with('suggested_login', $suggested_login);
            }
        }
        return $this->traitRegister($request);
    }


    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $attributes = $this->requiredAttributes();
        $rules = [
            'password' => 'required|min:6|confirmed'
        ];
        foreach($attributes as $attr) {
            $config = SchemaConfig::$attr();
            $rule = [];
            if(isset($config['required']))  {
                $rule = (array) $config['required'];
            }
            if(isset($config['valid'])) {
                $rule = array_merge($rule, (array) $config['valid']);
            }
            $rules[$attr] = $rule;
        }
        return Validator::make($data, $rules);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return User
     */
    protected function create(array $data)
    {
        $required = $this->requiredAttributes();
        $user_data = [
            'password' => bcrypt($data['password']),
            'language' => Locale::get()
        ];
        $user_data['login'] = $data['login'];
        $user = User::create($user_data);
        if(isset($data['primary_email']) && $data['primary_email']) {
            $email = new Email([
                'role' => 'primary',
                'email' => $data['primary_email']
            ]);
            $user->emails()->save($email);
        }

        $client = $this->context->client();
        if($client && array_search('primary_email', $required) !== false) {
            // Only require verification if email is required by client
            $email->requireVerification();
        }
        if($badge_data = $this->context->badge()->restoreData()) {
            $user->badges()->save(new Badge([
                'code' => $badge_data['code'],
                'url' => '',
                'badge_api_id' => $badge_data['badge_api_id'],
                'data' => $badge_data['user']['data']
            ]));
        }

        return $user;
    }



    public function registered($request, $user) {
        return redirect()->intended('/profile');
    }


    private function requiredAttributes() {
        $attributes = ['login', 'primary_email'];
        if($client = $this->context->client()) {
            $attributes = array_intersect($attributes, $client->user_attributes);
        }
        if(!count($attributes)) {
            $attributes = ['login'];
        }
        return $attributes;
    }


}
