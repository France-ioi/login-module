@extends('layouts.popup')
@section('header')
    <div class="pageTitle_wrapper">
        <div class="pageTitle">@lang('auth.pwd_reset_header')</div>
        <div class="subtitle">@lang('auth.pwd_reset_receive_email_intro')</div>
    </div>
@endsection
@section('content')
        @if(config('turnstile.enabled'))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
        <div class="panel-heading">
            <a class="back_link" href="{{ url('auth') }}">
                <i class="fas fa-arrow-left"></i>
                @lang('auth.select_another_method')
            </a>
        </div>
        <div class="panel-body">
            <div class="panelTitle">@lang('auth.emails_list_header')</div>
            <div class="text-center">
                <div class="alert-section">
                    @if(session('status'))
                        <div class="alert alert-success">
                            {{ session('status') }}
                        </div>
                    @endif
                    @if($errors->any())
                        <ul class="alert alert-danger">
                            @foreach($errors->all() as $error)
                                <li>{{$error}}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @foreach($emails as $email)
                    {!! BootForm::open(['route' => 'password.email', 'class' => 'reset-psw']) !!}
                        {!! BootForm::hidden('email_id', $email->id) !!}
                        <a href="#" role="submit">{{ EmailMasker::mask($email->email) }}</a>
                        @if(config('turnstile.enabled'))
                            <div class="cf-turnstile" data-sitekey="{{ config('turnstile.sitekey') }}" data-action="reset"></div>
                        @endif
                    {!! BootForm::close() !!}
                @endforeach
            </div>
        </div>

    <script type="text/javascript">
        $(document).ready(function() {
            $('a[role=submit]').each(function(i, el) {
                $(el).click(function() {
                    $(el).closest('form').submit();
                })
            })
        })
    </script>
@endsection
