<button
    type="button"
    class="blend-ingredient"
    data-slug="{{ $ingredient['slug'] }}"
    x-bind:class="chosen === '{{ $ingredient['slug'] }}' && 'is-chosen'"
    wire:click="addPour('{{ $ingredient['slug'] }}')"
    @disabled($this->isFull())
>
    <span class="blend-swatch" style="background: {{ $ingredient['color'] }}"></span>
    <span>{{ $ingredient['name'] }}</span>
    @if ($this->pourCount($ingredient['slug']) > 0)
        <span class="blend-badge">× {{ $this->pourCount($ingredient['slug']) }}</span>
    @endif
</button>
