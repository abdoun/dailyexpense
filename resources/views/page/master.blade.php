@php($showConsent = !in_array($preferencesConsent ?? null, ['accepted', 'declined'], true) && !request()->is('pages/privacy'))
<html lang="{{ $lang_default }}" @if($lang_default=='ar')dir="rtl" @else dir="ltr" @endif>
<head>
	<meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <title>{{ trans('home.Title') }}</title>
	<link rel="icon" type="image/x-icon" href="{{ asset('/favicon.ico') }}">
    <!-- Bootstrap -->
	<link rel="stylesheet" href="{{ asset('/css/app.css') }}">
	<link rel="stylesheet" href="{{ asset('/css/bootstrap-theme.min.css') }}">
	<style>
	.consent-backdrop {
		position: fixed;
		top: 0;
		right: 0;
		bottom: 0;
		left: 0;
		background: rgba(0, 0, 0, .5);
		z-index: 1050;
	}
	.consent-modal {
		position: fixed;
		top: 0;
		right: 0;
		bottom: 0;
		left: 0;
		z-index: 1051;
		display: flex;
		align-items: center;
		justify-content: center;
		padding: 15px;
		overflow-y: auto;
	}
	.consent-dialog {
		background: #fff;
		border-radius: 4px;
		box-shadow: 0 8px 30px rgba(0, 0, 0, .3);
		max-width: 560px;
		width: 100%;
		padding: 20px 22px;
	}
	.consent-dialog h3 { margin-top: 0; }
	.consent-actions { margin-top: 15px; }
	.consent-actions form { display: inline; margin-right: 10px; }
	body.has-consent { overflow: hidden; }
	@media (max-width: 767px) {
		.consent-modal { align-items: flex-start; }
	}
	</style>
