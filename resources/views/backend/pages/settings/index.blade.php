@extends('layouts.main')

@section('title', 'Settings')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Settings</h4>
                    </div>
                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="general-tab" data-bs-toggle="tab"
                                    data-bs-target="#general" type="button" role="tab" aria-controls="general"
                                    aria-selected="true">General Settings</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="invoice-tab" data-bs-toggle="tab" data-bs-target="#invoice"
                                    type="button" role="tab" aria-controls="invoice" aria-selected="false">Invoice
                                    Settings</button>
                            </li>
                        </ul>

                        <div class="tab-content mt-3" id="settingsTabsContent">
                            <!-- General Settings Tab -->
                            <div class="tab-pane fade show active" id="general" role="tabpanel"
                                aria-labelledby="general-tab">
                                <form action="{{ route('admin.settings.update_general') }}" method="POST"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="logo" class="form-label">Site Logo</label>
                                        <input type="file" class="form-control" id="logo" name="logo">
                                        @if ($generalSetting->logo)
                                            <img src="{{ Storage::url($generalSetting->logo) }}" alt="Site Logo"
                                                class="mt-2" style="max-width: 200px;">
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label for="logo_dark" class="form-label">Dark Logo</label>
                                        <input type="file" class="form-control" id="logo_dark" name="logo_dark">
                                        @if ($generalSetting->logo_dark)
                                            <img src="{{ Storage::url($generalSetting->logo_dark) }}" alt="Dark Logo"
                                                class="mt-2" style="max-width: 200px;">
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label for="logo_sm" class="form-label">Small Logo</label>
                                        <input type="file" class="form-control" id="logo_sm" name="logo_sm">
                                        @if ($generalSetting->logo_sm)
                                            <img src="{{ Storage::url($generalSetting->logo_sm) }}" alt="Small Logo"
                                                class="mt-2" style="max-width: 200px;">
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Site Email</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="{{ $generalSetting->email }}">
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Site Phone</label>
                                        <input type="text" class="form-control" id="phone" name="phone"
                                            value="{{ $generalSetting->phone }}">
                                    </div>
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Site Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="3">{{ $generalSetting->address }}</textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update General Settings</button>
                                </form>
                            </div>

                            <!-- Invoice Settings Tab -->
                            <div class="tab-pane fade" id="invoice" role="tabpanel" aria-labelledby="invoice-tab">
                                <form action="{{ route('admin.settings.update_invoice') }}" method="POST"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Company Name</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                            value="{{ $invoiceSetting->name }}">
                                    </div>
                                    <div class="mb-3">
                                        <label for="logo" class="form-label">Logo</label>
                                        <input type="file" class="form-control" id="logo" name="logo">
                                        @if ($invoiceSetting->logo)
                                            <img src="{{ Storage::url($invoiceSetting->logo) }}" alt="Logo"
                                                class="mt-2" style="max-width: 200px;">
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label for="contact" class="form-label">Contact</label>
                                        <input type="text" class="form-control" id="contact" name="contact"
                                            value="{{ $invoiceSetting->contact }}">
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="{{ $invoiceSetting->email }}">
                                    </div>
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="3">{{ $invoiceSetting->address }}</textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="invoice_footer" class="form-label">Invoice Footer</label>
                                        <textarea class="form-control" id="invoice_footer" name="invoice_footer" rows="3">{{ $invoiceSetting->invoice_footer }}</textarea>
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="print_invoice_after_saving"
                                            name="print_invoice_after_saving"
                                            {{ $invoiceSetting->print_invoice_after_saving ? 'checked' : '' }}>
                                        <label class="form-check-label" for="print_invoice_after_saving">Print Invoice
                                            After Saving</label>
                                    </div>
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="use_landscape"
                                            name="use_landscape" {{ $invoiceSetting->use_landscape ? 'checked' : '' }}>
                                        <label class="form-check-label" for="use_landscape">Use Landscape Mode</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Update Invoice Settings</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
