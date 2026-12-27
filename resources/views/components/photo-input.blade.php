@props(['label' => __('Add photo'), 'name' => 'photo', 'camera' => false])
<label class="foto"><input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" data-photo @if($camera) capture="environment" @endif><x-ico n="foto" /><span>{{ $label }}</span></label>
