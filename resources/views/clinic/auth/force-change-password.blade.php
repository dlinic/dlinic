@extends('layouts.clinic.app')

@section('title', __('تغيير كلمة المرور الإجباري'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-key"></i> {{ __('تغيير كلمة المرور المؤقتة') }}</h1>
        <p>{{ __('يرجى تعيين كلمة مرور جديدة خاصة بك للمتابعة في استخدام لوحة العيادة.') }}</p>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="tile">
            <h4 class="tile-title">{{ __('تحديث كلمة المرور') }}</h4>
            <form action="{{ route('clinic.password.force.update') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="current_password">{{ __('كلمة المرور الحالية (المؤقتة)') }}</label>
                    <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="password">{{ __('كلمة المرور الجديدة') }}</label>
                    <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="password_confirmation">{{ __('تأكيد كلمة المرور الجديدة') }}</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-clinic-primary btn-block">
                    <i class="fa fa-save"></i> {{ __('حفظ كلمة المرور والمتابعة') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
