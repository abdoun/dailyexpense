@extends('page.master')
@section('header')
	@parent
@stop
@section('header_bar')
	@parent
@stop
@section('content_title')
{{ trans('membership.profile') }}
@stop

@section('content')
@if ($msg!='')
<div class="row">
	<div class="col-xs-12">
	<br />
	<div class="@if(in_array($msg, ['thanks', 'delete_success'])) alert alert-success @else alert alert-danger @endif"  role="alert">{{ trans("membership.$msg") }}
		<button type="button" class="close" data-dismiss="alert" aria-label="Close">
			<span aria-hidden="true">&times;</span>
		</button></div>
	</div>
</div>
@endif

<div class="row">
	<div class="col-xs-12">
		<h3>{{ trans('membership.delete_account') }}</h3>
		<p>{{ trans('membership.delete_warning') }}</p>
		<a class="btn btn-danger" href="{{ asset('membership/delete') }}">{{ trans('membership.delete_account') }}</a>
	</div>
</div>
@stop
