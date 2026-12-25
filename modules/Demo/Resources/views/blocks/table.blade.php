<div class="tools">
<div class="field"><label for="{{ $block['id'] }}-find">Search</label><input id="{{ $block['id'] }}-find" type="search" data-find="text" autocomplete="off"/></div>
@if ($block['statuses'] !== [])
<div class="field"><label for="{{ $block['id'] }}-status">Status</label><select id="{{ $block['id'] }}-status" data-find="status"><option value="">All</option>@foreach ($block['statuses'] as $status)<option>{{ $status }}</option>@endforeach</select></div>
@endif
</div>
<div class="scroll" tabindex="0" role="region" aria-label="{{ $block['title'] }}">
<table>
<thead><tr>@foreach ($block['columns'] as $column)<th scope="col">{{ $column }}</th>@endforeach @if ($block['statuses'] !== [])<th scope="col">Status</th><th scope="col">Action</th>@endif</tr></thead>
<tbody>
@foreach ($block['rows'] as $row)
<tr>@foreach ($row['cells'] as $cell)<td>{{ $cell }}</td>@endforeach @if ($block['statuses'] !== [])<td><span class="pill" data-status="now">{{ $row['status'] }}</span></td><td><button type="button" class="small" data-do="next-status">Next status</button></td>@endif</tr>
@endforeach
</tbody>
</table>
</div>
<p class="empty" data-empty="text" hidden="hidden">Nothing found. Change the search or the status.</p>
<p class="count" data-count="text" role="status"></p>
