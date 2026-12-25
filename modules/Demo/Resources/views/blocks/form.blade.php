<form novalidate="novalidate" autocomplete="off"@if ($block['table'] !== null) data-adds-to="{{ $block['table']['id'] }}"@endif>
@foreach ($block['fields'] as $field)
@php($fieldId = $block['id'].'-'.$loop->iteration)
<div class="field" data-field="{{ $field['type'] }}">
<label for="{{ $fieldId }}"><span data-name="text">{{ $field['label'] }}</span>@if ($field['is_required'])<span class="star" aria-hidden="true">*</span>@endif</label>
@if ($field['type'] === 'choice')
<select id="{{ $fieldId }}" aria-describedby="{{ $fieldId }}-error"@if ($field['is_required']) required="required"@endif><option value="">Choose</option>@foreach ($field['options'] as $option)<option>{{ $option }}</option>@endforeach</select>
@elseif ($field['type'] === 'long_text')
<textarea id="{{ $fieldId }}" rows="3" maxlength="500" aria-describedby="{{ $fieldId }}-error"@if ($field['is_required']) required="required"@endif></textarea>
@else
<input id="{{ $fieldId }}" type="{{ ['number' => 'number', 'date' => 'date', 'phone' => 'tel', 'email' => 'email'][$field['type']] ?? 'text' }}" maxlength="120" aria-describedby="{{ $fieldId }}-error"@if ($field['is_required']) required="required"@endif/>
@endif
<p class="error" id="{{ $fieldId }}-error" data-error="text" hidden="hidden"></p>
</div>
@endforeach
<button type="button" class="action" data-do="send">{{ $block['button'] }}</button>
<div class="done" data-done="message" role="status" hidden="hidden">
<p>Sample only, nothing was sent. {{ $block['result'] }}</p>
@if ($block['table'] !== null)
<button type="button" class="small" data-go="{{ $block['table']['screen'] }}">See the entry</button>
@endif
</div>
</form>
