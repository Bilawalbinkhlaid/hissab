@extends('layouts.app')

@section('title', 'Roles & Permissions — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Roles & Permissions Management</h3>
        <p class="text-muted small m-0">Create custom business roles and configure access control per user</p>
    </div>
    <a href="{{ route('tenant.roles.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus-circle me-1"></i> Create New Custom Role
    </a>
</div>

<div class="row g-4">
    @foreach($roles as $role)
        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge {{ $role->slug == 'tenant-owner' ? 'bg-primary' : 'bg-secondary' }} text-uppercase">
                                {{ $role->slug == 'tenant-owner' ? 'System Role' : 'Custom Role' }}
                            </span>
                            <span class="badge bg-light text-dark border">
                                <i class="fa-solid fa-users me-1"></i> {{ $role->users_count }} Assigned Users
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">{{ $role->name }}</h4>
                        <p class="text-muted small mb-3">{{ $role->description ?: 'Custom user access permissions policy' }}</p>
                        
                        <div class="p-2 bg-light rounded text-muted small mb-3">
                            <i class="fa-solid fa-lock text-primary me-1"></i>
                            <strong>{{ $role->permissions_count }}</strong> Permission Privileges Granted
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('tenant.roles.edit', $role->id) }}" class="btn btn-outline-primary btn-sm w-100">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Permissions
                        </a>
                        @if($role->tenant_id && $role->slug !== 'tenant-owner')
                            <form action="{{ route('tenant.roles.destroy', $role->id) }}" method="POST" class="delete-form" data-confirm="Are you sure you want to delete this custom role?">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
