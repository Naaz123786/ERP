@extends('layouts.app')

@section('title', 'Import Items — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-file-xls" style="color: #0A0A0A;"></i> Import Items
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('items') }}" class="btn btn-outline" style="text-decoration: none; padding: 7px 14px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; font-weight: 600; color: #5B626B; background: #fff;">
        ← Back to Items
    </a>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .import-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .import-container {
        padding: 24px 28px 100px;
        max-width: 900px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .import-card {
        background: #fff;
        border: 1px solid #F7F7F1;
        border-radius: 14px;
        padding: 28px;
        box-shadow: 0 2px 10px rgba(10,10,10,0.02);
    }
    .import-drop {
        border: 2px dashed #C9D0D6;
        border-radius: 12px;
        padding: 36px 20px;
        text-align: center;
        background: #F7F7F1;
        margin-top: 14px;
    }
    .import-drop input[type=file] { margin-top: 14px; }
    .import-note { font-size: 13px; color: #5B626B; margin-top: 10px; }
    .btn-blue {
        background: #C7FF2E;
        color: #0A0A0A;
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        font-weight: 700;
        font-size: 13.5px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-blue:hover { background: #C7FF2E; }
    .error-box { background: #F7F7F1; border: 1px solid #fecaca; color: #b91c1c; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; font-size: 13.5px; }
    .result-box { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; border-radius: 10px; padding: 16px 18px; margin-bottom: 18px; font-size: 14px; }
    .table-responsive { width: 100%; overflow-x: auto; margin-top: 18px; max-height: 420px; overflow-y: auto; border: 1px solid #F7F7F1; border-radius: 10px; }
    .tbl { width: 100%; border-collapse: collapse; min-width: 700px; }
    .tbl th, .tbl td { border-top: 1px solid #F7F7F1; padding: 10px 12px; text-align: left; font-size: 13px; }
    .tbl th { background: #F7F7F1; position: sticky; top: 0; font-weight: 700; color: #5B626B; }
    .checkbox-row { display: flex; align-items: center; gap: 8px; margin: 16px 0; font-size: 13.5px; color: #0A0A0A; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="import-scroll-wrapper">
    <div class="import-container">
        <div class="import-card">

            @if(!empty($importResult))
                <div class="result-box">
                    <strong style="font-size: 15px;">✓ Import Complete</strong><br>
                    <div style="margin-top: 6px;">
                        <strong>{{ $importResult['inserted'] }}</strong> item(s) added.
                        @if($importResult['skipped'] > 0)
                            <span style="color: #5B626B;">({{ $importResult['skipped'] }} skipped as already existing).</span>
                        @endif
                        @if($importResult['failed'] > 0)
                            <span style="color: #dc2626;">({{ $importResult['failed'] }} failed to import).</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('items') }}" class="btn-blue" style="text-decoration: none;">
                    Go to Items List →
                </a>

            @elseif(!empty($previewRows))
                <h3 style="margin: 0 0 6px 0; font-size: 16px; font-weight: 800; color: #0A0A0A;">Preview — {{ count($previewRows) }} item(s) found</h3>
                <p style="color: #5B626B; font-size: 13.5px; margin: 0 0 14px 0;">Review below, then confirm to add these items to your current company.</p>

                <form method="POST" action="{{ route('import-items') }}">
                    @csrf
                    <input type="hidden" name="rows_json" value="{{ json_encode($previewRows) }}">
                    <div class="checkbox-row">
                        <input type="checkbox" id="skipExisting" name="skip_existing" value="1" checked style="transform: scale(1.2);">
                        <label for="skipExisting">Skip items that already exist in this company (matched by name)</label>
                    </div>
                    <button type="submit" name="confirm_import" class="btn-blue">
                        <i class="ph ph-check-circle"></i> Confirm Import — Add {{ count($previewRows) }} Items
                    </button>
                </form>

                <div class="table-responsive">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th>HSN</th>
                                <th>Item Code</th>
                                <th>Unit</th>
                                <th>Tax Rate</th>
                                <th>Opening Qty</th>
                                <th>Cost/Unit</th>
                                <th>Sale Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($previewRows as $row)
                                <tr>
                                    <td style="font-weight: 600; color: #0A0A0A;">{{ $row['item_name'] }}</td>
                                    <td>{{ $row['hsn_code'] }}</td>
                                    <td>{{ $row['item_code'] }}</td>
                                    <td>{{ $row['unit'] }}</td>
                                    <td>{{ $row['tax_rate'] }}</td>
                                    <td>{{ $row['opening_qty'] }}</td>
                                    <td>₹{{ $row['at_price'] }}</td>
                                    <td style="font-weight: 600;">₹{{ $row['sale_price'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

            @else
                @if(!empty($importErrors))
                    <div class="error-box">
                        @foreach($importErrors as $err)
                            <div>❌ {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <h3 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 800; color: #0A0A0A;">Import Items from Excel</h3>
                <p style="color: #5B626B; font-size: 13.5px; margin: 0 0 18px 0; line-height: 1.6;">
                    Upload the Items backup Excel file exported from your previous billing app (such as Vyapar's "Items" export). We'll read it, display a live preview, and let you confirm before anything is saved.
                </p>
                <form method="POST" action="{{ route('import-items') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="import-drop">
                        <div style="font-size: 15px; color: #5B626B; font-weight: 700;">Select your Items Excel file (.xlsx, .xls)</div>
                        <input type="file" name="excel_file" accept=".xlsx,.xls" required>
                        <div class="import-note">Supported formats: .xlsx, .xls. Nothing is saved until you review and confirm on the next screen.</div>
                    </div>
                    <div style="margin-top: 20px; text-align: right;">
                        <button type="submit" name="preview_import" class="btn-blue">
                            <i class="ph ph-magnifying-glass"></i> Upload &amp; Preview
                        </button>
                    </div>
                </form>
            @endif

        </div>
    </div>
</div>
@endsection
