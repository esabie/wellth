<x-filament-panels::page>
    <div
        class="blend"
        x-data="{ pours: [], settling: false, chosen: null, full: false }"
        x-on:blend-reset.window="pours = []; settling = false; chosen = null; full = false"
        x-on:blend-poured.window="
            chosen = $event.detail.slug;
            full = !!$event.detail.full;
            settling = false;
            pours.push({ id: Date.now() + Math.random(), color: $event.detail.color, land: $event.detail.land });
            $nextTick(() => settling = true);
        "
    >
        @unless ($this->showingCustomer)
        <div class="blend-stage">
            <div class="blend-column blend-column-left">
                @foreach ($this->leftIngredients() as $ingredient)
                    @include('filament.pages.partials.blend-ingredient', ['ingredient' => $ingredient])
                @endforeach
            </div>

            <div class="blend-center">
                <div class="blend-meter-wrap">
                    <p class="blend-meter" x-bind:class="settling && 'is-settling'">{{ $this->filledMl() }}ml / {{ \App\Support\BlendBottle::CAPACITY_ML }}ml</p>
                    <template x-for="pour in pours" :key="pour.id">
                        <span
                            class="blend-plus"
                            x-text="full ? 'Full' : '+30ml'"
                            x-init="setTimeout(() => pours = pours.filter(item => item.id !== pour.id), 900)"
                        ></span>
                    </template>
                </div>

                <div class="blend-bottle" aria-hidden="true" x-bind:class="settling && (full ? 'is-settling is-full-pour' : 'is-settling')">
                    <div class="blend-cap"></div>
                    <div class="blend-neck">
                        <template x-for="pour in pours" :key="'stream-' + pour.id">
                            <span class="blend-stream" x-bind:style="`--pour:${pour.color}`"></span>
                        </template>
                    </div>
                    <div class="blend-body" x-bind:class="settling && 'is-settling'">
                        <template x-for="pour in pours" :key="'drop-' + pour.id">
                            <span class="blend-pour-fx" x-bind:style="`--land:${pour.land}; --pour:${pour.color}`">
                                <span class="blend-drop"></span>
                                <span class="blend-splash"></span>
                            </span>
                        </template>
                        <div class="blend-fill">
                            @foreach ($this->layers() as $index => $layer)
                                <div
                                    wire:key="layer-{{ $index }}"
                                    class="blend-layer"
                                    style="background: {{ $layer['color'] }}"
                                    title="{{ $layer['name'] }}"
                                ></div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <p class="blend-count">{{ count($this->pours) }} / {{ \App\Support\BlendBottle::maxPours() }} pours</p>

                <p class="blend-recipe">
                    @if ($this->recipe() !== '')
                        {{ $this->recipe() }}
                    @else
                        The bottle is empty.
                    @endif
                </p>

                @error('pours')
                    <p class="blend-error">{{ $message }}</p>
                @enderror

                <div class="blend-actions">
                    <button type="button" wire:click="undoPour" @disabled(count($this->pours) === 0)>
                        Undo last pour
                    </button>
                    <button type="button" wire:click="clearBottle" @disabled(count($this->pours) === 0)>
                        Clear
                    </button>
                </div>
            </div>

            <div class="blend-column blend-column-right">
                @foreach ($this->rightIngredients() as $ingredient)
                    @include('filament.pages.partials.blend-ingredient', ['ingredient' => $ingredient])
                @endforeach
            </div>
        </div>

        <div class="blend-next">
            @if (count($this->blends) > 0)
                <ul class="blend-queue">
                    @foreach ($this->blends as $index => $blend)
                        <li wire:key="queued-blend-{{ $index }}">
                            <span>Blend {{ $index + 1 }}: {{ $this->blendRecipe($blend['pours']) }}</span>
                            <button type="button" wire:click="removeBlend({{ $index }})">Remove</button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <p class="blend-order-note">
                @if ($this->pours !== [] && ! $this->isFull())
                    Finish this bottle or clear it, then add another blend or continue.
                @elseif ($this->isFull())
                    This bottle is full. Add another blend, or continue to the customer.
                @elseif (count($this->blends) > 0)
                    {{ count($this->blends) }} {{ count($this->blends) === 1 ? 'blend is' : 'blends are' }} ready. Pour another, or continue.
                @else
                    Add {{ \App\Support\BlendBottle::maxPours() - count($this->pours) }} more {{ \App\Support\BlendBottle::POUR_ML }}ml pours, then add another blend or continue.
                @endif
            </p>

            <div class="blend-next-actions">
                <button type="button" class="blend-button-quiet" wire:click="addAnotherBlend" @disabled(! $this->isFull())>
                    Add another blend
                </button>
                <button type="button" wire:click="continueOrder" @disabled(! $this->canContinue())>
                    Continue
                </button>
            </div>
        </div>
        @else
        <form class="blend-order" wire:submit="save">
            <h2>Customer</h2>
            <p class="blend-order-note">Saving keeps the order pending until the customer pays.</p>

            <ul class="blend-queue">
                @foreach ($this->blends as $index => $blend)
                    <li wire:key="customer-blend-{{ $index }}">
                        <div>
                            <strong>Blend {{ $index + 1 }}</strong>
                            <span>{{ $this->blendRecipe($blend['pours']) }}</span>
                        </div>
                        <label>
                            <span>Bottles</span>
                            <input type="number" wire:model="blends.{{ $index }}.quantity" min="1" max="99" step="1">
                            @error('blends.'.$index.'.quantity') <small>{{ $message }}</small> @enderror
                        </label>
                        <label>
                            <span>Price per bottle (GHS)</span>
                            <input type="number" wire:model="blends.{{ $index }}.unitPrice" min="0.01" max="99999.99" step="0.01" inputmode="decimal">
                            @error('blends.'.$index.'.unitPrice') <small>{{ $message }}</small> @enderror
                        </label>
                        <button type="button" wire:click="removeBlend({{ $index }})">Remove</button>
                    </li>
                @endforeach
            </ul>

            <div class="blend-fields">
                <label>
                    <span>Customer name</span>
                    <input type="text" wire:model="customerName" autocomplete="name" maxlength="120">
                    @error('customerName') <small>{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Phone</span>
                    <input type="tel" wire:model="customerPhone" autocomplete="tel" maxlength="30">
                    @error('customerPhone') <small>{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Delivery address</span>
                    <input type="text" wire:model="shippingLine1" autocomplete="street-address" maxlength="255">
                    @error('shippingLine1') <small>{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>City</span>
                    <input type="text" wire:model="shippingCity" autocomplete="address-level2" maxlength="120">
                    @error('shippingCity') <small>{{ $message }}</small> @enderror
                </label>
            </div>

            <div class="blend-next-actions">
                <button type="button" class="blend-button-quiet" wire:click="backToBlends">Back</button>
                <button type="submit" @disabled($this->blends === [])>
                    Save blend order
                </button>
            </div>
        </form>
        @endunless
    </div>

    <style>
        .blend-stage {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 340px minmax(0, 1fr);
            gap: 1.5rem 2rem;
            align-items: center;
        }

        .blend-column {
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }

        .blend-column-left .blend-ingredient {
            margin-left: auto;
        }

        .blend-column-right .blend-ingredient {
            margin-right: auto;
        }

        .blend-ingredient {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: min(100%, 280px);
            padding: 0.65rem 0.9rem;
            border: 1px solid rgba(31, 61, 42, 0.16);
            border-radius: 999px;
            background: #fff;
            color: #1f3d2a;
            font: inherit;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
        }

        .blend-ingredient:hover:not(:disabled) {
            border-color: #1f3d2a;
        }

        .blend-ingredient.is-chosen {
            animation: blend-choose 0.42s ease;
        }

        .blend-ingredient:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .blend-swatch {
            width: 1.75rem;
            height: 1.75rem;
            flex: none;
            border-radius: 999px;
            box-shadow: inset 0 0 0 1px rgba(31, 61, 42, 0.18);
        }

        .blend-badge {
            margin-left: auto;
            min-width: 1.5rem;
            color: #1f3d2a;
            text-align: right;
        }

        .blend-center {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            text-align: center;
        }

        .blend-meter-wrap {
            position: relative;
        }

        .blend-meter,
        .blend-count {
            margin: 0;
            color: #1f3d2a;
            font-weight: 700;
        }

        .blend-meter.is-settling {
            animation: blend-pop 0.45s ease;
        }

        .blend-plus {
            position: absolute;
            left: 50%;
            color: #1f3d2a;
            font-size: 0.8rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            pointer-events: none;
            animation: blend-plus 0.7s ease-out forwards;
        }

        .blend-recipe {
            max-width: 20rem;
            min-height: 2.5rem;
            margin: 0;
            color: #3d5346;
            font-size: 0.95rem;
            line-height: 1.4;
        }

        .blend-error {
            margin: 0;
            color: #be123c;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .blend-bottle {
            width: 168px;
            transform-origin: center bottom;
        }

        .blend-bottle.is-settling {
            animation: blend-wobble 0.5s ease;
        }

        .blend-bottle.is-full-pour {
            animation: blend-full 0.65s ease;
        }

        .blend-cap {
            width: 54px;
            height: 12px;
            margin: 0 auto;
            border: 3px solid #1f3d2a;
            border-bottom: none;
            border-radius: 8px 8px 0 0;
            background: #1f3d2a;
        }

        .blend-neck {
            position: relative;
            width: 42px;
            height: 22px;
            margin: 0 auto;
            overflow: hidden;
            border-left: 3px solid #1f3d2a;
            border-right: 3px solid #1f3d2a;
            background: #f7f3ea;
        }

        .blend-stream {
            position: absolute;
            top: 0;
            left: 50%;
            width: 8px;
            height: 100%;
            margin-left: -4px;
            background: linear-gradient(var(--pour), transparent);
            transform-origin: top center;
            pointer-events: none;
            animation: blend-stream 0.34s ease-out forwards;
        }

        .blend-body {
            position: relative;
            height: 320px;
            overflow: hidden;
            border: 3px solid #1f3d2a;
            border-radius: 36px 36px 42px 42px;
            background:
                linear-gradient(90deg, rgba(255, 255, 255, 0.45), transparent 28%, transparent 72%, rgba(255, 255, 255, 0.28)),
                #f7f3ea;
        }

        .blend-fill {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            display: flex;
            flex-direction: column-reverse;
            height: 100%;
        }

        .blend-layer {
            flex: 0 0 10%;
            width: 100%;
        }

        .blend-body.is-settling .blend-layer:last-child {
            transform-origin: center bottom;
            animation: blend-rise 0.52s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .blend-pour-fx {
            position: absolute;
            inset: 0;
            z-index: 3;
            pointer-events: none;
        }

        .blend-drop {
            position: absolute;
            top: 0;
            left: 50%;
            width: 16px;
            height: 22px;
            margin-left: -8px;
            border-radius: 50% 50% 46% 46%;
            background: radial-gradient(circle at 35% 30%, rgba(255, 255, 255, 0.85), var(--pour) 45%);
            animation: blend-drop 0.46s cubic-bezier(0.45, 0.05, 0.8, 0.45) forwards;
        }

        .blend-splash {
            position: absolute;
            top: var(--land);
            left: 50%;
            width: 12px;
            height: 12px;
            margin-top: -6px;
            margin-left: -6px;
            border: 2px solid var(--pour);
            border-radius: 999px;
            opacity: 0;
            animation: blend-splash 0.5s ease-out 0.28s forwards;
        }

        .blend-actions {
            display: flex;
            gap: 0.5rem;
        }

        .blend-actions button,
        .blend-next-actions button,
        .blend-queue button,
        .blend-order button {
            border: 0;
            border-radius: 999px;
            background: #1f3d2a;
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        .blend-next {
            margin-top: 2rem;
            padding: 1.25rem;
            border: 1px solid rgba(31, 61, 42, 0.12);
            border-radius: 1.25rem;
            background: #fff;
        }

        .blend-next-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            margin-top: 0.25rem;
        }

        .blend-next-actions button,
        .blend-order button[type="submit"] {
            padding: 0.7rem 1.15rem;
        }

        .blend-button-quiet {
            background: transparent;
            color: #1f3d2a;
            outline: 1px solid rgba(31, 61, 42, 0.35);
        }

        .blend-queue {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin: 0 0 1rem;
            padding: 0;
            list-style: none;
        }

        .blend-queue li {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 0.75rem 1rem;
            color: #1f3d2a;
        }

        .blend-queue li > div,
        .blend-queue li > span {
            flex: 1 1 16rem;
        }

        .blend-queue li > div {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .blend-queue label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            min-width: 8rem;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .blend-queue input {
            width: 100%;
            padding: 0.65rem 0.75rem;
            border: 1px solid rgba(31, 61, 42, 0.2);
            border-radius: 0.75rem;
            background: #fff;
            color: #1f3d2a;
            font: inherit;
            font-weight: 500;
        }

        .blend-queue small {
            color: #be123c;
            font-weight: 600;
        }

        .blend-queue button {
            padding: 0.45rem 0.85rem;
            background: transparent;
            color: #1f3d2a;
            outline: 1px solid rgba(31, 61, 42, 0.35);
        }

        .blend-actions button {
            padding: 0.45rem 0.85rem;
            background: transparent;
            color: #1f3d2a;
            outline: 1px solid rgba(31, 61, 42, 0.35);
        }

        .blend-actions button:disabled,
        .blend-next-actions button:disabled,
        .blend-order button:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .blend-order {
            margin-top: 2rem;
            padding: 1.25rem;
            border: 1px solid rgba(31, 61, 42, 0.12);
            border-radius: 1.25rem;
            background: #fff;
        }

        .blend-order h2 {
            margin: 0;
            color: #1f3d2a;
            font-size: 1.15rem;
        }

        .blend-order-note {
            margin: 0.35rem 0 1rem;
            color: #3d5346;
        }

        .blend-fields {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.85rem 1rem;
        }

        .blend-fields label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            color: #1f3d2a;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .blend-fields input {
            width: 100%;
            padding: 0.65rem 0.75rem;
            border: 1px solid rgba(31, 61, 42, 0.2);
            border-radius: 0.75rem;
            background: #fff;
            color: #1f3d2a;
            font: inherit;
            font-weight: 500;
        }

        .blend-fields small {
            color: #be123c;
            font-weight: 600;
        }

        .blend-order .blend-next-actions {
            margin-top: 1rem;
        }

        @keyframes blend-drop {
            0% { top: -6px; opacity: 0; transform: scale(0.55); }
            16% { opacity: 1; transform: scale(1); }
            76% { top: var(--land); opacity: 1; transform: scale(1); }
            100% { top: var(--land); opacity: 0; transform: scale(1.7, 0.45); }
        }

        @keyframes blend-splash {
            0% { opacity: 0.9; transform: scale(0.35); }
            100% { opacity: 0; transform: scale(2.8); }
        }

        @keyframes blend-stream {
            0% { opacity: 0; transform: scaleY(0.2); }
            30% { opacity: 1; transform: scaleY(1); }
            100% { opacity: 0; transform: scaleY(1); }
        }

        @keyframes blend-rise {
            0% { transform: scaleY(0.15); filter: brightness(1.45); }
            62% { transform: scaleY(1.08); filter: brightness(1.12); }
            100% { transform: scaleY(1); filter: brightness(1); }
        }

        @keyframes blend-wobble {
            0%, 100% { transform: rotate(0); }
            22% { transform: rotate(-2deg) translateY(1px); }
            48% { transform: rotate(1.6deg); }
            72% { transform: rotate(-0.7deg); }
        }

        @keyframes blend-full {
            0%, 100% { transform: scale(1) rotate(0); }
            28% { transform: scale(1.045) rotate(-1.5deg); }
            58% { transform: scale(1.03) rotate(1.2deg); }
        }

        @keyframes blend-pop {
            0% { transform: scale(1); }
            35% { transform: scale(1.14); }
            100% { transform: scale(1); }
        }

        @keyframes blend-plus {
            0% { opacity: 0; transform: translate(-50%, 6px); }
            20% { opacity: 1; }
            100% { opacity: 0; transform: translate(-50%, -18px); }
        }

        @keyframes blend-choose {
            0% { transform: translateY(0); }
            40% { transform: translateY(-4px); }
            100% { transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            .blend-drop,
            .blend-splash,
            .blend-stream,
            .blend-plus,
            .blend-meter.is-settling,
            .blend-bottle.is-settling,
            .blend-bottle.is-full-pour,
            .blend-ingredient.is-chosen,
            .blend-body.is-settling .blend-layer:last-child {
                animation: none;
            }
        }

        @media (max-width: 900px) {
            .blend-stage {
                grid-template-columns: 1fr;
            }

            .blend-center {
                order: -1;
            }

            .blend-column-left .blend-ingredient,
            .blend-column-right .blend-ingredient {
                margin-right: 0;
                margin-left: 0;
            }

            .blend-fields {
                grid-template-columns: 1fr;
            }
        }
    </style>
</x-filament-panels::page>
