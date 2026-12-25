@php
    $proposal = isset($event) && ! $event->venue->is_approved ? $event->venue : null;
    $selected = old('venue_id', $proposal ? 'new' : ($event->venue_id ?? ''));
@endphp

<label for="venue_id" class="form-label fw-semibold">Địa điểm tổ chức <span class="text-danger">*</span></label>
@if ($lockCoreFields ?? false)
    <input type="hidden" name="venue_id" value="{{ $event->venue_id }}">
@endif
<select class="form-select @error('venue_id') is-invalid @enderror" id="venue_id" name="venue_id"
        {{ ($lockCoreFields ?? false) ? 'disabled' : 'required' }}>
    <option value="">Chọn địa điểm</option>
    @if (!isset($event) || $event->isDraft())
        <option value="new" @selected($selected === 'new')>Đề xuất địa điểm mới</option>
    @endif
    @foreach ($venues as $venue)
        <option value="{{ $venue->id }}" data-address="{{ $venue->address }}" @selected($selected == $venue->id)>
            {{ $venue->name }} ({{ $venue->city }} - {{ number_format($venue->capacity) }} chỗ)
        </option>
    @endforeach
</select>

@unless ($lockCoreFields ?? false)
    <div id="venue-picker" class="dropdown" hidden>
        <button type="button" id="venue-toggle" class="form-select text-start text-truncate"
                data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"></button>
        <div class="dropdown-menu w-100 p-2">
            <input type="search" id="venue-search" class="form-control mb-2" autocomplete="off"
                   aria-label="Tìm địa điểm" placeholder="Tìm theo tên, địa chỉ hoặc tỉnh/thành phố">
            <div id="venue-options" class="overflow-auto" style="max-height: 14rem"></div>
            <div id="venue-empty" class="small text-muted p-2" role="status" hidden>Không tìm thấy địa điểm phù hợp.</div>
        </div>
    </div>

    @push('scripts')
        <script>
            if (window.bootstrap?.Dropdown) {
                const select = document.getElementById('venue_id');
                const toggle = document.getElementById('venue-toggle');
                const dropdown = bootstrap.Dropdown.getOrCreateInstance(toggle);
                const search = document.getElementById('venue-search');
                const list = document.getElementById('venue-options');
                const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd');

                function filterVenues() {
                    const query = normalize(search.value.trim());
                    list.replaceChildren();
                    let matches = 0;

                    for (const option of select.options) {
                        if (!option.value) continue;
                        if (option.value !== 'new') {
                            if (!normalize(option.text + ' ' + option.dataset.address).includes(query)) continue;
                            matches++;
                        }

                        const item = document.createElement('button');
                        item.type = 'button';
                        if (option.value !== 'new') item.dataset.venue = option.value;
                        item.className = 'dropdown-item text-wrap rounded';
                        item.classList.toggle('active', option.selected);
                        item.textContent = option.text;
                        item.onclick = () => {
                            select.value = option.value;
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                            dropdown.hide();
                            toggle.focus();
                        };
                        list.append(item);
                    }

                    document.getElementById('venue-empty').hidden = matches > 0;
                }

                toggle.addEventListener('shown.bs.dropdown', () => {
                    search.value = '';
                    filterVenues();
                    search.focus();
                });
                search.addEventListener('input', filterVenues);
                search.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === 'ArrowDown') {
                        event.preventDefault();
                        list.querySelector('[data-venue]')?.focus();
                    }
                });
                select.addEventListener('change', () => {
                    toggle.textContent = select.selectedOptions[0].text;
                });
                toggle.textContent = select.selectedOptions[0].text;
                document.querySelector('label[for="venue_id"]').htmlFor = toggle.id;
                select.addEventListener('invalid', event => {
                    event.preventDefault();
                    dropdown.show();
                });
                select.hidden = true;
                document.getElementById('venue-picker').hidden = false;
            }
        </script>
    @endpush
@endunless

@if (!isset($event) || $event->isDraft())
    <fieldset id="venue-proposal" @if ($selected !== 'new') hidden disabled @endif>
        <p class="form-text mb-0">Quản trị viên sẽ duyệt địa điểm cùng với sự kiện.</p>
        @foreach (['name' => 'Tên địa điểm', 'address' => 'Địa chỉ', 'city' => 'Tỉnh/thành phố', 'capacity' => 'Sức chứa (người)'] as $key => $label)
            <label class="form-label mt-2" for="proposal-{{ $key }}">{{ $label }}</label>
            <input id="proposal-{{ $key }}" class="form-control" name="proposal[{{ $key }}]" required
                   @if ($key === 'capacity') type="number" min="1" @else type="text" @endif
                   value="{{ old('proposal.'.$key, $proposal?->$key) }}">
        @endforeach
    </fieldset>
    <script>
        document.getElementById('venue_id').addEventListener('change', function () {
            const fields = document.getElementById('venue-proposal');
            fields.hidden = fields.disabled = this.value !== 'new';
        });
    </script>
@endif
