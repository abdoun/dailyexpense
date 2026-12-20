<?php namespace App\Http\Controllers\pages;
use Illuminate\Support\Facades\Request;
use Illuminate\Http\Response;
use App\Http\Controllers\Controller;
use App;
use Session;
use DB;
class homepage extends Controller {

	/*
	|--------------------------------------------------------------------------
	| Welcome Controller
	|--------------------------------------------------------------------------
	|
	| This controller renders the "marketing page" for the application and
	| is configured to only allow guests. Like most of the other sample
	| controllers, you are free to modify or remove it as you desire.
	|
	*/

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
		return view('page.master',['active' => 'home','lang_default'=>app()->getLocale(),'showHomeNotice'=>true]);
	}
	public function getLang($lang='en')
	{
		$lang = in_array($lang, ['en', 'de', 'tr', 'ar'], true) ? $lang : 'en';
		if (Request::cookie('preferences_consent') === 'accepted') {
			Session::put('lang', $lang);
		}
		App::setLocale($lang);
		return view('page.master',['active' => 'home','lang_default' => $lang]);
	}
	public function postConsent()
	{
		$choice = Request::input('consent') === 'accepted' ? 'accepted' : 'declined';
		if ($choice === 'accepted') {
			Session::put('lang', app()->getLocale());
		} else {
			Session::forget('lang');
		}
		$cookie = cookie('preferences_consent', $choice, 60 * 24 * 180, '/', null, Request::isSecure(), true, false, 'lax');
		return redirect()->back()->withCookie($cookie);
	}
	public function getContacts()
	{
		return view('page.contacts',['active' => 'contacts','lang_default'=>app()->getLocale()]);
	}
    public function getPrivacy()
	{
		return view('page.privacy',['active' => 'privacy','lang_default'=>app()->getLocale()]);
	}
	public function getImgcaptcha()
	{
		$string = bin2hex(random_bytes(16));
		Session::put("new_string",strtoupper( substr($string, 17, 4)));  
		return response()->view('page.imgcaptcha',['new_string'=>Session::get('new_string')])
			->header('Content-Type', 'image/png');
	}
}