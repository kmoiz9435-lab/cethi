@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <div class="page-head">
        <div>
            <h2>Search Results</h2>
            <p>
                @if($q !== '')
                    "{{ $q }}" ke liye results
                @else
                    Upar search bar mein job order no, container no, customer, trip, expense ya staff ka naam likhein.
                @endif
            </p>
        </div>
    </div>

    @if($q !== '' && empty($results))
        <div class="card">
            <div class="card-body">
                <p class="muted">"{{ $q }}" ke liye koi record nahi mila. Spelling check karein ya kam az kam 2 characters likhein.</p>
            </div>
        </div>
    @endif

    @foreach($results as $group => $items)
        <div class="card">
            <div class="card-head">
                <div class="card-title">{{ $group }}</div>
                <span class="muted small">{{ $items->count() }} result(s)</span>
            </div>
            <div class="card-body p0">
                <div class="table-wrap">
                    <table class="tbl">
                        <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td style="width:60%">
                                    <a class="link" href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                                </td>
                                <td class="muted">{{ $item['sub'] }}</td>
                                <td class="text-end"><a class="btn btn-outline btn-sm" href="{{ $item['url'] }}">Open</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
@endsection
