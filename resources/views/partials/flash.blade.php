@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show alert-auto-dismiss d-flex align-items-start gap-2" role="alert">
        
        <div class="flex-grow-1">{{ session('success') }}</div>
        <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" data-bs-dismiss="alert">Tutup</button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show alert-auto-dismiss d-flex align-items-start gap-2" role="alert">
        
        <div class="flex-grow-1">{{ session('error') }}</div>
        <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" data-bs-dismiss="alert">Tutup</button>
    </div>
@endif

@if (session('info'))
    <div class="alert alert-info alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
        
        <div class="flex-grow-1">{{ session('info') }}</div>
        <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" data-bs-dismiss="alert">Tutup</button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <div class="d-flex align-items-start gap-2">
            
            <div class="flex-grow-1">
                <strong class="d-block mb-1">Periksa kembali data berikut:</strong>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary ms-auto" data-bs-dismiss="alert">Tutup</button>
    </div>
@endif
