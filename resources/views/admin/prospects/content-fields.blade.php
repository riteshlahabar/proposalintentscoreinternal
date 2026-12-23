{{-- Client-specific proposal content, shared by Create Smart Link and Edit Page Content. --}}
<div class="form-section">
    <h6>Your business, in your customers' words</h6>
    <div class="row g-3">
        @foreach(\App\Models\SmartLink\SmartPage::QUESTIONS as $key => $question)
            <div class="col-md-6">
                <label class="form-label" for="answer_{{ $key }}">{{ $question }}</label>
                <textarea class="form-control @error('answers.'.$key) is-invalid @enderror" rows="2" id="answer_{{ $key }}" name="answers[{{ $key }}]" maxlength="1000">{{ old('answers.'.$key, $page?->proposal_answers[$key] ?? '') }}</textarea>
                @error('answers.'.$key)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
    <div class="stat-mini mt-2">A question without an answer is hidden on the client page.</div>
</div>

<div class="form-section">
    <h6>Website pricing</h6>
    <div class="row g-3">
        @foreach(['essentials_price' => ['Website Essentials price (₹)', \App\Models\SmartLink\SmartPage::DEFAULT_ESSENTIALS_PRICE], 'plus_price' => ['Website Plus price (₹)', \App\Models\SmartLink\SmartPage::DEFAULT_PLUS_PRICE]] as $field => [$label, $default])
            <div class="col-md-6">
                <label class="form-label required" for="{{ $field }}">{{ $label }}</label>
                <input class="form-control @error($field) is-invalid @enderror" type="number" min="1" max="99999999" step="1" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, intdiv($page?->$field ?? $default, 100)) }}" required>
                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div>
</div>
