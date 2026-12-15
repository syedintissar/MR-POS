{{-- brand, model and description of one product on a bill (each can be switched off in Settings -> Receipt text) --}}
@foreach(\App\Support\BillDetails::lines($product) as $line)<div class="small">{{ $line }}</div>@endforeach
