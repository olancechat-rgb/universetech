@foreach ($accounts->groupBy('type') as $typeKey => $list)
  <optgroup label="{{ \App\Models\Account::typeMeta($typeKey)['label'] }}">
    @foreach ($list as $acc)
      <option value="{{ $acc->id }}" @selected((int) ($selected ?? 0) === $acc->id)>{{ $acc->code }} — {{ $acc->name }}@if (! $acc->is_active) (inactive)@endif</option>
    @endforeach
  </optgroup>
@endforeach
