@php($options = is_array($field->options) ? $field->options : (json_decode($field->options ?: '[]', true) ?: []))
@if($field->type === 'textarea')
    <textarea class="form-control" name="{{ $name }}" placeholder="{{ $field->placeholder }}" @required($field->required)>{{ $value }}</textarea>
@elseif(in_array($field->type, ['dropdown','radio']))
    <select class="form-select" name="{{ $name }}{{ $field->type === 'multi-select' ? '[]' : '' }}" @required($field->required)>
        <option value="">Choose...</option>
        @foreach($options as $option)<option value="{{ $option }}" @selected((string)$value === (string)$option)>{{ $option }}</option>@endforeach
    </select>
@elseif($field->type === 'multi-select')
    <select class="form-select" name="{{ $name }}[]" multiple @required($field->required)>
        @foreach($options as $option)<option value="{{ $option }}" @selected(in_array($option, (array)$value, true))>{{ $option }}</option>@endforeach
    </select>
@elseif($field->type === 'checkbox')
    <input type="hidden" name="{{ $name }}" value="0"><input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" @checked((bool)$value)>
@else
    <input class="form-control" type="{{ in_array($field->type, ['number','decimal','currency']) ? 'number' : ($field->type === 'date' ? 'date' : ($field->type === 'email' ? 'email' : 'text')) }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $field->placeholder }}" @if($field->min !== null) min="{{ $field->min }}" @endif @if($field->max !== null) max="{{ $field->max }}" @endif @if($field->max_length) maxlength="{{ $field->max_length }}" @endif @required($field->required)>
@endif
