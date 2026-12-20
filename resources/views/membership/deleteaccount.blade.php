@extends('page.master')
@section('header')
	@parent
@stop
@section('header_bar')
	@parent
@stop
@section('content_title')
{{ trans('membership.delete_account') }}
@stop

@section('content')
@if ($msg!='')
<div class="row">
	<div class="col-xs-12">
		<br />
		<div class="alert alert-danger" role="alert">{{ trans("membership.$msg") }}
			<button type="button" class="close" data-dismiss="alert" aria-label="Close">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
	</div>
</div>
@endif

<div class="row">
	<div class="col-xs-12">
		<div class="alert alert-danger">
			<strong>{{ trans('membership.delete_warning') }}</strong>
		</div>
		<p>{{ trans('membership.delete_account_intro') }}</p>
		<p>{{ trans('membership.delete_will_delete') }}</p>
		<ul>
			<li>{{ trans('membership.delete_item_account') }}</li>
			<li>{{ trans('membership.delete_item_records') }}</li>
			<li>{{ trans('membership.delete_item_files') }}</li>
			<li>{{ trans('membership.delete_item_sessions') }}</li>
			<li>{{ trans('membership.delete_item_logs') }}</li>
		</ul>

		<form method="post" action="{{ asset('membership/delete') }}">
			<input type="hidden" name="_token" value="{{ csrf_token() }}">
			<div class="form-group">
				<label for="delete_password">{{ trans('membership.delete_password_hint') }}</label>
				<input type="password" class="form-control" id="delete_password" name="password" autocomplete="current-password" required>
			</div>
			<div class="checkbox">
				<label>
					<input type="checkbox" name="confirm" value="1" required>
					{{ trans('membership.delete_confirm') }}
				</label>
			</div>
			<button type="submit" class="btn btn-danger">{{ trans('membership.delete_button') }}</button>
			<a href="{{ asset('membership/profile') }}" class="btn btn-default">{{ trans('membership.delete_cancel') }}</a>
		</form>
	</div>
</div>
@stop
