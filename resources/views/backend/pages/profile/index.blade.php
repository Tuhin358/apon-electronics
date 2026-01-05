@extends('layouts.main')
@section('title', 'My Profile')

@section('content')
    <div class=" py-4">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">My Profile</h4>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="bi bi-pencil"></i> Edit Profile
                </button>
            </div>

            <div class="card-body">
                {{-- Tabs --}}
                <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="about-tab" data-bs-toggle="tab" href="#about"
                            role="tab">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="security-tab" data-bs-toggle="tab" href="#security"
                            role="tab">Security</a>
                    </li>
                </ul>

                <div class="tab-content mt-3" id="profileTabsContent">
                    {{-- About --}}
                    <div class="tab-pane fade show active" id="about" role="tabpanel">
                        <div class="row">
                            <div class="col-md-3 text-center">
                                <img src="{{ $user->avatar ? asset($user->avatar) : asset('assets/images/default-avatar.png') }}"
                                    alt="Avatar" class="img-thumbnail rounded-circle object-cover"
                                    style="height: 150px;width:150px;">
                            </div>
                            <div class="col-md-9">
                                <p><strong>Name:</strong> {{ $user->name }}</p>
                                <p><strong>Email:</strong> {{ $user->email }}</p>
                                <p><strong>Phone:</strong> {{ $user->phone ?? '-' }}</p>
                                <p><strong>Gender:</strong> {{ ucfirst($user->gender ?? '-') }}</p>
                                <p><strong>Date of Birth:</strong> {{ $user->dob ?? '-' }}</p>
                                <p><strong>Bio:</strong> {{ $user->bio ?? '-' }}</p>

                            </div>
                        </div>
                    </div>

                    {{-- Security --}}
                    <div class="tab-pane fade" id="security" role="tabpanel">
                        <form action="{{ route('admin.profile.password') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label>Current Password</label>
                                <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                    name="current_password">
                                @error('current_password')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label>New Password</label>
                                <input type="password" class="form-control @error('new_password') is-invalid @enderror"
                                    name="new_password">
                                @error('new_password')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="mb-3">
                                <label>Confirm Password</label>
                                <input type="password" class="form-control" name="new_password_confirmation">
                            </div>
                            <button type="submit" class="btn btn-warning">Change Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Profile Modal --}}
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <form action="{{ route('admin.profile.update') }}" method="POST" enctype="multipart/form-data"
                class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileModalLabel">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        @php
                            $readonly = auth()->user()->hasRole('super_admin') ? '' : 'readonly';
                        @endphp
                        <div class="col-12 col-md-6 mb-3">
                            <label>Name</label>
                            <input type="text" class="form-control" name="name" {{ $readonly }}
                                value="{{ $user->name }}">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Username</label>
                            <input type="text" class="form-control" name="username" {{ $readonly }}
                                value="{{ $user->username }}">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" {{ $readonly }}
                                value="{{ $user->email }}">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Phone</label>
                            <input type="text" class="form-control" name="phone" value="{{ $user->phone }}">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select</option>
                                <option value="male" {{ $user->gender == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ $user->gender == 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ $user->gender == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Date of Birth</label>
                            <input type="date" class="form-control" name="dob" value="{{ $user->dob }}">
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Bio</label>
                            <textarea name="bio" class="form-control">{{ $user->bio }}</textarea>
                        </div>
                        <div class="col-12 col-md-6 mb-3">
                            <label>Avatar</label>
                            <input type="file" class="form-control" name="avatar">
                            @if ($user->avatar)
                                <img src="{{ asset($user->avatar) }}" alt="" width="80"
                                    class="mt-2 rounded">
                            @endif
                        </div>

                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
