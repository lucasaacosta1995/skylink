@php($map=['PENDING'=>'text-bg-secondary','CONFIRMED'=>'text-bg-success','CANCELLED'=>'text-bg-danger','CHECKED_IN'=>'text-bg-info'])
<span class="badge {{ $map[$status] ?? 'text-bg-secondary' }} badge-status">{{ $status }}</span>
