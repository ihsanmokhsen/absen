@php($nameParts = $employee->nameParts())
<div class="employee-name">
    <div class="employee-name-main">{{ $nameParts['name'] }}</div>
    @if ($nameParts['title'] || $employee->is_pppk)
        <div class="employee-name-meta">
            @if ($nameParts['title'])
                <span>{{ $nameParts['title'] }}</span>
            @endif
            @if ($employee->is_pppk)
                <span class="employee-badge-pppk">PPPK</span>
            @endif
        </div>
    @endif
</div>
