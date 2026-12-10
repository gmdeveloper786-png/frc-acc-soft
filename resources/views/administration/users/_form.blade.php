@php($selectedRoles = old('roles', isset($user) ? $user->roles->pluck('name')->all() : []))
@php($selectedBranches = old('branches', isset($user) ? $user->branches->pluck('id')->all() : []))
@php($editingSelf = isset($user) && auth()->user()?->is($user))
<div class="form-grid">
    <div><label class="form-label" for="name">Full Name</label><input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div><label class="form-label" for="email">Email</label><input class="form-control @error('email') is-invalid @enderror" id="email" type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div><label class="form-label" for="password">Password {{ isset($user) ? '(leave blank to keep current)' : '' }}</label><div class="password-field"><input class="form-control @error('password') is-invalid @enderror" id="password" type="password" name="password" {{ isset($user) ? '' : 'required' }}>@include('partials.password-toggle', ['target' => 'password'])</div>@error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    <div><label class="form-label" for="password_confirmation">Confirm Password</label><div class="password-field"><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" {{ isset($user) ? '' : 'required' }}>@include('partials.password-toggle', ['target' => 'password_confirmation'])</div></div>
</div>
@if($editingSelf)
    @foreach($user->roles->pluck('name') as $roleName)<input type="hidden" name="roles[]" value="{{ $roleName }}">@endforeach
    @foreach($user->branches->pluck('id') as $branchId)<input type="hidden" name="branches[]" value="{{ $branchId }}">@endforeach
    <input type="hidden" name="is_active" value="{{ $user->is_active ? '1' : '0' }}">
@else
    <div class="form-section"><h3>Access assignment</h3><p>Roles determine permissions; branches determine which records this user may access.</p>
        {{-- Protected system Administrator and Director authority roles are not freely assignable here. Held ones stay assigned and are shown read-only; the server rejects any unauthorized change. --}}
        @php($heldAdministrator = isset($user) && $user->roles->contains('name', \App\Enums\SystemRole::Administrator->value))
        @php($heldAuthorityRoles = $roles->filter(fn ($role) => filled($role->approval_authority) && isset($user) && $user->roles->contains('name', $role->name)))
        <div class="choice-grid">@foreach($roles->reject(fn ($role) => ($role->name === \App\Enums\SystemRole::Administrator->value) || (filled($role->approval_authority) && ! $canManageDirector)) as $role)<label class="choice-card"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $role->name }}" @checked(in_array($role->name, $selectedRoles))><span><strong>{{ $role->name }}</strong><small>{{ $role->max_branches ? 'Maximum '.$role->max_branches.' branch(es)' : 'No role-level branch limit' }}</small>@if($role->approval_authority)<small class="d-block text-warning-emphasis">Carries Director approval authority — granting or removing it is audited and needs a reason.</small>@endif</span></label>@endforeach</div>
        @if($heldAdministrator)
            <input type="hidden" name="roles[]" value="{{ \App\Enums\SystemRole::Administrator->value }}">
            <p class="small text-muted mt-2 mb-0">This account holds the Administrator role and automatically has access to all branches across the organization.</p>
        @else
            <p class="small text-muted mt-2 mb-0">Administrator role is not assigned here: it is provisioned only from the server console.</p>
        @endif
        @if(! $canManageDirector)
            @foreach($heldAuthorityRoles as $role)<input type="hidden" name="roles[]" value="{{ $role->name }}">@endforeach
            <p class="small text-muted mt-2 mb-0">@if($heldAuthorityRoles->isNotEmpty())This user holds the {{ $heldAuthorityRoles->pluck('name')->implode(', ') }} role. It stays assigned and can only be changed by an existing Director or the Director provisioning procedure.@else Director authority is not assigned here: it is granted only by an existing Director or the Director provisioning procedure.@endif</p>
        @endif
        @error('roles')<div class="text-danger small mt-2" role="alert">{{ $message }}</div>@enderror
        @if($canManageDirector && $roles->contains(fn ($role) => filled($role->approval_authority)))<div class="mt-3"><label class="form-label" for="authority_reason">Reason for changing Director authority</label><input class="form-control @error('authority_reason') is-invalid @enderror" id="authority_reason" name="authority_reason" maxlength="1000" value="{{ old('authority_reason') }}" placeholder="Required only when granting or removing Director authority">@error('authority_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>@endif
    </div>
    <div class="form-section"><h3>Assigned branches</h3>@if($heldAdministrator)<p class="small text-muted mb-2">Administrator accounts automatically access all branches across the organization.</p>@endif<div class="choice-grid">@forelse($branches as $branch)<label class="choice-card"><input class="form-check-input" type="checkbox" name="branches[]" value="{{ $branch->id }}" @checked(in_array($branch->id, array_map('intval', $selectedBranches)))><span><strong>{{ $branch->name }}</strong><small>{{ $branch->city ?: 'City not provided' }}</small></span></label>@empty<p class="text-muted">Sync FRC branches before assigning branch access.</p>@endforelse</div></div>
    <div class="form-check form-switch mt-4"><input type="hidden" name="is_active" value="0"><input class="form-check-input" id="is_active" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $user->is_active ?? true))><label class="form-check-label" for="is_active">Active user</label></div>
@endif
<div class="form-actions"><a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Cancel</a><button class="btn btn-primary" type="submit">{{ isset($user) ? 'Save Changes' : 'Create User' }}</button></div>
