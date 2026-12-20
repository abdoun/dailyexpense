<?php namespace App\Http\Controllers\pages;
use Illuminate\Support\Facades\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use App\Services\UserDataEraser;
use Illuminate\Support\Facades\Hash;
use App;
use Session;
use DB;
class membership extends Controller {



    /**
	 * Create a new controller instance.
	 *
	 * @return void
	 */
	public function __construct()
	{
		//$this->middleware('guest');
	}

	/**
	 * Show the application welcome screen to the user.
	 *
	 * @return Response
	 */
	public function getIndex()
	{
		return view('page.master',['active' => 'home','lang_default'=>app()->getLocale()]);
	}
    public function getSignup($msg='')
	{
		return view('membership.signup',['active' => 'membership_signup','lang_default'=>app()->getLocale(),'msg'=>$msg]);
	}
    public function getProfile($msg='')
	{
        if(!$this->satisfied())  return $this->getLogin();

		return view('membership.profile',['active' => 'membership_profile','lang_default'=>app()->getLocale(),'msg'=>$msg]);
	}
    public function getChangepass($msg='')
	{
        if(!$this->satisfied())  return $this->getLogin();
		return view('membership.changepass',['active' => 'membership_changepass','lang_default'=>app()->getLocale(),'msg'=>$msg]);
	}
    public function postChangepass()
    {
        if(!$this->satisfied())  return $this->getLogin();
        $user_id=$this->satisfied();
        $input = Request::all();
        if (empty($input['code_capthca']) || Session::get('new_string')!=$input['code_capthca'])
        {
            $msg='error_code_kaptcha';
            return $this->getChangepass($msg);
        }
        elseif(empty($input['password']))
        {
            $msg='field_empty';
            return $this->getChangepass($msg);
        }
        else
        {
            DB::table('users')
                ->where('id',$user_id)
                ->update(['password'=>Hash::make($input['password'])]);
            $msg='reset';
            return $this->getChangepass($msg);
        }

    }
    public function getDeleteAccount($msg='')
    {
        if(!$this->satisfied())  return $this->getLogin();
        return view('membership.deleteaccount',['active' => 'membership_profile','lang_default'=>app()->getLocale(),'msg'=>$msg]);
    }
    public function postDeleteAccount()
    {
        $user_id = $this->satisfied();
        if(!$user_id)  return $this->getLogin();

        $input = Request::all();
        $user = DB::table('users')->where('id', $user_id)->first();

        if(empty($input['password']) || !$user || !$this->passwordMatches($input['password'], $user->password))
        {
            return $this->getDeleteAccount('delete_error_password');
        }
        if(empty($input['confirm']))
        {
            return $this->getDeleteAccount('delete_error_confirm');
        }

        (new UserDataEraser())->erase($user);

        session()->invalidate();
        session()->regenerateToken();

        return $this->getLogin('delete_success');
    }
    public function getForgetpass($msg='')
    {
        return view('membership.forgetpass',['active' => 'membership_forgetpass','lang_default'=>app()->getLocale(),'msg'=>$msg]);
    }
    public function postSignup()
	{
		$input = Request::all();
		if (empty($input['code_capthca']) || Session::get('new_string')!=$input['code_capthca'])
		{
			$msg='error_code_kaptcha';
			return $this->getSignup($msg);
		}
        elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
          $msg = "Invalid_email_format";
          return $this->getSignup($msg.':'.$input['email']); 
        }
		elseif(empty($input['username']) || empty($input['password']))
		{
			$msg='field_empty';
			return $this->getSignup($msg);
		}
		else
		{
			$exists = DB::table('users')
				->where('username', $input['username'])
				->orWhere('email', $input['email'])
				->exists();
			if($exists)
			{
				$msg='error_usr_already_existed';
				return $this->getLogin($msg);
			}
			else
			{
			 //////// insert new user/////////////////////////
             DB::table('users')->insert(
                    ['email' => $input['email'], 'username' => $input['username'],'password'=>Hash::make($input['password']),'active'=>1]
                );
				session()->regenerate();
				Session::put('username', $input['username']);
				$msg='thanks';
				return view('membership.membership',['active' => 'membership','lang_default'=>app()->getLocale(),'msg'=>$msg]);
			}
			
		}
	}
	public function getLogin($msg='')
	{
		return view('membership.login',['active' => 'membership_login','lang_default'=>app()->getLocale(),'msg'=>$msg]);
	}
	public function postSignin()
	{
		$input = Request::all();
		if (empty($input['code_capthca']) || Session::get('new_string')!=$input['code_capthca'])
		{
			$msg='error_code_kaptcha';
			return $this->getLogin($msg);
		}
		elseif(empty($input['username']) || empty($input['password']))
		{
			$msg='field_empty';
			return $this->getLogin($msg);
		}
		else
		{
			$user = DB::table('users')
				->where('username', $input['username'])
				->where('active', 1)
				->first();

			if(!$user || !$this->passwordMatches($input['password'], $user->password))
			{
				$msg='error_usr_pass';
				return $this->getLogin($msg);
			}
			else
			{
				// Upgrade legacy MD5 hashes transparently after a successful login.
				if($this->isLegacyHash($user->password))
				{
					DB::table('users')->where('id', $user->id)->update(['password'=>Hash::make($input['password'])]);
				}
				session()->regenerate();
				Session::put('username', $input['username']);
				$msg='thanks';
				return view('membership.membership',['active' => 'membership','lang_default'=>app()->getLocale(),'msg'=>$msg]);
			}
			
		}
	}
	private function passwordMatches($password, $stored)
	{
		if($this->isLegacyHash($stored))
		{
			return hash_equals((string)$stored, md5($password));
		}
		return Hash::check($password, $stored);
	}
	private function isLegacyHash($stored)
	{
		$info = password_get_info((string)$stored);
		return $info['algoName'] === 'unknown';
	}
	public function satisfied()
    {
        $user_id = DB::table('users')->where('username', Session::get('username'))->value('id');
        return $user_id ?: false;
    }
	public function getLogout()
	{
        if(!$this->satisfied())  return $this->getLogin();
        Session::forget('username');
        $msg='thanks';
        return $this->getLogin($msg);
	}
	public function getImgcaptcha()
	{
		$string = bin2hex(random_bytes(16));
		Session::put("new_string",strtoupper( substr($string, 17, 4)));  
		return response()->view('page.imgcaptcha',['new_string'=>Session::get('new_string')])
			->header('Content-Type', 'image/png');
	}
}