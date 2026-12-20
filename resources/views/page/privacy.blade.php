@extends('page.master')
@section('header')
	@parent
@stop
@section('header_bar')
	@parent
@stop
@section('content_title')
{{ trans('privacy.privacy_notes') }}
@stop
@section('content')
<div class="privacy-policy">
	<p><em>{{ trans('privacy.translation_notice') }}</em></p>
	<p>{{ trans('privacy.last_updated') }}</p>

	<h3>{{ trans('privacy.controller') }}</h3>
	<p>{{ trans('privacy.controller_text') }}</p>
	<p>{{ trans('privacy.dpo_text') }}</p>

	<h3>{{ trans('privacy.overview') }}</h3>
	<p>{{ trans('privacy.overview_text') }}</p>

	<h3>{{ trans('privacy.data_we_process') }}</h3>
	<ul>
		<li>{{ trans('privacy.account_data') }}</li>
		<li>{{ trans('privacy.expense_data') }}</li>
		<li>{{ trans('privacy.session_data') }}</li>
		<li>{{ trans('privacy.server_logs') }}</li>
		<li>{{ trans('privacy.contact_data') }}</li>
	</ul>

	<h3>{{ trans('privacy.purposes_legal_basis') }}</h3>
	<ul>
		<li>{{ trans('privacy.legal_basis_account') }}</li>
		<li>{{ trans('privacy.legal_basis_security') }}</li>
		<li>{{ trans('privacy.legal_basis_consent') }}</li>
		<li>{{ trans('privacy.legal_basis_legal') }}</li>
	</ul>

	<h3>{{ trans('privacy.cookies') }}</h3>
	<p>{{ trans('privacy.cookies_text') }}</p>
	<ul>
		<li>{{ trans('privacy.cookie_session') }}</li>
		<li>{{ trans('privacy.cookie_consent') }}</li>
		<li>{{ trans('privacy.cookie_language') }}</li>
	</ul>
	<p>{{ trans('privacy.no_local_storage') }}</p>

	<h3>{{ trans('privacy.recipients') }}</h3>
	<p>{{ trans('privacy.recipients_text') }}</p>

	<h3>{{ trans('privacy.third_country') }}</h3>
	<p>{{ trans('privacy.third_country_text') }}</p>

	<h3>{{ trans('privacy.retention') }}</h3>
	<p>{{ trans('privacy.retention_text') }}</p>

	<h3>{{ trans('privacy.your_rights') }}</h3>
	<p>{{ trans('privacy.rights_text') }}</p>
	<p>{{ trans('privacy.rights_complaint') }}</p>
	<p>{{ trans('privacy.authority') }}</p>
	<p>{{ trans('privacy.rights_contact') }}</p>

	<h3>{{ trans('privacy.no_automated') }}</h3>
	<p>{{ trans('privacy.no_automated_text') }}</p>

	<h3>{{ trans('privacy.obligation') }}</h3>
	<p>{{ trans('privacy.obligation_text') }}</p>

	<h3>{{ trans('privacy.security') }}</h3>
	<p>{{ trans('privacy.security_text') }}</p>

	<h3>{{ trans('privacy.minors') }}</h3>
	<p>{{ trans('privacy.minors_text') }}</p>

	<h3>{{ trans('privacy.changes') }}</h3>
	<p>{{ trans('privacy.changes_text') }}</p>

	<h3>{{ trans('privacy.contact') }}</h3>
	<p>{{ trans('privacy.contact_text') }}</p>
	<p><a href="https://abdullah-alaswad.link/impressum" target="_blank" rel="noopener noreferrer">{{ trans('privacy.imprint') }}</a></p>

	<h3 id="consent">{{ trans('privacy.privacy_settings') }}</h3>
	<p>
		{{ trans('privacy.consent_status') }}:
		@if(($preferencesConsent ?? null) === 'accepted')
			<strong>{{ trans('privacy.consent_accepted') }}</strong>
		@elseif(($preferencesConsent ?? null) === 'declined')
			<strong>{{ trans('privacy.consent_declined') }}</strong>
		@else
			<strong>{{ trans('privacy.consent_none') }}</strong>
		@endif
	</p>
	<p>{{ trans('privacy.consent_change') }}</p>
	<form method="post" action="{{ asset('pages/consent') }}" style="display:inline">
		<input type="hidden" name="_token" value="{{ csrf_token() }}">
		<input type="hidden" name="consent" value="accepted">
		<button type="submit" class="btn btn-primary btn-sm">{{ trans('privacy.accept') }}</button>
	</form>
	<form method="post" action="{{ asset('pages/consent') }}" style="display:inline">
		<input type="hidden" name="_token" value="{{ csrf_token() }}">
		<input type="hidden" name="consent" value="declined">
		<button type="submit" class="btn btn-default btn-sm">{{ trans('privacy.decline') }}</button>
	</form>
</div>
@stop
