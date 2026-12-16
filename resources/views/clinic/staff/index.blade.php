@extends('layouts.clinic.app')

@section('title', __('طاقم العيادة'))

@section('content')
<div class="app-title">
    <div>
        <h1><i class="fa fa-users"></i> {{ __('إدارة طاقم العمل والموظفين') }}</h1>
        <p>{{ __('إجمالي الطاقم:') }} <strong>{{ (int) ($data['total_staff'] ?? 0) }}</strong></p>
    </div>
    <button type="button" class="btn btn-sm btn-clinic-primary" data-toggle="modal" data-target="#addStaffModal">
        <i class="fa fa-user-plus"></i> {{ __('إضافة موظف جديد') }}
    </button>
</div>

<div class="tile">
    <div class="table-responsive">
        <table class="table table-hover table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('الاسم') }}</th>
                    <th>{{ __('النوع / الدور') }}</th>
                    <th>{{ __('الهاتف / البريد') }}</th>
                    <th>{{ __('الحالة') }}</th>
                    <th>{{ __('الإجراءات') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($data['staff'] ?? []) as $member)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $member['name'] ?? '-' }}</strong></td>
                        <td>
                            @php
                                $staffTypeLabel = match ($member['staff_type'] ?? '') {
                                    'doctor' => __('طبيب'),
                                    'nurse' => __('تمريض'),
                                    'secretary' => __('سكرتارية / استقبال'),
                                    'accountant' => __('محاسب'),
                                    'assistant_doctor' => __('طبيب مساعد'),
                                    default => ($member['staff_type'] ?? '-'),
                                };
                            @endphp
                            <span class="badge badge-info">{{ $staffTypeLabel }}</span>
                            <span class="badge badge-dark">{{ $member['role'] ?? '-' }}</span>
                        </td>
                        <td>
                            <div dir="ltr">{{ $member['phone'] ?? '-' }}</div>
                            <small class="text-muted">{{ $member['email'] ?? '' }}</small>
                        </td>
                        <td>
                            <span class="badge {{ !empty($member['is_active']) ? 'badge-success' : 'badge-danger' }}">
                                {{ !empty($member['is_active']) ? __('نشط') : __('معطل') }}
                            </span>
                        </td>
                        <td>
                            @if(($member['staff_type'] ?? '') !== 'doctor')
                                <form action="{{ route('clinic.staff.toggle-status', $member['id']) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="is_active" value="{{ !empty($member['is_active']) ? '0' : '1' }}">
                                    <button type="submit" class="btn btn-xs {{ !empty($member['is_active']) ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        {{ !empty($member['is_active']) ? __('تعطيل') : __('تفعيل') }}
                                    </button>
                                </form>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('لا يوجد موظفون مسجلون.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addStaffModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form class="modal-content" action="{{ route('clinic.staff.store') }}" method="POST">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('إضافة موظف جديد للعيادة') }}</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('الاسم') }} *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('الاسم بالإنجليزية') }}</label>
                        <input type="text" name="name_en" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('النوع الوظيفي') }} *</label>
                        <select name="staff_type" class="form-control" required>
                            <option value="secretary">{{ __('سكرتارية / استقبال') }}</option>
                            <option value="nurse">{{ __('تمريض') }}</option>
                            <option value="assistant_doctor">{{ __('طبيب مساعد') }}</option>
                            <option value="accountant">{{ __('محاسب') }}</option>
                            <option value="other">{{ __('أخرى') }}</option>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('الدور والصلاحيات') }} *</label>
                        <select name="role_id" class="form-control" required>
                            @foreach(($data['clinic_roles'] ?? ($data['roles'] ?? [])) as $role)
                                @if(empty($role['is_default']))
                                    <option value="{{ $role['id'] }}">{{ $role['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>{{ __('رقم الهاتف') }} *</label>
                        <input type="text" name="phone" class="form-control" dir="ltr" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label>{{ __('البريد الإلكتروني') }}</label>
                        <input type="email" name="email" class="form-control" dir="ltr">
                    </div>
                </div>
                <div class="form-group">
                    <label>{{ __('كلمة المرور المؤقتة') }} *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                @if(!empty($data['clinic_branches']))
                    <div class="form-group">
                        <label>{{ __('الفروع المصرح بها') }}</label>
                        <div class="row">
                            @foreach($data['clinic_branches'] as $branch)
                                <div class="col-md-4">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="staffBranch{{ $branch['id'] }}" name="branch_ids[]" value="{{ $branch['id'] }}">
                                        <label class="custom-control-label" for="staffBranch{{ $branch['id'] }}">{{ $branch['name'] }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('إلغاء') }}</button>
                <button type="submit" class="btn btn-clinic-primary">{{ __('حفظ وإضافة الموظف') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