</head>
    <body class="@if($showConsent) has-consent @endif">
	<div class="container" style="border:1px #f0f0f0 solid;">
	
	
		@section('header_bar')
		<nav class="navbar navbar-default" style="background-color:#8B9206;margin-bottom:0;min-height:20px;border:0px;">
			  <div class="container">
				<div class="navbar-header @if($lang_default=='ar') navbar-right @else navbar-left @endif">
				  <button type="button" class="navbar-toggle" data-toggle="collapse" data-target="#myNavbar">
					<span class="icon-bar"></span>
					<span class="icon-bar"></span>
					<span class="icon-bar"></span> 
				  </button>
				  <a class="navbar-brand href="#">{{ trans('home.Title') }}</a>
				</div>
				<div class="collapse navbar-collapse" id="myNavbar">
				<div>
				  <ul class="nav navbar-nav @if($lang_default=='ar') navbar-right pull-right @else navbar-left @endif">
					<li @if($active=='home') class="active" @endif @if($lang_default=='ar') style="float:right" @endif><a href="{{ asset('pages/index') }}">{{ trans('home.HOME') }}</a></li>
					<!--<li class="@if($active=='Title') active @endif" @if($lang_default=='ar') style="float:right" @endif><a href="{{ asset('pages/Title') }}">{{ trans('Title.title') }}</a></li>
					<li class="@if($active=='list') active @endif" @if($lang_default=='ar') style="float:right" @endif><a href="{{ asset('pages/list') }}"> {{ trans('list.LIST') }}</a></li>-->
					@if(Session::has('username'))
						<li class="dropdown @if($active=='membership') active @endif">
						  <a data-target="#" href="#" data-toggle="dropdown" aria-haspopup="true" role="button" aria-expanded="false" class="dropdown-toggle">
						  {{trans('membership.membership')}}
							<span class="caret"></span>
						  </a>
						  <ul class="dropdown-menu" role="menu">
							<!--<li class="@if($active=='membership_login') active @endif"><a href="{{ asset('membership/login') }}"><span class="glyphicon glyphicon-log-in" aria-hidden="true"></span> {{ trans("membership.login") }}</a></li>-->
							<li class="@if($active=='membership_profile') active @endif"><a href="{{ asset('membership/profile') }}"><span class="glyphicon glyphicon-list-alt" aria-hidden="true"></span> {{ trans("membership.profile") }}</a></li>
							<li class="@if($active=='membership_changepass') active @endif"><a href="{{ asset('membership/changepass') }}"><span class="glyphicon glyphicon-edit" aria-hidden="true"></span> {{ trans("membership.changepass") }}</a></li>
							<li class="divider"></li>
							<li><a href="{{ asset('membership/logout') }}"><span class="glyphicon glyphicon-log-out" aria-hidden="true"></span> {{ trans("membership.logout") }}</a></li>
						  </ul>
						</li>
                        <li class="dropdown @if($active=='expense') active @endif">
						  <a data-target="#" href="#" data-toggle="dropdown" aria-haspopup="true" role="button" aria-expanded="false" class="dropdown-toggle">
						  {{trans('expense.expenses')}}
							<span class="caret"></span>
						  </a>
						  <ul class="dropdown-menu" role="menu">
							<!--<li class="@if($active=='membership_login') active @endif"><a href="{{ asset('membership/login') }}"><span class="glyphicon glyphicon-log-in" aria-hidden="true"></span> {{ trans("membership.login") }}</a></li>-->
							<li class="@if($active=='transactions') active @endif"><a href="{{ asset('expense/transactions') }}"><span class="glyphicon glyphicon-credit-card" aria-hidden="true"></span> {{ trans("expense.transactions") }}</a></li>
							<li class="@if($active=='categories') active @endif"><a href="{{ asset('expense/categories') }}"><span class="glyphicon glyphicon-th-list" aria-hidden="true"></span> {{ trans("expense.categories") }}</a></li>
							<li class="divider"></li>
                            <li class="@if($active=='budget') active @endif"><a href="{{ asset('expense/budget') }}"><span class="glyphicon glyphicon-euro" aria-hidden="true"></span> {{ trans("expense.budget") }}</a></li>
							<li class="@if($active=='report') active @endif"><a href="{{ asset('expense/report') }}"><span class="glyphicon glyphicon-align-left" aria-hidden="true"></span> {{ trans("expense.report") }}</a></li>
                            <li class="@if($active=='charts') active @endif"><a href="{{ asset('expense/charts') }}"><span class="glyphicon glyphicon-indent-left" aria-hidden="true"></span> {{ trans("expense.charts") }}</a></li>
                            <li class="@if($active=='calendar') active @endif"><a href="{{ asset('expense/calendar') }}"><span class="glyphicon glyphicon-calendar" aria-hidden="true"></span> {{ trans("expense.calendar") }}</a></li>
                            <li class="divider"></li>
                            <li class="@if($active=='export_import') active @endif"><a href="{{ asset('page/export_import') }}"><span class="glyphicon glyphicon-import" aria-hidden="true"></span> {{ trans("expense.export_import") }}</a></li>
						  </ul>
						</li>
					@else
						<li class="@if($active=='membership_login') active @endif"><a href="{{ asset('membership/login') }}">{{ trans('membership.LOGIN') }}</a></li>
                        <li class="@if($active=='membership_signup') active @endif"><a href="{{ asset('membership/signup') }}">{{ trans('membership.SIGNUP') }}</a></li>
					@endif
                    <li class="@if($active=='privacy') active @endif" @if($lang_default=='ar') style="float:right" @endif><a href="{{ asset('pages/privacy') }}">{{ trans('privacy.privacy_notes') }}</a></li>
                    <li class="@if($active=='contacts') active @endif" @if($lang_default=='ar') style="float:right" @endif><a href="{{ asset('pages/contacts') }}">{{ trans('contacts.CONTACTS') }}</a></li>					
				  </ul>
				  <ul class="nav navbar-nav @if($lang_default=='ar') navbar-left @else navbar-right @endif">
					<li class="dropdown">
					  <a id="dLabel" data-target="#" href="#" data-toggle="dropdown" aria-haspopup="true" role="button" aria-expanded="false">
					  @if($lang_default=='ar') عربي @elseif($lang_default=='en') English @elseif($lang_default=='de') Deutsch @elseif($lang_default=='tr') Türkçe @else {{trans('home.languages')}} @endif
						<span class="caret"></span>
					  </a> 
					  <ul class="dropdown-menu" role="menu" aria-labelledby="dLabel">
						<li @if($lang_default=='en') class="active" @endif><a href="{{ asset('pages/lang/en') }}">English</a></li>
						<li @if($lang_default=='tr') class="active" @endif><a href="{{ asset('pages/lang/tr') }}">Türkçe</a></li>
                        <li @if($lang_default=='de') class="active" @endif><a href="{{ asset('pages/lang/de') }}">Deutsch</a></li>
						<li @if($lang_default=='ar') class="active" @endif><a href="{{ asset('pages/lang/ar') }}">عربي</a></li>
					  </ul>
					</li>
				  </ul>
				</div>
			  </div>
			</nav>
        @show
		<div id="demo-banner" class="alert alert-warning" role="note" style="margin-bottom:0">
			<span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span>
			<strong>{{ trans('home.demo_notice') }}</strong>
		</div>
		<div class="row" style="border:1px #f0f0f0 solid;">
        @section('header')
            <div class="col-xs-12 hidden-xs" style="padding:0"><img src="{{ asset('assets/images/ust1.jpg') }}" class="img-responsive" /> </div>
        @show
	</div>
        <div class="row" style="background-image:url('{{ asset('assets/images/bg.jpg') }}');background-repeat: repeat-x;background-position: top;">
			<div class="col-xs-12">
				<h2 style="text-align:center"> @yield('content_title', trans('home.HOME') ) </h2>
				@if(isset($showHomeNotice) && $showHomeNotice)
					<p>{{ trans('home.home_notice') }}</p>
				@endif
				@yield('content',trans('home.home_content'))
			</div>
			@section('footer')
				<div class="col-xs-12" style="padding:10px 0;text-align:center;direction: ltr;color:#C0C0C0">
					<a href="{{ asset('pages/privacy') }}" style="color:#C0C0C0">{{ trans('privacy.privacy_notes') }}</a>
					&middot;
					<a href="https://abdullah-alaswad.link/impressum" target="_blank" rel="noopener noreferrer" style="color:#C0C0C0">{{ trans('privacy.imprint') }}</a>
					<br>Powered by Abdullah Alaswad
				</div>
			@show
		</div>
		
    </div>
	@if($showConsent)
	<div class="consent-backdrop" aria-hidden="true"></div>
	<div id="consent-banner" class="consent-modal" role="dialog" aria-modal="true" aria-labelledby="consent-title">
		<div class="consent-dialog">
			<h3 id="consent-title">{{ trans('privacy.privacy_settings') }}</h3>
			<p>{{ trans('privacy.banner') }}</p>
			<p><a href="{{ asset('pages/privacy') }}" target="_blank" rel="noopener noreferrer">{{ trans('privacy.privacy_notes') }}</a></p>
			<div class="consent-actions">
				<form method="post" action="{{ asset('pages/consent') }}">
					<input type="hidden" name="_token" value="{{ csrf_token() }}">
					<input type="hidden" name="consent" value="accepted">
					<button type="submit" class="btn btn-primary" autofocus>{{ trans('privacy.accept') }}</button>
				</form>
				<form method="post" action="{{ asset('pages/consent') }}">
					<input type="hidden" name="_token" value="{{ csrf_token() }}">
					<input type="hidden" name="consent" value="declined">
					<button type="submit" class="btn btn-default">{{ trans('privacy.decline') }}</button>
				</form>
			</div>
		</div>
	</div>
	@endif
    <script src="{{ asset('/js/jquery.min.js') }}"></script>
    <script src="{{ asset('/js/bootstrap.min.js') }}"></script>
    </body>
</html>