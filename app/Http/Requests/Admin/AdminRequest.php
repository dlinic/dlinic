<?php
namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Models\AdminRole;
use App\Support\AdminAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        if (! $actor || ! AdminAccess::isRoot($actor)) {
            return false;
        }

        $target = $this->route('admin');
        if ($target instanceof User && ! $target->isSuperAdmin()) {
            abort(404);
        }

        return true;
    }

    /**
     * Normalize legacy "suspend" input name to "suspended".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone')) && preg_match('/^[+\p{Nd}\s().-]+$/u', $this->input('phone'))) {
            $this->merge(['phone' => \App\Support\PhoneNormalizer::normalize($this->input('phone'))]);
        }
        if (($this->isMethod('post') || $this->exists('roles'))
            && ($this->input('roles') === null || $this->input('roles') === '')) {
            $this->merge(['roles' => []]);
        }
        if (! $this->has('suspended') && $this->has('suspend')) {
            $this->merge([
                'suspended' => $this->input('suspend'),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $admin = $this->route('admin');
        $adminId = $admin ? $admin->id : null;
        $isEditingSelf = $admin instanceof User && $this->user()?->id === $admin->id;
        // Email and phone are sign-in identifiers: changing your own needs your current password too.
        $selfCredentialsChanging = $isEditingSelf && ($this->filled('password') || $this->selfIdentifiersChanging($admin));

        return [
            'name'                => ['required', 'string', 'max:91'],
            'email'               => ['required', 'email', 'max:100', Rule::unique(User::class, 'email')->ignore($adminId)],
            'password'            => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:8'],
            'old_password'        => [$selfCredentialsChanging ? 'required' : 'nullable'],
            'phone'               => ['required', 'regex:/^01[0-9]{9}$/', Rule::unique(User::class, 'phone')->ignore($adminId)],
            'suspended'           => ['boolean'],
            'roles' => [$this->isMethod('post') ? 'present' : 'sometimes', 'array'],
            'roles.*' => ['integer', 'distinct', Rule::exists(AdminRole::class, 'id')->where('guard_name', 'web')],
        ];
    }

    protected function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $admin = $this->route('admin');
            if ($this->filled('password') || ($admin instanceof User && $this->selfIdentifiersChanging($admin))) {
                $isEditingSelf = $admin instanceof User && $this->user()?->id === $admin->id;

                if ($isEditingSelf && ! Hash::check((string) $this->input('old_password'), $admin->password)) {
                    $validator->errors()->add('old_password', __('كلمة المرور القديمة غير صحيحة.'));
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required'     => __('الاسم مطلوب.'),
            'name.max'          => __('الاسم يجب ألا يتجاوز 91 حرفاً.'),

            'email.required'    => __('البريد الإلكتروني مطلوب.'),
            'email.email'       => __('صيغة البريد الإلكتروني غير صحيحة.'),
            'email.unique'      => __('هذا البريد الإلكتروني مستخدم بالفعل.'),
            'email.max'         => __('البريد الإلكتروني يجب ألا يتجاوز 100 حرفاً.'),

            'password.required' => __('كلمة المرور مطلوبة.'),
            'password.min'      => __('كلمة المرور يجب أن تكون على الأقل 8 أحرف.'),

            'phone.required'    => __('رقم الهاتف مطلوب.'),
            'phone.regex'       => __('رقم الهاتف يجب أن يتكون من 11 رقمًا ويبدأ بـ 01.'),
            'phone.unique'      => __('رقم الهاتف مستخدم بالفعل.'),

            'suspended.boolean' => __('حالة الحظر يجب ان تكون صحيحة.'),

        ];
    }


    private function selfIdentifiersChanging(User $admin): bool
    {
        return $this->input('email') !== $admin->email
            || \App\Support\PhoneNormalizer::normalize(is_string($this->input('phone')) ? $this->input('phone') : '')
                !== \App\Support\PhoneNormalizer::normalize((string) $admin->phone);
    }
}
