@if ($errors->any())
    <div class="alert alert-danger" style="margin:0;">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
