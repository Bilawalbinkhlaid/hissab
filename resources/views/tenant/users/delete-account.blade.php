@extends('layouts.app')

@section('title', 'Delete Account — HISSAB')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-danger bg-opacity-10 border-0 py-3">
                    <h5 class="mb-0 text-danger fw-bold">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i> Delete Your Account
                    </h5>
                </div>
                <div class="card-body p-4">
                    <p class="mb-3">Hi <strong>{{ auth()->user()->name }}</strong>,</p>
                    <p class="text-muted mb-4">
                        Are you sure you want to delete your account? This action is
                        <strong class="text-danger">permanent and cannot be undone</strong>.
                        All your role assignments and access will be removed immediately,
                        and you will be signed out.
                    </p>
                    <div class="alert alert-warning d-flex align-items-start gap-2 mb-4">
                        <i class="fa-solid fa-circle-info mt-1"></i>
                        <div class="small">
                            <strong>Note:</strong> Tenant Owner accounts cannot be deleted.
                        </div>
                    </div>
                    <form method="POST" action="{{ route('tenant.delete-account.confirm') }}" id="deleteAccountForm">
                        @csrf
                        <div class="d-flex gap-2 justify-content-end">
                            <a href="{{ route('tenant.dashboard') }}" class="btn btn-light border">
                                <i class="fa-solid fa-xmark me-1"></i> No, Cancel
                            </a>
                            <button type="submit" class="btn btn-danger">
                                <i class="fa-solid fa-trash me-1"></i> Yes, Delete My Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $('#deleteAccountForm').on('submit', function(e) {
        e.preventDefault();
        let form = this;
        Swal.fire({
            title: 'Delete Your Account?',
            text: 'This will permanently delete your account and sign you out. This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Yes, Delete',
            cancelButtonText: 'No, Keep My Account'
        }).then((result) => {
            if (result.isConfirmed) { form.submit(); }
        });
    });
</script>
@endsection